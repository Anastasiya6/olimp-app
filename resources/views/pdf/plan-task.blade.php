<style>
    th { border-top: 0.5pt solid #000000; border-bottom: 0.5pt solid #000000; }
</style>
<table width="100%" cellpadding="5" cellspacing="0" style="color: #000000;">
    <thead>
        <tr style="font-weight: bold;">
            <th width="8%" align="center">Матеріал</th>
            <th width="20%">Номер деталі</th>
            <th width="33%">Найменування деталі</th>
            <th width="7%" align="right">К-ть</th>
            <th width="12%">Замовлення</th>
            <th width="10%" align="center">Цех<br>відправник</th>
            <th width="10%" align="center">Цех<br>отримувач</th>
        </tr>
    </thead>
    <tbody>
        @forelse($planTasks as $item)
            <tr nobr="true">
                <td width="8%" align="center">{{ $item->material == 0 ? '−' : '+' }}</td>
                <td width="20%">{{ $item->designation->designation }}</td>
                <td width="33%">{{ $item->designation->name }}</td>
                <td width="7%" align="right">{{ $item->quantity }}</td>
                <td width="12%">{{ $item->orderName->name }}</td>
                <td width="10%" align="center">{{ $item->senderDepartment->number }}</td>
                <td width="10%" align="center">{{ $item->receiverDepartment->number }}</td>
            </tr>
        @empty
            <tr><td colspan="7" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
