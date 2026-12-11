<div x-data="{}" x-on:section-edit-open.window="$dispatch('open-modal', 'edit-section')">
    @if(session('error'))
        <div role="alert" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if(session('status'))
        <div role="status" class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    <x-catalog.panel class="mb-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-end">
            <x-catalog.button x-on:click="$dispatch('open-modal', 'create-section')" aria-haspopup="dialog" variant="primary" class="catalog-add-button shrink-0 lg:mb-1">
                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                Додати ділянку
            </x-catalog.button>
        </div>
    </x-catalog.panel>
    <x-catalog.table :items="$items">
        <x-slot:head>
            <tr>
                <th scope="col">Номер</th>
                <th scope="col">Цех</th>
                <th scope="col">Начальник ділянки</th>
                <th scope="col">Дії</th>
            </tr>
        </x-slot:head>
        @forelse($items as $item)
            <tr wire:key="section-row-{{ $item->id }}">
                <td class="break-words">{{ $item->number ?? '—' }}</td>
                <td class="break-words">{{ $item->department?->number ?? '—' }}</td>
                <td class="break-words">{{ $item->chief?->name ?? '—' }}</td>
                <td>
                    <x-catalog.button wire:click="editSection({{ $item->id }})" wire:loading.attr="disabled" wire:target="editSection" aria-haspopup="dialog">Редагувати</x-catalog.button>
                    <x-catalog.button variant="danger" aria-haspopup="dialog"
                        wire:click="requestDeleteSection({{ $item->id }})" wire:loading.attr="disabled" wire:target="requestDeleteSection">
                        Видалити
                    </x-catalog.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="py-10 text-center text-base font-normal text-slate-700">
                    Записів поки немає.
                </td>
            </tr>
        @endforelse
    </x-catalog.table>
    @foreach(['create' => 'Додати ділянку', 'edit' => 'Редагувати ділянку'] as $mode => $modalTitle)
        <div wire:key="{{ $mode }}-section-dialog">
            <x-modal :name="$mode.'-section'" maxWidth="2xl" :show="(bool) old('_section_'.$mode) && $errors->any()" focusable>
                <div role="dialog" aria-modal="true" aria-labelledby="{{ $mode }}-section-title">
                    <div class="flex items-start justify-between gap-4 border-b border-[#bfd8d1] bg-[#e3f1ee] px-5 py-4 sm:px-6">
                        <div>
                            <h3 id="{{ $mode }}-section-title" class="text-xl font-bold text-[#174a47]">{{ $modalTitle }}</h3>
                            <p class="mt-1 text-base text-slate-600">{{ $mode === 'create' ? 'Заповніть дані ділянки.' : 'Змініть дані та збережіть зміни.' }}</p>
                        </div>
                        <button type="button" x-on:click="$dispatch('close')" aria-label="Закрити форму ділянки"
                            class="rounded-md p-2 text-[#245b53] hover:bg-white focus:outline-none focus:ring-2 focus:ring-teal-600">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    @if($mode === 'create' || $editingSection)
                        <div class="p-5 sm:p-6" wire:key="{{ $mode }}-section-form-{{ $mode === 'edit' ? $editingSection->id.'-'.$editFormVersion : 'new' }}">
                            @include('admin.include.sections.form', ['inModal' => true, 'section' => $mode === 'edit' ? $editingSection : null])
                        </div>
                    @endif
                </div>
            </x-modal>
        </div>
    @endforeach
    <x-modal name="delete-section" maxWidth="md" focusable>
        <form method="POST" action="{{ route('sections.destroy', $deletingSectionId ?? 0) }}">
            @csrf
            @method('DELETE')
            <div role="dialog" aria-modal="true" aria-labelledby="delete-section-title">
                <div class="border-b border-[#bfd8d1] bg-[#e3f1ee] px-5 py-4">
                    <h3 id="delete-section-title" class="text-xl font-bold text-[#174a47]">Підтвердження видалення</h3>
                </div>
                <div class="p-5">
                    <p class="text-sm text-slate-700">Дійсно видалити ділянку <strong>{{ $deletingSectionName }}</strong>?</p>
                    <p class="mt-2 text-sm text-slate-600">Якщо до ділянки прив’язані бригади або записи плану, видалення буде скасовано.</p>
                </div>
                <div class="flex justify-end gap-2 border-t border-[#d4e5e0] px-5 py-4">
                    <x-catalog.button type="button" x-on:click="$dispatch('close')">Скасувати</x-catalog.button>
                    <x-catalog.button type="submit" variant="danger">Видалити</x-catalog.button>
                </div>
            </div>
        </form>
    </x-modal>
</div>
