@php($blank = $blank ?? false)
<table width="100%" cellpadding="4" cellspacing="0" border="0.5">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="{{ $detailWidth }}%">Деталь за планом</th>
            <th width="{{ $applicabilityWidth }}%" align="center">Застосовн.</th>
            @if($blank)
                <th colspan="{{ $kitCount }}" width="{{ $dateAreaWidth }}%">Графи за комплектами</th>
            @elseif($maxDeliveryColumns > 0)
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
                <td width="{{ $applicabilityWidth }}%" align="center">{{ $task->quantity }} × {{ $kitCount }} = {{ $task->quantity * $kitCount }}</td>
                @if($maxDeliveryColumns === 0)
                    <td colspan="{{ $kitCount }}" width="{{ $dateAreaWidth }}%">—</td>
                @else
                    @for($column = 0; $column < $maxDeliveryColumns; $column++)
                        <td width="{{ $dateColumnWidth * $dateAreaWidth / 100 }}%" align="C" border="LRB" cellpadding="0" style="font-size: {{ $dateFontSize }}pt; font-weight: normal; text-align: center;">
                            @if(!$blank && isset($days[$column]))
                                @php($date = \Illuminate\Support\Carbon::parse($days[$column]->day))
                                <span style="font-size: {{ $dateFontSize }}pt; font-weight: normal;">{{ $date->format('d.m.') }}</span><br />
                                <span style="font-size: {{ $dateFontSize }}pt; font-weight: normal;">{{ $date->format('Y') }}</span><br />
                                <span style="font-size: 11pt; font-weight: bold;">{{ $days[$column]->daily_quantity }}</span>
                            @endif
                        </td>
                    @endfor
                    @if($maxDeliveryColumns < $kitCount)
                        <td colspan="{{ $kitCount - $maxDeliveryColumns }}" width="{{ $dateColumnWidth * $dateAreaWidth * ($kitCount - $maxDeliveryColumns) / 100 }}%" border="RB"></td>
                    @endif
                @endif
            </tr>
        @empty
            <tr><td colspan="3">У плані вибраного замовлення немає деталей.</td></tr>
        @endforelse
    </tbody>
</table>
