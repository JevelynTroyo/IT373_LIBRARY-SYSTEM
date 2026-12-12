@extends('layouts.app')
@section('title', 'Member management')
@section('content')
    <h1>Member and account management</h1>
    <details>
        <summary>Create account</summary>
        <form method="POST" action="{{ route('members.store') }}">
            @csrf
            <label>Name <input name="name" required></label>
            <label>Email <input type="email" name="email" required></label>
            <label>Temporary password <input type="password" name="password" minlength="8" required></label>
            <label>Borrowing limit <input type="number" name="loan_limit" min="1" max="50" value="5" required></label>
            <button type="submit">Create account</button>
        </form>
    </details>
    @foreach ($members as $member)
        <article>
            <form method="POST" action="{{ route('members.update', $member) }}">
                @csrf @method('PUT')
                <label>Name <input name="name" value="{{ $member->name }}" required></label>
                <label>Email <input type="email" name="email" value="{{ $member->email }}" required></label>
                <label>Role
                    <input value="{{ $member->role }}" readonly>
                </label>
                <label>Borrowing limit <input type="number" name="loan_limit" min="1" max="50" value="{{ $member->loan_limit }}" required></label>
                @if (! $member->isAdmin())
                    <button type="submit">Save {{ $member->name }}</button>
                @else
                    <small>The administrator account is protected.</small>
                @endif
            </form>
            @if (! $member->isAdmin())
                <x-confirm-delete
                    :action="route('members.destroy', $member)"
                    :title="$member->name"
                    item-type="user"
                    button-text="Delete"
                    button-class="secondary" />
            @endif
        </article>
    @endforeach
    {{ $members->links() }}
@endsection
