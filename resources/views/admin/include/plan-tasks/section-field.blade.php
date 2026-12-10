@php($selectedSection = (string) old('section_id', $item->section_id ?? ''))
@php($selectedBrigade = (string) old('brigade_id', $item->brigade_id ?? ''))
@php($brigadeOptions = $brigades->map(fn ($brigade) => ['id' => (string) $brigade->id, 'section_id' => (string) $brigade->section_id, 'number' => (string) $brigade->number])->values())
<div x-data='{
    sectionId: @json($selectedSection),
    brigadeId: @json($selectedBrigade),
    brigades: @json($brigadeOptions),
    get availableBrigades() { return this.brigades.filter(brigade => brigade.section_id === this.sectionId) },
    sectionChanged() {
        if (!this.availableBrigades.some(brigade => brigade.id === this.brigadeId)) this.brigadeId = "";
    }
}'>
<div class="mb-4">
    <label class="block">
        <span class="text-gray-700">Ділянка відправника</span>
        <select name="section_id" x-model="sectionId" x-on:change="sectionChanged()" class="catalog-input" aria-invalid="{{ $errors->has('section_id') ? 'true' : 'false' }}">
            <option value="">Без ділянки</option>
            @foreach($sections as $section)
                <option value="{{ $section->id }}">{{ $section->number }}</option>
            @endforeach
        </select>
    </label>
    @error('section_id')
        <div class="text-sm text-red-600">{{ $message }}</div>
    @enderror
</div>
<div class="mb-4" x-cloak x-show="sectionId !== '' && availableBrigades.length > 0">
    <label class="block">
        <span class="text-gray-700">Бригада відправника</span>
        <select name="brigade_id" x-model="brigadeId" class="catalog-input" aria-invalid="{{ $errors->has('brigade_id') ? 'true' : 'false' }}">
            <option value="" @selected($selectedBrigade === '')>Без бригади</option>
            @foreach($brigades as $brigade)
                <option value="{{ $brigade->id }}"
                    data-section-id="{{ $brigade->section_id }}"
                    x-bind:hidden="sectionId !== '{{ $brigade->section_id }}'"
                    x-bind:disabled="sectionId !== '{{ $brigade->section_id }}'"
                    @selected($selectedBrigade === (string) $brigade->id)>{{ $brigade->number }}</option>
            @endforeach
        </select>
    </label>
    @error('brigade_id')
        <div class="text-sm text-red-600">{{ $message }}</div>
    @enderror
</div>
</div>
