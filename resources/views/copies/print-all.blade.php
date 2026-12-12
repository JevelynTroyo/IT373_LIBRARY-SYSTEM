<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print labels — {{ $book->title }}</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #fff; color: #111827; }
        .print-toolbar { padding: 1rem; border-bottom: 1px solid #ddd; }
        .print-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; padding: 12px; }
        .print-label { border: 1px solid #111827; border-radius: 6px; padding: 8px; text-align: center; break-inside: avoid; }
        .print-label img { width: 120px; height: 120px; image-rendering: pixelated; }
        .print-label h1 { margin: 4px 0; font-size: 12px; }
        .print-label code { display: block; font-size: 11px; }
        @media print {
            .print-toolbar { display: none; }
            body { print-color-adjust: exact; }
            .print-grid { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar"><button type="button" onclick="window.print()">Print all</button></div>
    <section class="print-grid">
        @foreach ($copies as $copy)
            <article class="print-label">
                <h1>{{ $book->title }}</h1>
                <img src="{{ route('copies.qr', $copy) }}" alt="QR code">
                <code>{{ $copy->barcode }}</code>
            </article>
        @endforeach
    </section>
</body>
</html>
