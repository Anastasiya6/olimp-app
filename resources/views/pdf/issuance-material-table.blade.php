<table>
    <thead>
    <tr>
        <th>Деталь</th>
        <th>Матеріал</th>
        <th>Норма на деталь</th>
        <th>Застосовн.</th>
        <th>Норма витрат на виріб</th>
        <th>Артикул 1С</th>
        <th>Матеріал 1С</th>
        <th>Кількість</th>
        <th>Факт кількість</th>
        <th>од.</th>
    </tr>
    </thead>

    <tbody>
    @foreach($document->items as $item)
        @php
            $norm = $normsByItem->get($item->id);
            $detailNumbers = $detailNumbersByItem[$item->id]->whenEmpty(fn () => collect([null]));
        @endphp
        @foreach($detailNumbers as $number)
            <tr>
                <td>
                    {{ $number ?? '—' }}
                    @if(filled($detailNames[$number] ?? null))
                        <br>{{ $detailNames[$number] }}
                    @endif
                </td>
                @if($loop->first)
                    <td rowspan="{{ $loop->count }}">{{ $item->material->name ?? $item->designation->name ?? '—' }}</td>
                @endif
                <td>{{ $norm['norm_list'][$number] ?? '—' }}</td>
                <td>{{ $norm['specification_quantity'][$number] ?? '—' }}</td>
                @if($loop->first)
                    <td rowspan="{{ $loop->count }}">{{ $norm === null ? '—' : $norm['print_value'] / $document->quantity }}</td>
                    <td rowspan="{{ $loop->count }}">{{ $item->importMaterial->article ?? '—' }}</td>
                    <td rowspan="{{ $loop->count }}">{{ $item->importMaterial->name ?? '—' }}</td>
                    <td rowspan="{{ $loop->count }}">{{ $item->quantity ?? 0 }}</td>
                    <td rowspan="{{ $loop->count }}">{{ $item->fact_quantity ?? 0 }}</td>
                    <td rowspan="{{ $loop->count }}">{{ $item->importMaterial->unit->unit ?? '—' }}</td>
                @endif
            </tr>
        @endforeach
    @endforeach
    </tbody>
</table>
