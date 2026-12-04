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

@foreach($documents as $document)
    <div style="font-size: 12px; margin-bottom: 15px; line-height: 1.6;">

        <strong>Звіт:</strong> #{{ $document->id }}<br>

        <strong>Замовлення:</strong> {{ $document->order_name->name ?? '—' }}
        <strong>Дата:</strong> {{ $document->created_at }}
        <strong>Отримав:</strong> {{ $document->issued_to_employee ?? '—' }}
        <strong>Відпустив:</strong> {{ $document->issued_by_employee ?? '—' }}

        <br>

        <strong>Деталь:</strong>
        {{ trim(($document->designation?->designation ?? '') . ' ' . ($document->designation?->name ?? '')) ?: '—' }}
        @if($document->quantity !== null)
            <strong>Кількість:</strong> {{ $document->quantity }}
        @endif

    </div>

    @include('pdf.issuance-material-table', $dataByDocument[$document->id])
@endforeach
</body>
</html>
