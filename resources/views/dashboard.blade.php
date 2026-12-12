@extends('layouts.app')
@section('title', 'Library reports')
@section('content')
    <h1>Library dashboard and reports</h1>
    <div class="grid">
        <article>Titles: {{ $booksCount }}</article>
        <article>Physical copies: {{ $copiesCount }}</article>
        <article>Available copies: {{ $availableCount }}</article>
        <article>Users: {{ $usersCount }}</article>
        <article>Categories: {{ $categoriesCount }}</article>
        <article>Active loans: {{ $activeLoansCount }}</article>
        <article>Overdue loans: {{ $overdueCount }}</article>
        <article>Active reservations: {{ $reservationsCount }}</article>
        <article>Unpaid fines: ${{ number_format((float) $unpaidFines, 2) }}</article>
    </div>
    <h2>Most borrowed books</h2>
    <ol>
        @forelse ($popularBooks as $book)
            <li>{{ $book->title }} by {{ $book->author }} — {{ $book->loans_count }} loan(s)</li>
        @empty
            <li>No borrowing activity yet.</li>
        @endforelse
    </ol>
    <h2>Management</h2>
    <p>
        <a href="{{ route('books.create') }}" role="button">Add Book</a>
        <a href="{{ route('categories.index') }}" role="button">Manage Categories</a>
        <a href="{{ route('members.index') }}" role="button">Manage Users</a>
        <a href="{{ route('loans.index') }}" role="button">Manage Loans</a>
    </p>
@endsection
