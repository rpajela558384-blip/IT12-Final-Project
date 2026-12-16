<x-app-layout>
    @php
        $isAdmin = Auth::user()->role === 'Admin';
    @endphp
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Cars') }}</h2>
            @if ($isAdmin)
                <a href="{{ route('cars.create') }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Add New Car') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/70 dark:bg-red-950/60 dark:text-red-300">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('cars.index') }}" class="mb-6 flex flex-col gap-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="flex-1">
                    <label for="search-input" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Search') }}</label>
                    <input id="search-input" name="search" type="search" value="{{ request('search', '') }}" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100" placeholder="{{ __('Search') }}">
                </div>
                <div class="sm:w-56">
                    <label for="car-status-filter" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Status') }}</label>
                    <select id="car-status-filter" name="status" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('All') }}</option>
                        <option value="Available" @selected(request('status') === 'Available')>{{ __('Available') }}</option>
                        <option value="Unavailable" @selected(request('status') === 'Unavailable')>{{ __('Unavailable') }}</option>
                    </select>
                </div>
                <div>
                    <label for="car-sort-id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('ID Sorting') }}</label>
                    <select id="car-sort-id" name="sort_id" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('Default') }}</option>
                        <option value="asc" @selected(request('sort_id') === 'asc')>{{ __('Ascending') }}</option>
                        <option value="desc" @selected(request('sort_id') === 'desc')>{{ __('Descending') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Filter') }}
                </button>
                <button id="clear-car-search" type="button" class="inline-flex items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    {{ __('Clear') }}
                </button>
            </form>

            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table id="cars-table" class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('ID') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Make') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Model') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Plate Number') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($cars as $car)
                                @php
                                    $carStatusClasses = $car->status === 'Available'
                                        ? 'text-green-700 bg-green-50 border-green-200 dark:text-green-300 dark:bg-green-950/60 dark:border-green-900/70'
                                        : 'text-yellow-600 bg-yellow-50 border-yellow-200 dark:text-yellow-300 dark:bg-yellow-950/60 dark:border-yellow-900/70';
                                @endphp
                                <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50" data-search-row>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">#{{ $car->id }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $car->make }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800 dark:text-neutral-100">{{ $car->model }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ $car->plate_number }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800 dark:text-neutral-100">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $carStatusClasses }}">{{ __($car->status) }}</span>
                                        @if ($car->is_disabled)
                                            <span class="ml-1 rounded-full border border-neutral-200 bg-neutral-100 px-2 py-1 text-xs font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">{{ __('Disabled') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex justify-end gap-3">
                                            @if ($car->is_disabled)
                                                @if ($isAdmin)
                                                    <form method="POST" action="{{ route('cars.enable', $car) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="button" data-confirm-title="{{ __('Enable Car?') }}" data-confirm-message="{{ __('Are you sure you want to enable this car?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                            {{ __('Enable') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            @else
                                                @if ($isAdmin)
                                                    <a href="{{ route('cars.rates', $car) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                        {{ __('Manage Rates') }}
                                                    </a>
                                                @endif
                                                <a href="{{ route('cars.edit', $car) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                    {{ __('Edit') }}
                                                </a>
                                                @if ($isAdmin)
                                                    <form method="POST" action="{{ route('cars.destroy', $car) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" data-confirm-title="{{ __('Disable Car?') }}" data-confirm-message="{{ __('Are you sure you want to disable this car?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                                            {{ __('Disable') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                                        {{ __('No cars found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-6">
                {{ $cars->links() }}
            </div>
        </div>
    </div>

    <script>
        const carSearch = document.querySelector('#search-input');
        const carRows = document.querySelectorAll('#cars-table tbody tr[data-search-row]');
        const clearCarSearch = document.querySelector('#clear-car-search');

        if (carSearch) {
            const filterCarRows = () => {
                const searchText = carSearch.value.trim().toLowerCase();

                carRows.forEach((row) => {
                    const rowText = row.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
                    row.style.display = rowText.includes(searchText) ? '' : 'none';
                });
            };

            carSearch.addEventListener('input', filterCarRows);
            clearCarSearch.addEventListener('click', () => {
                window.location.href = '{{ route('cars.index') }}';
            });
            filterCarRows();
        }
    </script>
</x-app-layout>
