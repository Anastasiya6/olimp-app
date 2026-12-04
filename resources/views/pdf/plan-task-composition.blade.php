<table width="100%" cellpadding="4" cellspacing="0">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="16%">Позначення</th>
            <th width="20%">Найменування</th>
            <th width="9%" align="right">У вузлі</th>
            <th width="9%" align="right">На комплект</th>
            <th width="9%" align="right">На замовл.</th>
            <th width="18%">Матеріал</th>
            <th width="5%">Од.</th>
            <th width="6%" align="right">Норма</th>
            <th width="8%" align="right">Разом з коеф.</th>
        </tr>
    </thead>
    <tbody>
        @forelse($planTasks as $task)
            <tr nobr="true" style="font-weight: bold; background-color: #e8efed;">
                <td width="16%">{{ $task->designation->designation }}</td>
                <td width="20%">{{ $task->designation->name }}</td>
                <td width="9%"></td>
                <td width="9%" align="right">{{ $task->quantity }}</td>
                <td width="9%" align="right">{{ $task->quantity * $kitQuantity }}</td>
                <td colspan="4" width="37%">Цех {{ $task->senderDepartment->number }}&nbsp;&nbsp;{{ $task->receiverDepartment->number }}</td>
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
                @endphp
                <tr nobr="true">
                    <td width="16%">{{ $detail->designation ?? $detail }}</td>
                    <td width="20%">{{ $detail->name ?? $row['detail_name'] ?? '' }}</td>
                    <td width="9%" align="right">{{ $row['sort'] == 0 ? ($depth ? $row['quantity_node'] : '') : $row['norm'] }}</td>
                    <td width="9%" align="right">{{ $row['quantity_per_product'] * $task->quantity }}</td>
                    <td width="9%" align="right">{{ $row['quantity_per_product'] * $task->quantity * $kitQuantity }}</td>
                    <td width="18%">{{ $hasMaterial ? $row['material'] : '' }}</td>
                    <td width="5%">{{ $row['unit'] }}</td>
                    <td width="6%" align="right">{{ $hasMaterial ? $row['norm'] : '' }}</td>
                    <td width="8%" align="right">{{ $hasMaterial ? round($row['print_value'] * $row['multiplier'] * $kitQuantity, 3) : '' }}</td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="9" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
