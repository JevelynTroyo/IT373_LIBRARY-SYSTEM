@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
    <h1>Audit log</h1>
    @forelse ($logs as $log)
        <article>
            <strong>{{ $log->action }}</strong>
            <p>{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->toDateTimeString() }}</p>
            @if ($log->details)<pre>{{ json_encode($log->details, JSON_PRETTY_PRINT) }}</pre>@endif
        </article>
    @empty
        <p>No audit events recorded.</p>
    @endforelse
    {{ $logs->links() }}
@endsection
