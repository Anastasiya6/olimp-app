@php
    $datesWidth = 100 - $detailWidth;
    $dateWidth = $datesWidth / $dateColumns;
@endphp
<table width="100%" cellpadding="4" cellspacing="0" border="0.5">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="{{ $detailWidth }}%">Деталь за планом</th>
            <th colspan="{{ $dateColumns }}" width="{{ $datesWidth }}%">Дата документа / кількість</th>
        </tr>
    </thead>
    <tbody>
        @forelse($details as $task)
            @php($days = $quantitiesByDetail->get($task->designation_id, collect()))
            <tr nobr="true">
                <td width="{{ $detailWidth }}%"><b>{{ $task->designation?->designation ?? '—' }}</b><br>{{ $task->designation?->name }}</td>
                @forelse($days as $entry)
                    <td width="{{ $dateWidth }}%" align="center">
                        <span style="font-size: 8pt;">{{ \Illuminate\Support\Carbon::parse($entry->day)->format('d.m.Y') }}</span>
                        <br><b>{{ $entry->daily_quantity }}</b>
                    </td>
                @empty
                    <td colspan="{{ $dateColumns }}" width="{{ $datesWidth }}%">—</td>
                @endforelse
                @for($column = $days->count(); $days->isNotEmpty() && $column < $dateColumns; $column++)
                    <td width="{{ $dateWidth }}%"></td>
                @endfor
            </tr>
        @empty
            <tr><td colspan="{{ $dateColumns + 1 }}">У плані вибраного замовлення немає деталей.</td></tr>
        @endforelse
    </tbody>
</table>
