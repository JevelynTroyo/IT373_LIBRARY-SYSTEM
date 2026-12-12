@extends('layouts.app')
@section('title', 'Check out a book')
@section('content')
    <h1>Check out a book</h1>
    <form method="POST" action="{{ route('loans.store') }}">
        @csrf
        <label>Ready reservation (optional)
            <select name="reservation_id">
                <option value="">Manual checkout</option>
                @foreach ($reservations as $reservation)
                    <option value="{{ $reservation->id }}" @selected(old('reservation_id') == $reservation->id)>
                        #{{ $reservation->id }} — {{ $reservation->user->name }}: {{ $reservation->book->title }}
                        ({{ $reservation->reservedCopy->barcode }})
                    </option>
                @endforeach
            </select>
        </label>
        <label>Member
            <select name="user_id">
                <option value="">Select a member for manual checkout</option>
                @foreach ($members as $member)
                    <option value="{{ $member->id }}" @selected(old('user_id') == $member->id)>{{ $member->name }} ({{ $member->email }})</option>
                @endforeach
            </select>
        </label>
        <label>Copy barcode <input name="barcode" value="{{ old('barcode') }}"></label>
        <button type="submit">Check out</button>
    </form>
@endsection
