<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $popularBooks = DB::table('loans')
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->select('books.id', 'books.title', 'books.author', DB::raw('count(loans.id) as loans_count'))
            ->groupBy('books.id', 'books.title', 'books.author')
            ->orderByDesc('loans_count')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'booksCount' => Book::count(),
            'copiesCount' => BookCopy::count(),
            'availableCount' => BookCopy::where('status', 'available')->count(),
            'usersCount' => User::where('role', 'user')->count(),
            'categoriesCount' => Category::count(),
            'activeLoansCount' => Loan::whereNull('returned_at')->count(),
            'overdueCount' => Loan::whereNull('returned_at')->where('due_at', '<', now())->count(),
            'reservationsCount' => Reservation::whereIn('status', ['pending', 'ready'])->count(),
            'unpaidFines' => Loan::whereNotNull('returned_at')->whereNull('fine_paid_at')->sum('fine_amount'),
            'popularBooks' => $popularBooks,
        ]);
    }

    public function audit()
    {
        return view('audit.index', ['logs' => AuditLog::with('user')->latest()->paginate(30)]);
    }
}
