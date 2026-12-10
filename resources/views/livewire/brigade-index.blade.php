<div x-data="{}" x-on:brigade-edit-open.window="$dispatch('open-modal', 'edit-brigade')">
    <x-catalog.panel class="mb-5">
        <div class="flex justify-end">
            <x-catalog.button x-on:click="$dispatch('open-modal', 'create-brigade')" aria-haspopup="dialog" variant="primary" class="catalog-add-button shrink-0 lg:mb-1">
                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                Додати бригаду
            </x-catalog.button>
        </div>
    </x-catalog.panel>

    <x-catalog.table :items="$items">
        <x-slot:head>
            <tr>
                <th>Цех</th>
                <th>Ділянка</th>
                <th>Бригада</th>
                <th>Дії</th>
            </tr>
        </x-slot:head>
        @forelse($items as $brigade)
            <tr wire:key="brigade-row-{{ $brigade->id }}">
                <td>{{ $brigade->section?->department?->number ?? '—' }}</td>
                <td>{{ $brigade->section?->number ?? '—' }}</td>
                <td>{{ $brigade->number }}</td>
                <td>
                    <x-catalog.button wire:click="editBrigade({{ $brigade->id }})" wire:loading.attr="disabled" wire:target="editBrigade" aria-haspopup="dialog">
                        Редагувати
                    </x-catalog.button>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-10 text-center">Бригад поки немає.</td></tr>
        @endforelse
    </x-catalog.table>

    @foreach(['create' => 'Додати бригаду', 'edit' => 'Редагувати бригаду'] as $mode => $title)
        <div wire:key="{{ $mode }}-brigade-dialog">
            <x-modal :name="$mode.'-brigade'" maxWidth="2xl" :show="(bool) old('_brigade_'.$mode) && $errors->any()" focusable>
                <div role="dialog" aria-modal="true" aria-labelledby="{{ $mode }}-brigade-title">
                    <div class="flex items-start justify-between gap-4 border-b border-[#bfd8d1] bg-[#e3f1ee] px-5 py-4 sm:px-6">
                        <h3 id="{{ $mode }}-brigade-title" class="text-xl font-bold text-[#174a47]">{{ $title }}</h3>
                        <button type="button" x-on:click="$dispatch('close')" aria-label="Закрити форму бригади" class="rounded-md p-2 text-[#245b53] hover:bg-white">✕</button>
                    </div>
                    @if($mode === 'create' || $editingBrigade)
                        <div class="p-5 sm:p-6" wire:key="{{ $mode }}-brigade-form-{{ $mode === 'edit' ? $editingBrigade->id.'-'.$editFormVersion : 'new' }}">
                            @include('admin.include.brigades.form', ['inModal' => true, 'brigade' => $mode === 'edit' ? $editingBrigade : new \App\Models\Brigade(), 'sections' => $sections])
                        </div>
                    @endif
                </div>
            </x-modal>
        </div>
    @endforeach
</div>
