<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle ?? 'Видача матеріалів за замовленням' }} {{ $order->name }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 17px; margin: 0 0 12px; }
        p { margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 16px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #777; padding: 6px; vertical-align: top; overflow-wrap: break-word; }
        th { background: #eeeeee; }
        .quantity { text-align: right; white-space: nowrap; }
        .empty { text-align: center; padding: 18px; }
    </style>
</head>
<body>
    <h1>{{ $reportTitle ?? 'Видача матеріалів за замовленням' }}</h1>
    <p><strong>Замовлення:</strong> {{ $order->name }} @if(!empty($dateFrom) || !empty($dateTo)) <span> | &#1055;&#1077;&#1088;&#1110;&#1086;&#1076;: {{ $dateFrom ? \Illuminate\Support\Carbon::parse($dateFrom)->format('d.m.Y') : '' }}{{ $dateFrom && $dateTo ? ' — ' : '' }}{{ $dateTo ? \Illuminate\Support\Carbon::parse($dateTo)->format('d.m.Y') : '' }}</span> @endif</p>
    <p>{{ ($postedOnly ?? false) ? 'Лише проведені документи.' : 'Усі документи.' }}</p>
    <p>Сформовано: {{ $generatedAt->format('d.m.Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th style="width: 8%">Код 1С</th>
                <th style="width: 10%">Артикул 1С</th>
                <th style="width: 25%">Матеріал</th>
                <th style="width: 7%">Од. вим.</th>
                <th style="width: 10%">Видано всього</th>
                <th style="width: 13%">Документи видачі</th>
                <th style="width: 13%">Здаточні</th>
                {{-- <th style="width: 14%">Кількість всього</th> --}}
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row['code'] }}</td>
                    <td>{{ $row['article'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['unit'] }}</td>
                    <td class="quantity">{{ rtrim(rtrim(number_format($row['quantity'], 6, ',', ' '), '0'), ',') }}</td>
                    <td>{{ implode(', ', $row['documents']) }}</td>
                    <td>{{ !empty($row['delivery_notes']) ? implode(', ', $row['delivery_notes']) : '—' }}</td>
                    {{-- <td class="quantity">{{ rtrim(rtrim(number_format($row['delivery_quantity'], 6, ',', ' '), '0'), ',') }}</td> --}}
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">За цим замовленням немає матеріалів у проведених документах видачі.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
