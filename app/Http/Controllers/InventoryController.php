<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $book = null;
        if ($request->filled('book')) {
            $book = Book::find($request->integer('book'));
        }
        $book ??= Book::whereHas('copies')->orderBy('title')->first();

        if ($book) {
            return redirect()->route('copies.book', $book);
        }

        return view('copies.index', [
            'copies' => collect(),
            'books' => Book::orderBy('title')->get(),
            'book' => null,
            'counts' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'copies' => ['required', 'integer', 'min:1', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);
        for ($i = 0; $i < $data['copies']; $i++) {
            BookCopy::create(['book_id' => $data['book_id'], 'location' => $data['location'] ?? null]);
        }
        AuditLog::record($request->user(), 'inventory.copies_added', Book::findOrFail($data['book_id']), [
            'copies_added' => $data['copies'],
        ]);

        return back()->with('success', 'Inventory copies added.');
    }

    public function update(Request $request, BookCopy $copy)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['available', 'loaned', 'reserved', 'lost', 'damaged', 'retired'])],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        if (array_key_exists('status', $data) && in_array($copy->status, ['loaned', 'reserved'], true)
            && $data['status'] !== $copy->status) {
            throw ValidationException::withMessages(['copy' => 'A loaned or reserved copy must be returned or released before its status is changed.']);
        }
        $copy->update($data);
        AuditLog::record($request->user(), 'inventory.updated', $copy, $data);

        return back()->with('success', 'Copy inventory updated.');
    }

    public function book(Book $book, Request $request)
    {
        $copies = $book->copies()
            ->with(['loans' => function ($query): void {
                $query->with('user')->latest();
            }])
            ->when($request->filled('search'), fn ($query) => $query->where('barcode', 'like', '%'.$request->string('search')->toString().'%'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('barcode')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'total' => $book->copies()->count(),
            'available' => $book->copies()->where('status', 'available')->count(),
            'loaned' => $book->copies()->where('status', 'loaned')->count(),
            'reserved' => $book->copies()->where('status', 'reserved')->count(),
            'lost' => $book->copies()->where('status', 'lost')->count(),
            'damaged' => $book->copies()->where('status', 'damaged')->count(),
            'retired' => $book->copies()->where('status', 'retired')->count(),
        ];

        return view('copies.index', [
            'book' => $book,
            'copies' => $copies,
            'counts' => $counts,
            'books' => Book::orderBy('title')->get(),
        ]);
    }

    public function setLocationForBook(Book $book, Request $request)
    {
        $data = $request->validate(['location' => ['nullable', 'string', 'max:255']]);
        $book->copies()->update(['location' => $data['location'] ?: null]);
        AuditLog::record($request->user(), 'inventory.location_all', $book, ['location' => $data['location'] ?: null]);

        return back()->with('success', 'Location updated for every copy.');
    }

    public function setLocationForSelected(Book $book, Request $request)
    {
        $data = $request->validate([
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['required', 'integer', 'distinct', 'exists:book_copies,id'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);
        $updated = $book->copies()->whereKey($data['copy_ids'])->update(['location' => $data['location'] ?: null]);
        AuditLog::record($request->user(), 'inventory.location_selected', $book, [
            'copy_ids' => $data['copy_ids'],
            'location' => $data['location'] ?: null,
        ]);

        return back()->with('success', $updated.' selected copy/copies updated.');
    }

    public function destroy(Request $request, BookCopy $copy)
    {
        if (in_array($copy->status, ['loaned', 'reserved'], true)) {
            throw ValidationException::withMessages(['copy' => 'A loaned or reserved copy cannot be deleted.']);
        }
        if ($copy->loans()->exists()) {
            throw ValidationException::withMessages(['copy' => 'Copies with loan history cannot be deleted.']);
        }

        $book = $copy->book;
        $copy->delete();
        AuditLog::record($request->user(), 'inventory.copy_deleted', $book, ['barcode' => $copy->barcode]);

        return back()->with('success', 'Copy deleted.');
    }

    public function printAll(Book $book)
    {
        $copies = $book->copies()->orderBy('barcode')->get();

        return view('copies.print-all', compact('book', 'copies'));
    }

    public function printCopy(BookCopy $copy)
    {
        $copy->load('book');

        return view('copies.print', compact('copy'));
    }
}
