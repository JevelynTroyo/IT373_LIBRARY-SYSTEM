@extends('layouts.app')
@section('title', $book->title)
@section('content')
    <h1>{{ $book->title }}</h1>
    @if ($book->cover)
        <img src="{{ asset('storage/'.$book->cover) }}" alt="Cover of {{ $book->title }}" width="160">
    @endif
    <p>By {{ $book->author }}{{ $book->year ? ', '.$book->year : '' }}</p>
    <p>Category: {{ $book->category?->name ?? 'Uncategorized' }}</p>
    <p>ISBN: {{ $book->isbn ?? 'Not recorded' }} · Publisher: {{ $book->publisher ?? 'Not recorded' }}</p>
    <p>{{ $book->available_copies_count }} copy/copies currently available.</p>
    <p>Average rating: {{ $book->reviews_avg_rating ? number_format($book->reviews_avg_rating, 1).'/5' : 'Not rated yet' }}</p>
    @if ($book->description)<p>{{ $book->description }}</p>@endif
    @if ($book->digital_file)
        <a href="{{ route('books.digital', $book) }}" role="button">Download digital book</a>
    @endif
    @auth
        @if (! auth()->user()->isAdmin())
            <form method="POST" action="{{ route('reservations.store', $book) }}">
                @csrf
                <button type="submit">Reserve this book</button>
            </form>
            <h2>Write a review</h2>
            <form method="POST" action="{{ route('reviews.store', $book) }}">
                @csrf
                <label>Rating
                    <select name="rating" required>
                        @for ($rating = 5; $rating >= 1; $rating--)
                            <option value="{{ $rating }}">{{ $rating }} / 5</option>
                        @endfor
                    </select>
                </label>
                <label>Review <textarea name="comment" maxlength="2000"></textarea></label>
                <button type="submit">Save review</button>
            </form>
        @endif
    @endauth
    <h2>Reviews</h2>
    @forelse ($book->reviews as $review)
        <article>
            <strong>{{ $review->rating }}/5 — {{ $review->user->name }}</strong>
            @if ($review->comment)<p>{{ $review->comment }}</p>@endif
        </article>
    @empty
        <p>No reviews yet.</p>
    @endforelse
    @if (auth()->check() && auth()->user()->isAdmin())
        <h2>Inventory</h2>
        <p>
            <a href="{{ route('copies.book', $book) }}" role="button">Manage inventory copies</a>
        </p>
    @endif
    @if (auth()->check() && auth()->user()->isAdmin())
        @if (! $book->copies()->whereHas('loans', fn ($loans) => $loans->whereNull('returned_at'))->exists()
            && ! $book->reservations()->whereIn('status', ['pending', 'ready'])->exists())
            <x-confirm-delete
                :action="route('books.destroy', $book)"
                :title="$book->title"
                item-type="book"
                button-text="Delete book"
                button-class="secondary" />
        @endif
    @endif
@endsection
