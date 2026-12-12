<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotification;
use App\Services\CirculationService;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CirculationController extends Controller
{
    public function borrow(Book $book, Request $request, CirculationService $circulation)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        if ($user->loans()->whereNull('returned_at')->whereHas('bookCopy', fn ($copies) => $copies->where('book_id', $book->id))->exists()) {
            throw ValidationException::withMessages(['book' => 'You already have this book on loan.']);
        }
        if ($user->reservations()->where('book_id', $book->id)->whereIn('status', ['pending', 'ready'])->exists()) {
            throw ValidationException::withMessages(['book' => 'You already have a reservation for this book.']);
        }

        $copy = $book->copies()->where('status', 'available')->first();
        if (! $copy) {
            throw ValidationException::withMessages(['book' => 'No copies are currently available. Please reserve the book.']);
        }

        $loan = $circulation->checkout($user, $copy, $user);
        $user->notify(new LibraryNotification(
            'Book checked out',
            "{$book->title} was borrowed. Due {$loan->due_at->toFormattedDateString()}.",
            route('my.loans'),
        ));

        return redirect()->route('my.loans')->with('success', 'Book borrowed successfully.');
    }

    public function checkoutForm()
    {
        return view('loans.checkout', [
            'members' => User::where('role', 'user')->orderBy('name')->get(),
            'reservations' => Reservation::where('status', 'ready')
                ->where('hold_expires_at', '>', now())
                ->with(['user', 'book', 'reservedCopy'])
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function checkout(Request $request, CirculationService $circulation)
    {
        $data = $request->validate([
            'user_id' => ['required_without:reservation_id', 'nullable', 'exists:users,id'],
            'barcode' => ['required_without:reservation_id', 'nullable', 'exists:book_copies,barcode'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
        ]);
        $reservation = isset($data['reservation_id']) ? Reservation::findOrFail($data['reservation_id']) : null;
        $member = $reservation ? $reservation->user : User::findOrFail($data['user_id']);
        $copy = $reservation
            ? $reservation->reservedCopy
            : BookCopy::where('barcode', $data['barcode'])->firstOrFail();
        abort_if(! $copy, 404);
        $loan = $circulation->checkout($member, $copy, $request->user(), $reservation);

        return redirect()->route('loans.index')->with('success', "Checked out; due {$loan->due_at->toFormattedDateString()}.");
    }

    public function myLoans(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return $this->allLoansView($request);
        }

        $query = $request->user()->loans()->with('bookCopy.book');
        $currentLoans = (clone $query)->whereNull('returned_at')
            ->orderByRaw('CASE WHEN due_at < ? THEN 0 WHEN due_at <= ? THEN 1 ELSE 2 END', [now(), now()->addDays(3)])
            ->orderBy('due_at')
            ->get();
        $historyLoans = (clone $query)->whereNotNull('returned_at')->latest('returned_at')->paginate(15, ['*'], 'history_page');
        $waitingReservations = Reservation::whereIn('status', ['pending', 'ready'])
            ->get(['book_id', 'user_id'])
            ->groupBy('book_id');

        return view('loans.index', [
            'currentLoans' => $currentLoans,
            'historyLoans' => $historyLoans,
            'staffView' => false,
            'loans' => $historyLoans,
            'waitingReservations' => $waitingReservations,
        ]);
    }

    public function allLoans(Request $request)
    {
        return $this->allLoansView($request);
    }

    private function allLoansView(Request $request)
    {
        $status = $request->string('status')->toString();
        if ($status === '') {
            $status = 'active';
            $request->merge(['status' => 'active']);
        }

        $query = Loan::query()->with(['bookCopy.book', 'user'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->whereHas('user', fn ($users) => $users->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('bookCopy.book', fn ($books) => $books->where('title', 'like', "%{$search}%"));
                });
            })
            ->when($status === 'active', fn ($query) => $query->whereNull('returned_at'))
            ->when($status === 'overdue', fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->when($status === 'returned', fn ($query) => $query->whereNotNull('returned_at'))
            ->when($status === 'all', fn ($query) => $query);

        if ($status === 'overdue') {
            $query->orderBy('due_at');
        } elseif ($status === 'returned') {
            $query->latest('returned_at');
        } else {
            $query->orderByRaw('CASE WHEN returned_at IS NULL AND due_at < ? THEN 0 ELSE 1 END', [now()])
                ->orderBy('due_at');
        }

        $activeCount = Loan::whereNull('returned_at')->count();
        $overdueCount = Loan::whereNull('returned_at')->where('due_at', '<', now())->count();
        $dueSoonCount = Loan::whereNull('returned_at')
            ->where('due_at', '>=', now())
            ->where('due_at', '<=', now()->addDays(3))
            ->count();
        $returnedThisMonthCount = Loan::whereNotNull('returned_at')
            ->where('returned_at', '>=', now()->startOfMonth())
            ->count();

        $ownLoans = $request->user()->loans()
            ->with('bookCopy.book')
            ->latest()
            ->get();
        $waitingReservations = Reservation::whereIn('status', ['pending', 'ready'])
            ->get(['book_id', 'user_id'])
            ->groupBy('book_id');

        return view('loans.index', [
            'loans' => $query->paginate(15)->withQueryString(),
            'staffView' => true,
            'currentLoans' => collect(),
            'historyLoans' => collect(),
            'activeCount' => $activeCount,
            'overdueCount' => $overdueCount,
            'dueSoonCount' => $dueSoonCount,
            'returnedThisMonthCount' => $returnedThisMonthCount,
            'ownLoans' => $ownLoans,
            'waitingReservations' => $waitingReservations,
        ]);
    }

    public function return(Loan $loan, Request $request, CirculationService $circulation)
    {
        $loan = $circulation->return($loan, $request->user());
        $message = $loan->fine_amount > 0
            ? 'Book returned. Overdue fine: $'.number_format((float) $loan->fine_amount, 2).'.'
            : 'Book returned.';

        return back()->with('success', $message);
    }

    public function renew(Loan $loan, Request $request)
    {
        if ($loan->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }
        if ($loan->returned_at) {
            throw ValidationException::withMessages(['loan' => 'A returned loan cannot be renewed.']);
        }
        if ($loan->due_at->isPast()) {
            throw ValidationException::withMessages(['loan' => 'Overdue loans cannot be renewed.']);
        }
        if ($loan->renewal_count >= config('library.max_renewals')) {
            throw ValidationException::withMessages(['loan' => 'This loan has reached its renewal limit.']);
        }
        if (Reservation::where('book_id', $loan->bookCopy->book_id)
            ->where('user_id', '!=', $loan->user_id)
            ->whereIn('status', ['pending', 'ready'])
            ->exists()) {
            throw ValidationException::withMessages(['loan' => 'This book has another member waiting and cannot be renewed.']);
        }

        $loan->update([
            'due_at' => $loan->due_at->addDays(config('library.loan_days')),
            'renewal_count' => $loan->renewal_count + 1,
            'reminder_sent_at' => null,
            'overdue_notice_sent_at' => null,
        ]);
        AuditLog::record($request->user(), 'loan.renewed', $loan);
        $loan->user->notify(new LibraryNotification(
            'Loan renewed',
            "{$loan->bookCopy->book->title} was renewed. New due date: {$loan->due_at->toFormattedDateString()}.",
            route('my.loans'),
        ));

        return back()->with('success', 'Loan renewed until '.$loan->fresh()->due_at->toFormattedDateString().'.');
    }

    public function reserve(Book $book, Request $request, CirculationService $circulation)
    {
        $activeLoan = $request->user()->loans()->whereNull('returned_at')
            ->whereHas('bookCopy', fn ($copies) => $copies->where('book_id', $book->id))->exists();
        if ($activeLoan) {
            throw ValidationException::withMessages(['reservation' => 'You already have this book on loan.']);
        }
        $circulation->reserve($book, $request->user());

        return back()->with('success', 'Reservation added.');
    }

    public function myReservations(Request $request)
    {
        if ($request->user()->isAdmin()) {
            $query = Reservation::query()->with(['user', 'book'])
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
                ->when($request->filled('search'), function ($query) use ($request): void {
                    $search = $request->string('search')->toString();
                    $query->whereHas('user', fn ($users) => $users->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('book', fn ($books) => $books->where('title', 'like', "%{$search}%"));
                })
                ->latest();

            return view('reservations.index', [
                'reservations' => $query->paginate(15)->withQueryString(),
                'staffView' => true,
            ]);
        }

        $reservations = $request->user()->reservations()->with('book')->latest()->paginate(15);

        return view('reservations.index', [
            'reservations' => $reservations,
            'staffView' => false,
        ]);
    }

    public function cancelReservation(Reservation $reservation, Request $request, CirculationService $circulation)
    {
        if ($reservation->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }
        $circulation->cancelReservation($reservation, $request->user());

        return back()->with('success', 'Reservation cancelled.');
    }

    public function payFine(Loan $loan, Request $request)
    {
        if (! $loan->returned_at || $loan->fine_amount <= 0) {
            throw ValidationException::withMessages(['loan' => 'There is no outstanding fine for this loan.']);
        }
        if ($loan->fine_paid_at) {
            throw ValidationException::withMessages(['loan' => 'This fine has already been paid.']);
        }
        $loan->update(['fine_paid_at' => now()]);
        AuditLog::record($request->user(), 'fine.paid', $loan, ['amount' => $loan->fine_amount]);

        return back()->with('success', 'Fine marked as paid.');
    }

    public function qr(BookCopy $copy)
    {
        $qrCode = new QrCode($copy->barcode, errorCorrectionLevel: ErrorCorrectionLevel::Low, size: 220, margin: 10);

        return response((new SvgWriter)->write($qrCode)->getString())
            ->header('Content-Type', 'image/svg+xml');
    }

    public function downloadDigital(Book $book)
    {
        abort_unless($book->digital_file && Storage::disk('local')->exists($book->digital_file), 404);

        return Storage::disk('local')->download($book->digital_file, basename($book->digital_file));
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markNotificationRead(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function markReservationReady(Reservation $reservation, Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        DB::transaction(function () use ($reservation): void {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            if ($reservation->status !== 'pending') {
                throw ValidationException::withMessages(['reservation' => 'Only pending reservations can be marked ready.']);
            }

            $firstPending = Reservation::where('book_id', $reservation->book_id)
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();
            if (! $firstPending || $firstPending->id !== $reservation->id) {
                throw ValidationException::withMessages(['reservation' => 'This reservation is not first in the queue.']);
            }

            $copy = $reservation->book->copies()->where('status', 'available')->lockForUpdate()->first();
            if (! $copy) {
                throw ValidationException::withMessages(['reservation' => 'No copy is currently available.']);
            }

            $copy->update(['status' => 'reserved']);
            $reservation->update([
                'status' => 'ready',
                'reserved_copy_id' => $copy->id,
                'hold_expires_at' => now()->addDays(config('library.reservation_hold_days')),
                'notified_at' => now(),
            ]);
            $reservation->user->notify(new LibraryNotification(
                'Your reservation is ready',
                "{$reservation->book->title} is ready for pickup.",
                route('my.reservations'),
            ));
        });

        return back()->with('success', 'Reservation marked ready for pickup.');
    }

    public function fulfillReservation(Reservation $reservation, Request $request, CirculationService $circulation)
    {
        abort_unless($request->user()->isAdmin(), 403);
        if ($reservation->status !== 'ready' || ! $reservation->reservedCopy) {
            throw ValidationException::withMessages(['reservation' => 'Only ready reservations with a held copy can be fulfilled.']);
        }
        $loan = $circulation->checkout($reservation->user, $reservation->reservedCopy, $request->user(), $reservation);
        $reservation->user->notify(new LibraryNotification(
            'Loan issued',
            "{$reservation->book->title} was checked out. Due {$loan->due_at->toFormattedDateString()}.",
            route('my.loans'),
        ));

        return back()->with('success', 'Reservation fulfilled and loan issued.');
    }

    public function expireReservation(Reservation $reservation, Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        if ($reservation->status !== 'ready') {
            throw ValidationException::withMessages(['reservation' => 'Only ready reservations can be expired.']);
        }
        DB::transaction(function () use ($reservation): void {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $reservation->update(['status' => 'expired']);
            if ($reservation->reserved_copy_id) {
                $copy = BookCopy::whereKey($reservation->reserved_copy_id)->where('status', 'reserved')->first();
                if ($copy) {
                    $copy->update(['status' => 'available']);
                }
            }
            $reservation->user->notify(new LibraryNotification(
                'Reservation expired',
                "The pickup hold for {$reservation->book->title} has expired.",
                route('my.reservations'),
            ));
        });

        return back()->with('success', 'Reservation expired.');
    }
}
