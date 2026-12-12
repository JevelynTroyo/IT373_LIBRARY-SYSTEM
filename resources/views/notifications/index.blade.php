@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <h1>Notifications</h1>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit" class="secondary">Mark all as read</button></form>
    @forelse ($notifications as $notification)
        <article class="{{ $notification->read_at ? '' : 'notification-unread' }}">
            <strong>{{ $notification->data['title'] ?? 'Library update' }}</strong>
            <p>{{ $notification->data['message'] ?? '' }}</p>
            <a href="{{ $notification->data['url'] ?? route('books.index') }}">Open</a>
            <small>{{ $notification->created_at->diffForHumans() }}</small>
            @if (! $notification->read_at)
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf<button type="submit" class="secondary">Mark as read</button></form>
            @endif
        </article>
    @empty
        <p>No notifications.</p>
    @endforelse
    {{ $notifications->links() }}
@endsection
