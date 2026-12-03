<style>
    th { border-top: 0.5pt solid #000000; border-bottom: 0.5pt solid #000000; }
</style>
<table width="100%" cellpadding="3" cellspacing="0">
    <thead>
        <tr style="font-weight: bold;">
            <th width="6%">Номер<br>докум.</th>
            <th width="9%">Дата</th>
            <th width="14%">Номер вузла<br>або деталі</th>
            <th width="16%">Назва вузла або деталі</th>
            <th width="4%">К-ть</th>
            <th width="6%">Замов.</th>
            <th width="15%">Матеріал</th>
            <th width="5%">Од.</th>
            <th width="8%" style="font-size: 8pt;">Застосовн.</th>
            <th width="10%">Норма</th>
            <th width="7%">Норма<br>× коеф.</th>
        </tr>
    </thead>
    <tbody>
        @foreach($records as $record)
            @php
                $details = $record->materials->sortBy('material')->sortBy('sort')
                    ->groupBy(fn ($item) => data_get($item['detail'], 'designation', $item['detail']));
            @endphp
            <tr nobr="true">
                <td width="6%">{{ $record->document_number }}</td>
                <td width="9%">{{ \Carbon\Carbon::parse($record->document_date)->format('d.m.Y') }}</td>
                <td width="14%"><b>{{ $record->designation->designation }}</b></td>
                <td width="16%"><b>{{ $record->designation->name }}</b></td>
                <td width="4%"><b>{{ $record->quantity }}</b></td>
                <td width="6%"><b>{{ $record->orderName->name }}</b></td>
                <td width="45%" colspan="5"></td>
            </tr>
            @foreach($details as $detailNumber => $materials)
                @foreach($materials as $item)
                    <tr nobr="true">
                        <td width="15%" colspan="2"></td>
                        <td width="14%">{{ $detailNumber }}</td>
                        <td width="16%">{{ $item['detail_name'] ?? data_get($item['detail'], 'name') }}</td>
                        <td width="10%" colspan="2"></td>
                        <td width="15%">{{ $item['material'] }}</td>
                        <td width="5%">{{ $item['unit'] }}</td>
                        <td width="8%">{{ $item['quantity_per_product'] }}</td>
                        <td width="10%">{{ $item['sort'] == 0 ? $item['print_number'] . $item['multiplier_str'] . ' = ' : $item['print_number'] }}</td>
                        <td width="7%">{{ $item['sort'] == 0 ? round($item['print_value'] * $item['multiplier'], 3) : $item['print_value'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        @endforeach
    </tbody>
</table>
