@extends('layouts.app')
@section('title', $staffView ? 'All loans' : 'My loans')
@section('content')
    @if ($staffView)
        <h1>All loans</h1>

        <div class="loan-summary">
            <article><strong>{{ $activeCount }}</strong><span>Active loans</span></article>
            <article><strong>{{ $overdueCount }}</strong><span>Overdue loans</span></article>
            <article><strong>{{ $dueSoonCount }}</strong><span>Due within 3 days</span></article>
            <article><strong>{{ $returnedThisMonthCount }}</strong><span>Returned this month</span></article>
        </div>

        @php
            $loanListRoute = request()->routeIs('my.loans') ? route('my.loans') : route('loans.index');
        @endphp
        <form method="GET" action="{{ $loanListRoute }}" class="catalog-search">
            <label class="catalog-field catalog-field-search">
                <span>Search member or book</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Member or book title">
            </label>
            <label class="catalog-field">
                <span>Status</span>
                <select name="status">
                    @foreach (['all' => 'All', 'active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status', 'active') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Filter</button>
            <a href="{{ $loanListRoute }}" role="button" class="catalog-clear-button">Clear</a>
        </form>

        <p><a href="{{ route('loans.checkout') }}" role="button">Issue a book</a></p>

        <div style="overflow-x:auto">
            <table class="loan-table">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Borrowed</th>
                        <th>Due date</th>
                        <th>Days remaining / overdue</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($loans as $loan)
                    @php
                        $overdue = ! $loan->returned_at && $loan->due_at->isPast();
                        $dueSoon = ! $loan->returned_at && ! $overdue && $loan->due_at->lte(now()->addDays(3));
                        $days = now()->startOfDay()->diffInDays($loan->due_at->startOfDay(), false);
                        $waitingForBook = $waitingReservations->get($loan->bookCopy->book_id, collect());
                        $hasOthersWaiting = ! $loan->returned_at
                            && $waitingForBook->contains(fn ($reservation) => $reservation->user_id !== $loan->user_id);
                        $canRenew = ! $loan->returned_at && ! $overdue && ! $hasOthersWaiting
                            && $loan->renewal_count < config('library.max_renewals');
                    @endphp
                    <tr class="{{ $overdue ? 'loan-row-overdue' : '' }}">
                        <td>
                            <a href="{{ route('members.index') }}">{{ $loan->user->name }}</a>
                        </td>
                        <td><a href="{{ route('books.show', $loan->bookCopy->book) }}">{{ $loan->bookCopy->book->title }}</a></td>
                        <td>{{ $loan->created_at->format('M d, Y') }}</td>
                        <td>{{ $loan->due_at->format('M d, Y') }}</td>
                        <td>
                            @if ($loan->returned_at)
                                Returned {{ $loan->returned_at->format('M d, Y') }}
                            @elseif ($overdue)
                                {{ abs((int) $days) }} day(s) overdue
                            @else
                                {{ max(0, (int) $days) }} day(s) left
                            @endif
                        </td>
                        <td>
                            <span class="status-badge status-{{ $loan->returned_at ? 'gray' : ($overdue ? 'red' : ($dueSoon ? 'yellow' : 'green')) }}">
                                {{ $loan->returned_at ? 'Returned' : ($overdue ? 'Overdue' : ($dueSoon ? 'Due soon' : 'Active')) }}
                            </span>
                        </td>
                        <td>
                            @if (! $loan->returned_at)
                                <form method="POST" action="{{ route('loans.return', $loan) }}">
                                    @csrf
                                    <button type="submit" class="loan-action-button">Mark returned</button>
                                </form>
                                @if ($canRenew)
                                    <form method="POST" action="{{ route('loans.renew', $loan) }}">
                                        @csrf
                                        <button type="submit" class="loan-action-button secondary">Renew</button>
                                    </form>
                                @endif
                            @else
                                <span>—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="loan-empty">No loans match your filters
                                <a href="{{ $loanListRoute }}">Clear</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $loans->links('vendor.pagination.catalog') }}

        @if ($ownLoans->isNotEmpty())
            <h2>My own loans</h2>
            <div class="loan-own-list">
                @foreach ($ownLoans as $loan)
                    <article>
                        <strong>{{ $loan->bookCopy->book->title }}</strong>
                        <span>Due {{ $loan->due_at->format('M d, Y') }}</span>
                        @if ($loan->returned_at)
                            <span class="status-badge status-gray">Returned {{ $loan->returned_at->format('M d, Y') }}</span>
                        @else
                            <span class="status-badge status-{{ $loan->due_at->isPast() ? 'red' : 'green' }}">
                                {{ $loan->due_at->isPast() ? 'Overdue' : 'Active' }}
                            </span>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    @else
        <h1>My loans</h1>
        <h2>Current</h2>
        @forelse ($currentLoans as $loan)
            @php
                $overdue = $loan->due_at->isPast();
                $dueSoon = ! $overdue && $loan->due_at->lte(now()->addDays(3));
                $daysRemaining = now()->startOfDay()->diffInDays($loan->due_at->startOfDay(), false);
                $waitingForBook = $waitingReservations->get($loan->bookCopy->book_id, collect());
                $hasOthersWaiting = $waitingForBook->contains(fn ($reservation) => $reservation->user_id !== $loan->user_id);
                $canRenew = ! $overdue && ! $hasOthersWaiting && $loan->renewal_count < config('library.max_renewals');
            @endphp
            <article class="user-loan-card">
                <h3>{{ $loan->bookCopy->book->title }}</h3>
                <p>
                    Due {{ $loan->due_at->format('M d, Y') }} ·
                    {{ $overdue ? abs((int) $daysRemaining).' days overdue' : $daysRemaining.' days left' }}
                </p>
                <p>
                    <span class="status-badge status-{{ $overdue ? 'red' : ($dueSoon ? 'yellow' : 'green') }}">
                        {{ $overdue ? 'Overdue' : ($dueSoon ? 'Due soon' : 'Active') }}
                    </span>
                </p>
                @if ($loan->fine_amount > 0)
                    <p>Fine owed: ${{ number_format((float) $loan->fine_amount, 2) }}</p>
                @endif
                @if ($canRenew)
                    <form class="user-loan-renew" method="POST" action="{{ route('loans.renew', $loan) }}">
                        @csrf
                        <button type="submit">Renew</button>
                    </form>
                @endif
            </article>
        @empty
            <p>You have no current loans.</p>
        @endforelse

        <h2>History</h2>
        @forelse ($historyLoans as $loan)
            <article>
                <h3>{{ $loan->bookCopy->book->title }}</h3>
                <p>Borrowed {{ $loan->created_at->format('M d, Y') }} · Returned {{ $loan->returned_at->format('M d, Y') }}</p>
            </article>
        @empty
            <p>You have no returned loan history.</p>
        @endforelse

        @if ($historyLoans->isEmpty() && $currentLoans->isEmpty())
            <a href="{{ route('books.index') }}" role="button">Browse the catalog</a>
        @endif
        {{ $historyLoans->links() }}
    @endif
@endsection
