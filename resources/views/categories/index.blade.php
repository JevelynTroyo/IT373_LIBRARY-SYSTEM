@extends('layouts.app')
@section('title', 'Manage categories')
@section('content')
    <h1>Manage categories</h1>
    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        <label>Category name
            <input name="name" value="{{ old('name') }}" required maxlength="255">
        </label>
        <button type="submit">Add category</button>
    </form>

    @foreach ($categories as $category)
        <article>
            <form method="POST" action="{{ route('categories.update', $category) }}">
                @csrf @method('PUT')
                <label>Name
                    <input name="name" value="{{ $category->name }}" required maxlength="255">
                </label>
                <small>{{ $category->books_count }} book(s)</small>
                <button type="submit">Save</button>
            </form>
            <x-confirm-delete
                :action="route('categories.destroy', $category)"
                :title="$category->name"
                item-type="category"
                button-text="Delete"
                button-class="secondary" />
        </article>
    @endforeach
    {{ $categories->links() }}
@endsection
