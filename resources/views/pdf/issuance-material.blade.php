<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Звіт</title>

    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 4px; overflow-wrap: break-word; }
        th { background: #f3f3f3; }
    </style>
</head>
<body>

<h2>Звіт видачі матеріалів #{{ $document->id }}</h2>

<p><strong>Замовлення: №</strong> {{ $document->order_name->name }}</p>

<p><strong>Дата:</strong> {{ $document->created_at }}</p>

<p><strong>Отримав:</strong>
    {{ $document->receivedByUser?->name ?? '—' }}
</p>

<p><strong>Відпустив:</strong>
    {{ $document->issuedByUser?->name ?? '—' }}
</p>

<p><strong>Деталь (на що брали):</strong>
    {{ trim(($document->designation?->designation ?? '') . ' ' . ($document->designation?->name ?? '')) ?: '—' }}
    @if($document->quantity !== null)
        <strong>Кількість:</strong> {{ $document->quantity }}
    @endif
</p>

@include('pdf.issuance-material-table')

</body>
</html>
