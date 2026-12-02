<style>
    th { border-top: 0.5pt solid #000000; border-bottom: 0.5pt solid #000000; }
</style>
<table width="100%" cellpadding="5" cellspacing="0" style="color: #000000;">
    <thead>
        <tr style="font-weight: bold;">
            <th width="9%" align="center">Матеріал</th>
            <th width="16%">Номер деталі</th>
            <th width="21%">Найменування деталі</th>
            <th width="12%" align="right">Застосовн.</th>
            <th width="10%" align="right">К-ть на<br>замовл.</th>
            <th width="12%">Замовлення</th>
            <th width="10%" align="center">Цех<br>відправник</th>
            <th width="10%" align="center">Цех<br>отримувач</th>
        </tr>
    </thead>
    <tbody>
        @forelse($planTasks as $item)
            <tr nobr="true">
                <td width="9%" align="center">{{ $item->material == 0 ? '−' : '+' }}</td>
                <td width="16%">{{ $item->designation->designation }}</td>
                <td width="21%">{{ $item->designation->name }}</td>
                <td width="12%" align="right">{{ $item->quantity }}</td>
                <td width="10%" align="right">{{ $item->quantity * $kitQuantity }}</td>
                <td width="12%">{{ $item->orderName->name }}</td>
                <td width="10%" align="center">{{ $item->senderDepartment->number }}</td>
                <td width="10%" align="center">{{ $item->receiverDepartment->number }}</td>
            </tr>
        @empty
            <tr><td colspan="8" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
