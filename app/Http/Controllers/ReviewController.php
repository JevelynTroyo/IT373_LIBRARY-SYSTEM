<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Book $book)
    {
        abort_unless(! $request->user()->isAdmin(), 403);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $review = $request->user()->reviews()->updateOrCreate(['book_id' => $book->id], $data);
        AuditLog::record($request->user(), 'review.saved', $review);

        return back()->with('success', 'Your review was saved.');
    }
}
