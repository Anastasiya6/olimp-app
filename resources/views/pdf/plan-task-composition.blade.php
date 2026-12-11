<table width="100%" cellpadding="4" cellspacing="0">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="18%" nowrap="nowrap" style="white-space: nowrap;">Позначення</th>
            <th width="16%">Найменування</th>
            <th width="8%" align="right">У вузлі</th>
            <th width="9%" align="right">На комплект</th>
            <th width="8%" align="right">На замовл.</th>
            <th width="15%">Матеріал</th>
            <th width="5%">Од.</th>
            <th width="6%" align="right">Норма</th>
            <th width="7%" align="right">Разом</th>
            <th width="8%" align="right">Разом з коеф.</th>
        </tr>
    </thead>
    <tbody>
        @forelse($planTasks as $task)
            <tr nobr="true" style="font-weight: bold; background-color: #e8efed;">
                <td width="18%" nowrap="nowrap" style="white-space: nowrap;">{{ $task->designation->designation }}</td>
                <td width="16%">{{ $task->designation->name }}</td>
                <td width="8%"></td>
                <td width="9%" align="right">{{ $task->quantity }}</td>
                <td width="8%" align="right">{{ $task->quantity * $kitQuantity }}</td>
                <td colspan="5" width="41%">Цех {{ $task->senderDepartment->number }}&nbsp;&nbsp;{{ $task->receiverDepartment->number }}</td>
            </tr>
            @php
                $details = $task->materials->sortBy('material')->sortBy('sort')
                    ->groupBy(fn ($item) => data_get($item['detail'], 'designation', $item['detail']));
            @endphp
            @foreach($details->flatten(1) as $row)
                @php
                    $detail = $row['detail'];
                    $hasMaterial = in_array($row['type'], ['material', 'material_purchase'], true);
                    $depth = count($row['array_pred_quantity_node'] ?? []);
                    $total = $hasMaterial ? $row['print_value'] * $kitQuantity : null;
                @endphp
                <tr nobr="true">
                    <td width="18%" nowrap="nowrap" style="white-space: nowrap;">{{ $detail->designation ?? $detail }}</td>
                    <td width="16%">{{ $detail->name ?? $row['detail_name'] ?? '' }}</td>
                    <td width="8%" align="right">{{ $row['sort'] == 0 ? ($depth ? $row['quantity_node'] : '') : $row['norm'] }}</td>
                    <td width="9%" align="right">{{ $row['quantity_per_product'] * $task->quantity }}</td>
                    <td width="8%" align="right">{{ $row['quantity_per_product'] * $task->quantity * $kitQuantity }}</td>
                    <td width="15%">{{ $hasMaterial ? $row['material'] : '' }}</td>
                    <td width="5%">{{ $row['unit'] }}</td>
                    <td width="6%" align="right">{{ $hasMaterial ? $row['norm'] : '' }}</td>
                    <td width="7%" align="right">{{ $hasMaterial ? round($total, 3) : '' }}</td>
                    <td width="8%" align="right">{{ $hasMaterial ? round($total * $row['multiplier'], 3) : '' }}</td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="10" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
