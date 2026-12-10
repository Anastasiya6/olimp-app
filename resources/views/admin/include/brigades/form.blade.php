@php
    $editing = $brigade->exists;
    $restoreInput = !($inModal ?? false) || ($editing ? (string) old('_brigade_edit') === (string) $brigade->id : (bool) old('_brigade_create'));
    $prefix = $editing ? 'edit-brigade' : 'create-brigade';
@endphp
<form method="POST" action="{{ $editing ? route('brigades.update', $brigade) : route('brigades.store') }}" class="catalog-form">
    @csrf
    @if($editing)
        @method('PUT')
    @endif
    @if($inModal ?? false)
        <input type="hidden" name="{{ $editing ? '_brigade_edit' : '_brigade_create' }}" value="{{ $editing ? $brigade->id : 1 }}">
    @endif
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="{{ $prefix }}-section" class="catalog-label">Ділянка</label>
            <select id="{{ $prefix }}-section" name="section_id" required class="catalog-input">
                <option value="">Оберіть ділянку</option>
                @foreach($sections as $section)
                    <option value="{{ $section->id }}" @selected((string) ($restoreInput ? old('section_id', $brigade->section_id) : $brigade->section_id) === (string) $section->id)>
                        Цех {{ $section->department?->number }} · Ділянка {{ $section->number }}
                    </option>
                @endforeach
            </select>
            @if($restoreInput)
                @error('section_id')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            @endif
        </div>
        <div>
            <label for="{{ $prefix }}-number" class="catalog-label">Номер бригади</label>
            <input id="{{ $prefix }}-number" type="text" name="number" required maxlength="20"
                value="{{ $restoreInput ? old('number', $brigade->number) : $brigade->number }}" class="catalog-input">
            @if($restoreInput)
                @error('number')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            @endif
        </div>
    </div>
    <div class="mt-6 flex justify-end gap-3 border-t border-[#d4e5e0] pt-5">
        @if($inModal ?? false)
            <x-catalog.button x-on:click="$dispatch('close')">Скасувати</x-catalog.button>
        @else
            <x-catalog.button :href="route('brigades.index')">Скасувати</x-catalog.button>
        @endif
        <x-catalog.button type="submit" variant="primary">Зберегти</x-catalog.button>
    </div>
</form>
