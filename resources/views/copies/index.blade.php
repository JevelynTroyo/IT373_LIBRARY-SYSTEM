@extends('layouts.app')
@section('title', $book ? 'Inventory — '.$book->title : 'Physical inventory')
@section('content')
    @if (! $book)
        <h1>Physical inventory</h1>
        <p>No books have inventory copies.</p>
        <a href="{{ route('books.index') }}" role="button">Back to catalog</a>
    @else
        <section class="inventory-page">
            <a class="inventory-back" href="{{ route('books.index') }}">← Back to catalog</a>
            <header class="inventory-header">
                @if ($book->cover)
                    <img src="{{ asset('storage/'.$book->cover) }}" alt="Cover of {{ $book->title }}">
                @else
                    <div class="inventory-cover-placeholder">{{ $book->title }}</div>
                @endif
                <div>
                    <p class="inventory-label">Inventory</p>
                    <h1>{{ $book->title }}</h1>
                    <p>by {{ $book->author }}</p>
                </div>
                <div class="inventory-summary">
                    <article><strong>{{ $counts['total'] }}</strong><span>Total copies</span></article>
                    <article><strong>{{ $counts['available'] }}</strong><span>Available</span></article>
                    <article><strong>{{ $counts['loaned'] }}</strong><span>On loan</span></article>
                    <article><strong>{{ $counts['lost'] + $counts['damaged'] }}</strong><span>Lost / Damaged</span></article>
                </div>
            </header>

            <div class="inventory-tools">
                <form method="GET" action="{{ route('copies.book', $book) }}" class="inventory-filter">
                    <label>
                        <span>Search copy code</span>
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="LIB...">
                    </label>
                    <label>
                        <span>Status</span>
                        <select name="status">
                            <option value="">All statuses</option>
                            @foreach (['available' => 'Available', 'loaned' => 'On loan', 'reserved' => 'Reserved', 'lost' => 'Lost', 'damaged' => 'Damaged', 'retired' => 'Retired'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit">Filter</button>
                    <a href="{{ route('copies.book', $book) }}" role="button" class="catalog-clear-button">Clear</a>
                </form>

                <div class="inventory-location-tools">
                    <form method="POST" action="{{ route('copies.location-all', $book) }}">
                        @csrf @method('PATCH')
                        <label>
                            <span>Set location for all copies</span>
                            <input name="location" value="{{ old('location') }}" maxlength="255" placeholder="Shelf A-3">
                        </label>
                        <button type="submit">Apply to all</button>
                    </form>
                </div>

                <div class="inventory-print-links">
                    <a href="{{ route('copies.print-all', $book) }}" target="_blank" role="button">Print all labels</a>
                </div>
            </div>

            <form id="selected-location-form" method="POST" action="{{ route('copies.location-selected', $book) }}">
                @csrf @method('PATCH')
                <div class="inventory-bulk-location">
                    <label>
                        <span>Selected copies location</span>
                        <input name="location" maxlength="255" placeholder="Shelf A-3">
                    </label>
                    <button type="submit">Apply to selected</button>
                </div>
            </form>

                <div class="inventory-table-card">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select-all-copies" aria-label="Select all copies"></th>
                                <th>Copy code</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>QR code</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($copies as $copy)
                            @php
                                $currentLoan = $copy->loans->first(fn ($loan) => $loan->returned_at === null);
                                $statusClass = match ($copy->status) {
                                    'available' => 'green',
                                    'loaned' => 'yellow',
                                    'reserved' => 'blue',
                                    'lost' => 'red',
                                    'damaged' => 'orange',
                                    'retired' => 'gray',
                                    default => 'gray',
                                };
                            @endphp
                            <tr>
                                <td data-label="Select">
                                    <input class="copy-checkbox" type="checkbox" name="copy_ids[]" value="{{ $copy->id }}" form="selected-location-form">
                                </td>
                                <td data-label="Copy code"><code>{{ $copy->barcode }}</code></td>
                                <td data-label="Status">
                                    <span class="status-badge status-{{ $statusClass }}">
                                        {{ match ($copy->status) {
                                            'loaned' => 'On loan',
                                            'reserved' => 'Reserved',
                                            default => ucfirst($copy->status),
                                        } }}
                                    </span>
                                    @if ($copy->status === 'loaned' && $currentLoan)
                                        <small class="copy-loan-detail">{{ $currentLoan->user->name }} · due {{ $currentLoan->due_at->format('M d, Y') }}</small>
                                    @endif
                                </td>
                                <td data-label="Location">
                                    <form method="POST" action="{{ route('copies.update', $copy) }}" class="inline-location-form">
                                        @csrf @method('PATCH')
                                        <input type="text" name="location" value="{{ $copy->location }}" maxlength="255" placeholder="Not set" aria-label="Location for {{ $copy->barcode }}">
                                        <button type="submit" class="secondary">Set</button>
                                    </form>
                                </td>
                                <td data-label="QR code">
                                    <button type="button" class="qr-thumbnail-button" data-qr-src="{{ route('copies.qr', $copy) }}" aria-label="Enlarge QR code for {{ $copy->barcode }}">
                                        <img class="inventory-qr" src="{{ route('copies.qr', $copy) }}" alt="QR code for {{ $copy->barcode }}" width="72" height="72">
                                    </button>
                                </td>
                                <td data-label="Actions" class="inventory-actions">
                                    @if (! in_array($copy->status, ['loaned', 'reserved'], true))
                                        @foreach ([
                                            'damaged' => 'Mark damaged',
                                            'lost' => 'Mark lost',
                                            'retired' => 'Retire',
                                        ] as $status => $label)
                                            @if ($copy->status !== $status)
                                                <form method="POST" action="{{ route('copies.update', $copy) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $status }}">
                                                    <button type="submit" class="inventory-action-button secondary">{{ $label }}</button>
                                                </form>
                                            @endif
                                        @endforeach
                                        @if ($copy->status !== 'available')
                                            <form method="POST" action="{{ route('copies.update', $copy) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="available">
                                                <button type="submit" class="inventory-action-button">Restore available</button>
                                            </form>
                                        @endif
                                    @endif
                                    <a href="{{ route('copies.print', $copy) }}" target="_blank" class="inventory-action-button">Print label</a>
                                    @if (! in_array($copy->status, ['loaned', 'reserved'], true) && $copy->loans->isEmpty())
                                        <x-confirm-delete
                                            :action="route('copies.destroy', $copy)"
                                            :title="$copy->barcode"
                                            item-type="copy"
                                            button-text="Delete"
                                            button-class="secondary" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="inventory-empty">No copies match your filters.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            {{ $copies->links('vendor.pagination.catalog') }}
        </section>

        <dialog id="inventory-qr-dialog" class="inventory-qr-dialog">
            <button type="button" id="inventory-qr-close" aria-label="Close QR code">×</button>
            <img id="inventory-qr-large" alt="Enlarged QR code" width="360" height="360">
        </dialog>

        <script>
            const selectAllCopies = document.querySelector('#select-all-copies');
            selectAllCopies?.addEventListener('change', () => {
                document.querySelectorAll('.copy-checkbox').forEach((checkbox) => {
                    checkbox.checked = selectAllCopies.checked;
                });
            });

            const qrDialog = document.querySelector('#inventory-qr-dialog');
            const qrLarge = document.querySelector('#inventory-qr-large');
            document.querySelectorAll('.qr-thumbnail-button').forEach((button) => {
                button.addEventListener('click', () => {
                    qrLarge.src = button.dataset.qrSrc;
                    qrDialog.showModal();
                });
            });
            document.querySelector('#inventory-qr-close')?.addEventListener('click', () => qrDialog.close());
            qrDialog?.addEventListener('click', (event) => {
                const rect = qrDialog.getBoundingClientRect();
                if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
                    qrDialog.close();
                }
            });
        </script>
    @endif
@endsection
