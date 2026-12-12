<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print label — {{ $copy->barcode }}</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #fff; color: #111827; }
        .print-toolbar { padding: 1rem; border-bottom: 1px solid #ddd; }
        .print-label {
            width: 320px; margin: 2rem auto; border: 1px solid #111827; border-radius: 8px;
            padding: 1.25rem; text-align: center; background: #fff;
        }
        .print-label img { width: 180px; height: 180px; image-rendering: pixelated; }
        .print-label h1 { margin: 0.5rem 0; font-size: 18px; }
        .print-label code { display: block; font-size: 16px; }
        @media print {
            .print-toolbar { display: none; }
            body { padding: 0; }
            .print-label { margin: 0 auto; break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar"><button type="button" onclick="window.print()">Print</button></div>
    <section class="print-label">
        <h1>{{ $copy->book->title }}</h1>
        <img src="{{ route('copies.qr', $copy) }}" alt="QR code">
        <code>{{ $copy->barcode }}</code>
    </section>
</body>
</html>
