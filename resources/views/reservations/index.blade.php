@extends('layouts.app')
@section('title', $staffView ? 'All reservations' : 'My reservations')
@section('content')
    <h1>{{ $staffView ? 'All reservations' : 'My reservations' }}</h1>

    @if ($staffView)
        <form method="GET" action="{{ route('reservations') }}" class="catalog-search">
            <label class="catalog-field catalog-field-search">
                <span>Search user or book</span>
                <input type="search" name="search" value="{{ request('search') }}">
            </label>
            <label class="catalog-field">
                <span>Status</span>
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach (['pending' => 'Pending', 'ready' => 'Ready', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled', 'expired' => 'Expired'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Filter</button>
            <a href="{{ route('reservations') }}" role="button" class="catalog-clear-button">Clear</a>
        </form>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>User</th><th>Book</th><th>Date reserved</th><th>Status</th><th>Queue</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($reservations as $reservation)
                    @php
                        $position = $reservation->status === 'pending'
                            ? \App\Models\Reservation::where('book_id', $reservation->book_id)->where('status', 'pending')->where('created_at', '<=', $reservation->created_at)->count()
                            : null;
                    @endphp
                    <tr>
                        <td>{{ $reservation->user->name }}</td>
                        <td><a href="{{ route('books.show', $reservation->book) }}">{{ $reservation->book->title }}</a></td>
                        <td>{{ $reservation->created_at->toFormattedDateString() }}</td>
                        <td><span class="status-badge status-{{ match($reservation->status) { 'ready', 'fulfilled' => 'green', 'pending' => 'yellow', 'cancelled' => 'gray', 'expired' => 'red', default => 'gray' } }}">{{ ucfirst($reservation->status) }}</span></td>
                        <td>{{ $position ? '#'.$position : '—' }}</td>
                        <td>
                            @if ($reservation->status === 'pending')
                                <form method="POST" action="{{ route('reservations.mark-ready', $reservation) }}">@csrf<button type="submit">Mark ready</button></form>
                                <form method="POST" action="{{ route('reservations.cancel', $reservation) }}">@csrf<button type="submit" class="secondary">Cancel</button></form>
                            @elseif ($reservation->status === 'ready')
                                <form method="POST" action="{{ route('reservations.fulfill', $reservation) }}">@csrf<button type="submit">Fulfill</button></form>
                                <form method="POST" action="{{ route('reservations.expire', $reservation) }}">@csrf<button type="submit" class="secondary">Expire</button></form>
                                @if ($reservation->hold_expires_at)<small>Pickup by {{ $reservation->hold_expires_at->toFormattedDateString() }}</small>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No reservations found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @else
        @forelse ($reservations as $reservation)
            @php
                $position = $reservation->status === 'pending'
                    ? \App\Models\Reservation::where('book_id', $reservation->book_id)->where('status', 'pending')->where('created_at', '<=', $reservation->created_at)->count()
                    : null;
            @endphp
            <article>
                <h2><a href="{{ route('books.show', $reservation->book) }}">{{ $reservation->book->title }}</a></h2>
                <p>Reserved {{ $reservation->created_at->toFormattedDateString() }}</p>
                <p>
                    <span class="status-badge status-{{ match($reservation->status) { 'ready', 'fulfilled' => 'green', 'pending' => 'yellow', 'cancelled' => 'gray', 'expired' => 'red', default => 'gray' } }}">{{ ucfirst(str_replace('_', ' ', $reservation->status)) }}</span>
                    @if ($position)<span>Queue position #{{ $position }}</span>@endif
                    @if ($reservation->status === 'ready' && $reservation->hold_expires_at)<span>Pickup deadline: {{ $reservation->hold_expires_at->toFormattedDateString() }}</span>@endif
                </p>
                @if (in_array($reservation->status, ['pending', 'ready'], true))
                    <form method="POST" action="{{ route('reservations.cancel', $reservation) }}">@csrf<button type="submit" class="secondary">Cancel</button></form>
                @endif
            </article>
        @empty
            <p>You have no reservations.</p>
            <a href="{{ route('books.index') }}" role="button">Browse the catalog</a>
        @endforelse
    @endif
    {{ $reservations->links() }}
@endsection
