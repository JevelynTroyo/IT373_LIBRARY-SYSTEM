@extends('layouts.app')
@section('content')
    <h1>Edit a Book</h1>
    <form method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
        @csrf

        @if ($book->cover)
            <img src="{{ asset('storage/' . $book->cover) }}" alt="{{ $book->title }}" width="120">
        @endif

        <label>New cover photo - leave it empty to keep this one</label>
        <input type="file" name="cover" accept="image/*">
        @error('cover')
            <span>{{ $message }}</span>
        @enderror
        <label>Replace digital book (PDF or EPUB)</label>
        <input type="file" name="digital_file" accept=".pdf,.epub">
        @error('digital_file')<small>{{ $message }}</small>@enderror


        @method('PUT')
        <label>Title
            <input type="text" name="title" value="{{ old('title', $book->title) }}"
                @error('title') aria-invalid="true" @enderror>
        </label>
        @error('title')
            <small>{{ $message }}</small>
        @enderror
        <label>Author
            <input type="text" name="author" value="{{ old('author', $book->author) }}"
                @error('author') aria-invalid="true" @enderror>
        </label>
        @error('author')
            <small>{{ $message }}</small>
        @enderror
        <label>ISBN <input type="text" name="isbn" value="{{ old('isbn', $book->isbn) }}"></label>
        @error('isbn')<small>{{ $message }}</small>@enderror
        <label>Publisher <input type="text" name="publisher" value="{{ old('publisher', $book->publisher) }}"></label>
        @error('publisher')<small>{{ $message }}</small>@enderror
        <label>Description <textarea name="description">{{ old('description', $book->description) }}</textarea></label>
        @error('description')<small>{{ $message }}</small>@enderror

        <label>Year
            <input type="text" name="year" value="{{ old('year', $book->year) }}"
                @error('year') aria-invalid="true" @enderror>
        </label>
        @error('year')
            <small>{{ $message }}</small>
        @enderror

        <label>Category
            <select name="category_id">
                <option value="">-- Choose a category --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', isset($book) ? $book->category_id : null) == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </label>
        @error('category_id')
            <small>{{ $message }}</small>
        @enderror


        <button type="submit">Update</button>
    </form>
@endsection
