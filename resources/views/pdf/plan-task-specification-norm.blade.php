<style>
    th { border-top: 0.5pt solid #000000; border-bottom: 0.5pt solid #000000; }
</style>
<table width="100%" cellpadding="5" cellspacing="0" style="color: #000000;">
    <thead>
        <tr style="font-weight: bold;">
            <th width="10%">Код 1С</th>
            <th width="32%">Найменування матеріалів</th>
            <th width="7%" align="center">Од.<br>вимір.</th>
            <th width="17%">Норма витрат<br>на виріб</th>
            <th width="16%">Норма × кількість<br>комплектів</th>
            <th width="13%">Разом з<br>коефіцієнтом</th>
            <th width="5%" align="center">Цех</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr nobr="true">
                <td width="10%">{{ $row['code'] }}</td>
                <td width="32%">{{ $row['material'] }}</td>
                <td width="7%" align="center">{{ $row['unit'] }}</td>
                <td width="17%">{{ $row['norm'] }}</td>
                <td width="16%">{{ $row['kitCalculation'] }}</td>
                <td width="13%">{{ $row['totalWithCoefficient'] }}</td>
                <td width="5%" align="center">{{ $department }}</td>
            </tr>
        @empty
            <tr><td colspan="7" align="center">За вибраними параметрами позицій немає.</td></tr>
        @endforelse
    </tbody>
</table>
