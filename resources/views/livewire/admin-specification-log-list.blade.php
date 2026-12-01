    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <x-catalog.panel class="mb-4">
                <div class="flex flex-wrap items-end gap-3">
                    <label>
                        <span class="block text-sm font-medium text-[#245b53]">Назва деталі</span>
                        <input type="search" wire:model.live.debounce.350ms="detailName" maxlength="255" placeholder="Введіть назву або її частину" class="compact-search mt-1 w-full">
                    </label>
                    <x-catalog.button wire:click="resetSearch" variant="secondary" style="height: 36px; min-height: 36px; padding: 6px 12px; font-size: 14px; line-height: 20px;">Скинути</x-catalog.button>
                </div>
            </x-catalog.panel>
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-hidden overflow-x-auto border-b border-gray-200 bg-white p-6">

                    <div class="min-w-full align-middle">
                        <table class="min-w-full border divide-y divide-gray-200">
                            <thead>
                            <tr>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Дата</span>
                                </th>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Номер вузла</span>
                                </th>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Назва вузла</span>
                                </th>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Номер деталі</span>
                                </th>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Назва деталі</span>
                                </th>
                                <th class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Зміни</span>
                                </th>
                                <th scope="col" class="bg-gray-50 px-6 py-3 text-center">
                                    <span class="text-xs font-medium uppercase leading-4 tracking-wider text-gray-500">Хто змінив</span>
                                </th>
                            </tr>
                            </thead>

                            <tbody class="bg-white divide-y divide-gray-200 divide-solid">

                            @foreach($items as $item)
                                <tr class="bg-white">
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{{\Carbon\Carbon::parse($item->created_at)->format('d.m.Y H:i:s')}}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{!! $item->designation_number !!}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{{ $item->designation }}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{{ $item->detail_number }}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{{ $item->detail }}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 whitespace-no-wrap text-center">
                                        <strong>{{ $item->message }}</strong>
                                    </td>
                                    <td class="px-6 py-4 leading-5 text-gray-900 text-center">{{ $item->user?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="py-4">
                            {{ $items->links('livewire.pagination.material-stocks') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
