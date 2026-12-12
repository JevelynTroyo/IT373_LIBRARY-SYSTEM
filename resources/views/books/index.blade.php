@extends('layouts.app')
@section('title', 'Book catalog')
@section('content')
    <section class="catalog-page">
        <h1>Book catalog</h1>
        @auth
            @if (auth()->user()->isAdmin())
                <p><a href="{{ route('books.create') }}" role="button">Add Book</a></p>
            @endif
        @endauth
        <form class="catalog-search" method="GET" action="{{ route('books.index') }}">
            <label class="catalog-field catalog-field-search">
                <span>Search title, author, ISBN, or publisher</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search books">
            </label>
            <label class="catalog-field">
                <span>Category</span>
                <select name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="catalog-field">
                <span>Availability</span>
                <select name="availability">
                    <option value="">Any</option>
                    <option value="available" @selected(request('availability') === 'available')>Available</option>
                    <option value="unavailable" @selected(request('availability') === 'unavailable')>Unavailable</option>
                </select>
            </label>
            <button class="catalog-search-button" type="submit">Search</button>
            <a class="catalog-clear-button" href="{{ route('books.index') }}" role="button">Clear</a>
        </form>
        <div class="catalog-grid">
        @forelse ($books as $book)
            <article class="book-card">
                <a class="book-card-link" href="{{ route('books.show', $book) }}">
                @if ($book->cover)
                    <img class="book-cover" src="{{ asset('storage/'.$book->cover) }}" alt="Cover of {{ $book->title }}">
                @else
                    <div class="book-cover book-cover-placeholder" aria-label="No cover available">
                        <span>{{ $book->title }}</span>
                    </div>
                @endif
                <div class="book-card-body">
                    <h2 class="book-title">{{ $book->title }}</h2>
                    <p class="book-author">{{ $book->author }}</p>
                    <span class="book-category">{{ $book->category?->name ?? 'Uncategorized' }}</span>
                    @if ($book->digital_file)
                        <a href="{{ route('books.read', $book) }}" class="status-badge status-green">Read for free</a>
                    @endif
                    @if ($book->available_copies_count > 0)
                        <span class="availability availability-available">
                            {{ $book->available_copies_count }} available
                        </span>
                    @else
                        <span class="availability availability-unavailable">Unavailable</span>
                    @endif
                </div>
                </a>
                @auth
                    @if (! auth()->user()->isAdmin())
                        @php
                            $activeLoan = $userActiveLoans->get($book->id);
                            $activeReservation = $userReservations->get($book->id)?->sortBy('created_at')->first();
                        @endphp
                        @if ($activeLoan)
                            <span class="status-badge status-yellow">On loan, due {{ $activeLoan->due_at->format('d M') }}</span>
                        @elseif ($activeReservation)
                            @if ($activeReservation->status === 'ready')
                                <span class="status-badge status-green">Reserved, ready for pickup</span>
                            @else
                                @php
                                    $position = \App\Models\Reservation::where('book_id', $book->id)
                                        ->where('status', 'pending')
                                        ->where('created_at', '<=', $activeReservation->created_at)
                                        ->count();
                                @endphp
                                <span class="status-badge status-yellow">Reserved, position #{{ $position }}</span>
                            @endif
                        @elseif ($book->available_copies_count > 0)
                            <form class="book-card-action" method="POST" action="{{ route('loans.borrow', $book) }}">
                                @csrf
                                <button type="submit">Borrow</button>
                            </form>
                        @else
                            <form class="book-card-action" method="POST" action="{{ route('reservations.store', $book) }}">
                                @csrf
                                <button type="submit">Reserve</button>
                            </form>
                        @endif
                    @endif
                    @if (auth()->user()->isAdmin())
                        <div class="book-card-actions">
                            <a class="book-edit-link" href="{{ route('books.edit', $book) }}">Edit</a>
                            @if (! $book->copies()->whereHas('loans', fn ($loans) => $loans->whereNull('returned_at'))->exists()
                                && ! $book->reservations()->whereIn('status', ['pending', 'ready'])->exists())
                                <x-confirm-delete
                                    :action="route('books.destroy', $book)"
                                    :title="$book->title"
                                    item-type="book"
                                    button-text="Delete"
                                    form-class="book-card-delete-form"
                                    button-class="secondary" />
                            @endif
                            <p class="book-copy-count">{{ $book->copies()->count() }} total · {{ $book->available_copies_count }} available</p>
                            <div class="book-history-links">
                                <a href="{{ route('loans.index', ['search' => $book->title]) }}">Loan history</a>
                                <a href="{{ route('reservations', ['search' => $book->title]) }}">Reservation history</a>
                            </div>
                        </div>
                    @endif
                @else
                    <p class="book-card-action"><a href="{{ route('login') }}">Sign in to borrow or reserve</a></p>
                @endauth
            </article>
        @empty
            <p>No books matched your search.</p>
        @endforelse
        </div>
        {{ $books->links('vendor.pagination.catalog') }}
    </section>
@endsection
