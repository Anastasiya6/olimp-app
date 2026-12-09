<table width="100%" cellpadding="4" cellspacing="0" border="0.5">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="{{ $detailWidth }}%">Деталь за планом</th>
            @if($maxDeliveryColumns > 0)
                <th colspan="{{ $maxDeliveryColumns }}" width="{{ $dateColumnWidth * $dateAreaWidth * $maxDeliveryColumns / 100 }}%">Дата документа / кількість</th>
            @else
                <th width="{{ $dateAreaWidth }}%">Дата документа / кількість</th>
            @endif
            @if($maxDeliveryColumns > 0 && $maxDeliveryColumns < $kitCount)
                <th width="{{ $dateColumnWidth * $dateAreaWidth * ($kitCount - $maxDeliveryColumns) / 100 }}%"></th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse($details as $task)
            @php($days = $quantitiesByDetail->get($task->designation_id, collect()))
            <tr nobr="true">
                <td width="{{ $detailWidth }}%"><b>{{ $task->designation?->designation ?? '—' }}</b><br>{{ $task->designation?->name }}</td>
                @if($maxDeliveryColumns === 0)
                    <td colspan="{{ $kitCount }}" width="{{ $dateAreaWidth }}%">—</td>
                @else
                    @for($column = 0; $column < $maxDeliveryColumns; $column++)
                        <td width="{{ $dateColumnWidth * $dateAreaWidth / 100 }}%" align="C" border="LRB" cellpadding="0" nowrap="nowrap" style="font-size: 4pt; text-align: center; white-space: nowrap;">
                            @if(isset($days[$column]))
                                <div align="center">{{ \Illuminate\Support\Carbon::parse($days[$column]->day)->format('d.m.Y') }}</div>
                                <div align="center"><b style="font-size: 11pt;">{{ $days[$column]->daily_quantity }}</b></div>
                            @endif
                        </td>
                    @endfor
                    @if($maxDeliveryColumns < $kitCount)
                        <td colspan="{{ $kitCount - $maxDeliveryColumns }}" width="{{ $dateColumnWidth * $dateAreaWidth * ($kitCount - $maxDeliveryColumns) / 100 }}%" border="RB"></td>
                    @endif
                @endif
            </tr>
        @empty
            <tr><td colspan="2">У плані вибраного замовлення немає деталей.</td></tr>
        @endforelse
    </tbody>
</table>
