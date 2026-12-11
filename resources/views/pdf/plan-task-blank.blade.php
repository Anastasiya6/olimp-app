<style>
    table.plan-blank { border-collapse: collapse; }
    table.plan-blank th,
    table.plan-blank td { border: 0.5pt solid #000000; }
</style>
@php
    $detailWidth = 16;
    $applicabilityWidth = 10;
    $blankAreaWidth = 100 - $detailWidth - $applicabilityWidth;
    $kitColumnWidth = $blankAreaWidth / max(1, $kitCount);
@endphp
<table class="plan-blank" width="100%" cellpadding="3" cellspacing="0">
    <thead>
        <tr style="font-weight: bold; background-color: #e8efed;">
            <th width="{{ $detailWidth }}%">Деталь за планом</th>
            <th width="{{ $applicabilityWidth }}%" align="center">Застосовн.</th>
            <th colspan="{{ $kitCount }}" width="{{ $blankAreaWidth }}%" align="center">Графи за комплектами</th>
        </tr>
    </thead>
    <tbody>
        @forelse($details as $task)
            <tr nobr="true">
                <td width="{{ $detailWidth }}%">
                    <b>{{ $task->designation?->designation ?? '—' }}</b><br>{{ $task->designation?->name }}
                </td>
                <td width="{{ $applicabilityWidth }}%" align="center">
                    {{ $task->quantity }} × {{ $kitQuantity }} = {{ $task->quantity * $kitQuantity }}
                </td>
                @for($column = 0; $column < $kitCount; $column++)
                    <td width="{{ $kitColumnWidth }}%">&nbsp;</td>
                @endfor
            </tr>
        @empty
            <tr><td colspan="{{ 2 + $kitCount }}" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
