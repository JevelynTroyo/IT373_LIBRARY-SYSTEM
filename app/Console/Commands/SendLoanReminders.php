<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotification;
use App\Services\CirculationService;
use Illuminate\Console\Command;

class SendLoanReminders extends Command
{
    protected $signature = 'library:send-loan-reminders';

    protected $description = 'Send due-soon and overdue loan reminders';

    public function handle(CirculationService $circulation): int
    {
        $circulation->expireReservations();

        Loan::with(['user', 'bookCopy.book'])
            ->whereNull('returned_at')
            ->whereBetween('due_at', [now(), now()->addDays(3)])
            ->whereNull('reminder_sent_at')
            ->chunkById(100, function ($loans): void {
                foreach ($loans as $loan) {
                    $loan->user->notify(new LibraryNotification(
                        'Book due soon',
                        "{$loan->bookCopy->book->title} is due {$loan->due_at->toFormattedDateString()}.",
                        route('my.loans'),
                    ));
                    $loan->update(['reminder_sent_at' => now()]);
                }
            });

        Reservation::with(['user', 'book'])
            ->where('status', 'ready')
            ->where('hold_expires_at', '<', now())
            ->chunkById(100, function ($reservations): void {
                foreach ($reservations as $reservation) {
                    $reservation->update(['status' => 'expired']);
                    if ($reservation->reserved_copy_id) {
                        $copy = BookCopy::whereKey($reservation->reserved_copy_id)
                            ->where('status', 'reserved')
                            ->first();
                        if ($copy) {
                            $copy->update(['status' => 'available']);
                        }
                    }
                    $reservation->user->notify(new LibraryNotification(
                        'Reservation expired',
                        "The pickup hold for {$reservation->book->title} has expired.",
                        route('my.reservations'),
                    ));
                }
            });

        foreach (User::where('role', 'admin')->get() as $admin) {
            foreach (Loan::with(['user', 'bookCopy.book'])->whereNull('returned_at')->where('due_at', '<', now())->get() as $loan) {
                $alreadySent = $admin->notifications()
                    ->where('data', 'like', '%Overdue loan%')
                    ->where('data', 'like', '%'.$loan->bookCopy->book->title.'%')
                    ->exists();
                if ($alreadySent) {
                    continue;
                }
                $admin->notify(new LibraryNotification(
                    'Overdue loan',
                    "{$loan->user->name} has an overdue loan: {$loan->bookCopy->book->title}.",
                    route('loans.index', ['status' => 'overdue']),
                ));
            }
            foreach (Book::withCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')])->get()->filter(fn (Book $book) => $book->available_copies_count <= 1) as $book) {
                $alreadySent = $admin->notifications()
                    ->where('data', 'like', '%Low book availability%')
                    ->where('data', 'like', '%'.$book->title.'%')
                    ->exists();
                if ($alreadySent) {
                    continue;
                }
                $admin->notify(new LibraryNotification(
                    'Low book availability',
                    "{$book->title} has {$book->available_copies_count} available copy/copies.",
                    route('copies.index'),
                ));
            }
        }

        Loan::with(['user', 'bookCopy.book'])
            ->whereNull('returned_at')
            ->where('due_at', '<', now()->startOfDay())
            ->whereNull('overdue_notice_sent_at')
            ->chunkById(100, function ($loans): void {
                foreach ($loans as $loan) {
                    $loan->user->notify(new LibraryNotification(
                        'Book is overdue',
                        "{$loan->bookCopy->book->title} is overdue. Please return it to the library.",
                        route('my.loans'),
                    ));
                    $loan->update(['overdue_notice_sent_at' => now()]);
                }
            });

        $this->info('Loan reminders sent.');

        return self::SUCCESS;
    }
}
