<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CirculationService
{
    public function checkout(User $member, BookCopy $copy, User $actor, ?Reservation $reservation = null): Loan
    {
        return DB::transaction(function () use ($member, $copy, $actor, $reservation): Loan {
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($copy->id);

            if ($member->isAdmin()) {
                throw ValidationException::withMessages(['user_id' => 'The administrator cannot be issued as a member loan.']);
            }

            $loanLimit = min($member->loan_limit, config('library.max_loans'));
            if ($member->loans()->whereNull('returned_at')->count() >= $loanLimit) {
                throw ValidationException::withMessages(['user_id' => 'This member has reached their borrowing limit.']);
            }

            if ($reservation) {
                $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
                if ($reservation->user_id !== $member->id || $reservation->reserved_copy_id !== $copy->id
                    || $reservation->status !== 'ready' || $reservation->hold_expires_at?->isPast()) {
                    throw ValidationException::withMessages(['reservation' => 'This reservation is no longer available.']);
                }
            } elseif ($copy->status !== 'available') {
                throw ValidationException::withMessages(['barcode' => 'This copy is not available for checkout.']);
            }

            $copy->update(['status' => 'loaned']);
            $loan = Loan::create([
                'user_id' => $member->id,
                'book_copy_id' => $copy->id,
                'checked_out_by' => $actor->id,
                'due_at' => now()->addDays(config('library.loan_days')),
            ]);

            if ($reservation) {
                $reservation->update(['status' => 'fulfilled']);
            }

            $member->notify(new LibraryNotification(
                'Book checked out',
                "{$copy->book->title} was borrowed. Due {$loan->due_at->toFormattedDateString()}.",
                route('my.loans'),
            ));

            AuditLog::record($actor, 'loan.checked_out', $loan, ['member_id' => $member->id, 'barcode' => $copy->barcode]);

            return $loan;
        });
    }

    public function return(Loan $loan, User $actor): Loan
    {
        return DB::transaction(function () use ($loan, $actor): Loan {
            $loan = Loan::query()->with('bookCopy')->lockForUpdate()->findOrFail($loan->id);

            if ($loan->returned_at) {
                throw ValidationException::withMessages(['loan' => 'This loan has already been returned.']);
            }

            $returnedAt = now();
            $dueDay = $loan->due_at->copy()->startOfDay();
            $returnDay = $returnedAt->copy()->startOfDay();
            $lateDays = $dueDay->lt($returnDay)
                ? (int) $dueDay->diffInDays($returnDay)
                : 0;
            $loan->update([
                'returned_at' => $returnedAt,
                'fine_amount' => number_format($lateDays * config('library.fine_per_day'), 2, '.', ''),
            ]);

            $loan->bookCopy->update(['status' => 'available']);
            $this->allocateNextReservation($loan->bookCopy);

            AuditLog::record($actor, 'loan.returned', $loan, ['fine_amount' => $loan->fine_amount]);
            $loan->user->notify(new LibraryNotification(
                'Book returned',
                "{$loan->bookCopy->book->title} was marked as returned.",
                route('my.loans'),
            ));

            return $loan->refresh();
        });
    }

    public function reserve(Book $book, User $member): Reservation
    {
        if ($member->isAdmin()) {
            throw ValidationException::withMessages(['reservation' => 'Administrator accounts cannot create member reservations.']);
        }

        return DB::transaction(function () use ($book, $member): Reservation {
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            if ($member->reservations()->whereIn('status', ['pending', 'ready'])->count() >= config('library.max_reservations')) {
                throw ValidationException::withMessages(['reservation' => 'You have reached the active reservation limit.']);
            }
            if ($member->reservations()->where('book_id', $book->id)->whereIn('status', ['pending', 'ready'])->exists()) {
                throw ValidationException::withMessages(['reservation' => 'You already have an active reservation for this book.']);
            }

            $reservation = Reservation::create(['book_id' => $book->id, 'user_id' => $member->id]);
            $copy = $book->copies()->where('status', 'available')->lockForUpdate()->first();

            if ($copy) {
                $this->allocateNextReservation($copy);
            }

            AuditLog::record($member, 'reservation.created', $reservation, ['book_id' => $book->id]);
            foreach (User::where('role', 'admin')->get() as $admin) {
                $admin->notify(new LibraryNotification(
                    'New reservation request',
                    "{$member->name} requested {$book->title}.",
                    route('reservations', ['search' => $book->title]),
                ));
            }

            return $reservation;
        });
    }

    public function cancelReservation(Reservation $reservation, User $actor): void
    {
        DB::transaction(function () use ($reservation, $actor): void {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            if (! in_array($reservation->status, ['pending', 'ready'], true)) {
                throw ValidationException::withMessages(['reservation' => 'This reservation is no longer active.']);
            }

            if ($reservation->reserved_copy_id) {
                $copy = BookCopy::whereKey($reservation->reserved_copy_id)->where('status', 'reserved')->first();
                if ($copy) {
                    $copy->update(['status' => 'available']);
                }
            } else {
                $copy = null;
            }

            $reservation->update(['status' => 'cancelled', 'reserved_copy_id' => null]);
            $reservation->user->notify(new LibraryNotification(
                'Reservation cancelled',
                "Your reservation for {$reservation->book->title} was cancelled.",
                route('my.reservations'),
            ));
            if ($copy) {
                $this->allocateNextReservation($copy);
            }
            AuditLog::record($actor, 'reservation.cancelled', $reservation);
        });
    }

    public function expireReservations(): void
    {
        Reservation::where('status', 'ready')
            ->where('hold_expires_at', '<', now())
            ->with('book')
            ->chunkById(100, function ($reservations): void {
                foreach ($reservations as $reservation) {
                    DB::transaction(function () use ($reservation): void {
                        $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
                        if ($reservation->status !== 'ready' || ! $reservation->hold_expires_at?->isPast()) {
                            return;
                        }
                        $reservation->update(['status' => 'expired']);
                        $copy = BookCopy::whereKey($reservation->reserved_copy_id)
                            ->where('status', 'reserved')->first();
                        if ($copy) {
                            $copy->update(['status' => 'available']);
                            $this->allocateNextReservation($copy);
                        }
                    });
                }
            });
    }

    private function allocateNextReservation(BookCopy $copy): void
    {
        $reservation = Reservation::where('book_id', $copy->book_id)
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->first();

        if (! $reservation) {
            return;
        }

        $reservation->update([
            'status' => 'ready',
            'reserved_copy_id' => $copy->id,
            'hold_expires_at' => now()->addDays(config('library.reservation_hold_days')),
            'notified_at' => now(),
        ]);
        $copy->update(['status' => 'reserved']);
        $reservation->user->notify(new LibraryNotification(
            'Your reserved book is ready',
            "{$copy->book->title} is ready for pickup.",
            route('my.reservations'),
        ));
    }
}
