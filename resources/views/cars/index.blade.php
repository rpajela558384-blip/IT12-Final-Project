<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">{{ __('Cars') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/30 p-4 text-sm text-green-700 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/30 p-4 text-sm text-red-700 dark:text-red-200">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-6 flex flex-wrap justify-between gap-3">
                @if ($showDisabled)
                    <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                        {{ __('Hide Disabled Cars') }}
                    </a>
                @else
                    <a href="{{ route('cars.index', ['show_disabled' => 'true']) }}" class="inline-flex items-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                        {{ __('Show Disabled Cars') }}
                    </a>
                @endif

                <a href="{{ route('cars.create') }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Add New Car') }}
                </a>
            </div>

            <div class="mb-6 flex flex-col gap-4 rounded-lg bg-slate-50 dark:bg-slate-800 p-4 shadow-sm sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search-input" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Search Cars') }}</label>
                    <input id="search-input" type="search" value="{{ request('search', '') }}" class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Make, model, or plate number') }}">
                </div>
                <button id="clear-car-search" type="button" class="inline-flex items-center justify-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Clear') }}
                </button>
            </div>

            <div class="overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="overflow-x-auto">
                    <table id="cars-table" class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Make') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Model') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Plate Number') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @forelse ($cars as $car)
                                <tr data-search-row>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ $car->make }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ $car->model }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ $car->plate_number }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">
                                        {{ $car->status }}
                                        @if ($car->is_disabled)
                                            <span class="ml-1 rounded bg-slate-300 dark:bg-slate-700 px-2 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Disabled') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex justify-end gap-3">
                                            @if ($car->is_disabled)
                                                <form method="POST" action="{{ route('cars.enable', $car) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="inline-flex items-center rounded bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                                        {{ __('Enable') }}
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ route('cars.rates', $car) }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                                    {{ __('Manage Rates') }}
                                                </a>
                                                <a href="{{ route('cars.edit', $car) }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                                    {{ __('Edit') }}
                                                </a>
                                                <form method="POST" action="{{ route('cars.destroy', $car) }}" onsubmit="return confirm('{{ __('Disable this car?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center rounded bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                                        {{ __('Disable') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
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
                    row.style.display = row.textContent.toLowerCase().includes(searchText) ? '' : 'none';
                });
            };

            carSearch.addEventListener('input', filterCarRows);
            clearCarSearch.addEventListener('click', () => {
                carSearch.value = '';
                filterCarRows();
            });
            filterCarRows();
        }
    </script>
</x-app-layout>
