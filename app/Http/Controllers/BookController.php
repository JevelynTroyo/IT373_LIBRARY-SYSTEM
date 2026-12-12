<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::query()
            ->with('category')
            ->withCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')])
            ->with(['copies.loans' => fn ($query) => $query->whereNull('returned_at')])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($subquery) use ($search): void {
                    $subquery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhere('publisher', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($request->input('availability') === 'available', fn ($query) => $query->whereHas('copies', fn ($copies) => $copies->where('status', 'available')))
            ->when($request->input('availability') === 'unavailable', fn ($query) => $query->whereDoesntHave('copies', fn ($copies) => $copies->where('status', 'available')))
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        $user = $request->user();
        $userActiveLoans = $user
            ? Loan::where('user_id', $user->id)->whereNull('returned_at')->with('bookCopy')->get()
                ->mapWithKeys(fn (Loan $loan) => [$loan->bookCopy->book_id => $loan])
            : collect();
        $userReservations = $user
            ? Reservation::where('user_id', $user->id)->whereIn('status', ['pending', 'ready'])->with('book')->get()
                ->groupBy('book_id')
            : collect();

        return view('books.index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(),
            'userActiveLoans' => $userActiveLoans,
            'userReservations' => $userReservations,
        ]);
    }

    public function create()
    {
        return view('books.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $copyCount = $data['copies'];
        unset($data['copies']);

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }
        if ($request->hasFile('digital_file')) {
            $data['digital_file'] = $request->file('digital_file')->store('books', 'local');
        }

        $book = DB::transaction(function () use ($data, $copyCount): Book {
            $book = Book::create($data);
            for ($i = 0; $i < $copyCount; $i++) {
                BookCopy::create(['book_id' => $book->id]);
            }

            return $book;
        });

        AuditLog::record($request->user(), 'book.created', $book, ['copies_created' => $copyCount]);

        return redirect()->route('books.show', $book)->with('success', 'Book and inventory copies added.');
    }

    public function show(Book $book)
    {
        $book->load(['category', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')]);

        return view('books.show', compact('book'));
    }

    public function edit(Book $book)
    {
        return view('books.edit', ['book' => $book, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $data = $request->validated();
        unset($data['copies']);
        $oldCover = $book->cover;
        $oldDigitalFile = $book->digital_file;

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }
        if ($request->hasFile('digital_file')) {
            $data['digital_file'] = $request->file('digital_file')->store('books', 'local');
        }

        $book->update($data);
        if ($request->hasFile('cover') && $oldCover) {
            Storage::disk('public')->delete($oldCover);
        }
        if ($request->hasFile('digital_file') && $oldDigitalFile) {
            Storage::disk('local')->delete($oldDigitalFile);
        }

        AuditLog::record($request->user(), 'book.updated', $book);

        return redirect()->route('books.show', $book)->with('success', 'Book updated.');
    }

    public function destroy(Request $request, Book $book)
    {
        if ($book->copies()->whereHas('loans')->exists()) {
            return back()->withErrors(['book' => 'Books with loan history cannot be deleted.']);
        }

        AuditLog::record($request->user(), 'book.deleted', $book, ['title' => $book->title]);
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Book deleted successfully.');
    }
}
