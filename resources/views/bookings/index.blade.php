<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">{{ __('Bookings') }}</h2>
            <a href="{{ route('bookings.create') }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                {{ __('Add New Booking') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/30 p-4 text-sm text-green-700 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-6 flex flex-col gap-4 rounded-lg bg-slate-50 dark:bg-slate-800 p-4 shadow-sm sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search-input" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Search Customer') }}</label>
                    <input id="search-input" type="search" value="{{ request('search', '') }}" class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Customer name') }}">
                </div>
                <div class="sm:w-56">
                    <label for="status-filter" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Status') }}</label>
                    <select id="status-filter" class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">{{ __('All') }}</option>
                        @foreach (['Upcoming', 'Ongoing', 'Overdue', 'Finished', 'Cancelled', 'Needs Attention'] as $bookingStatus)
                            <option value="{{ $bookingStatus }}" @selected(request('status') === $bookingStatus)>{{ __($bookingStatus) }}</option>
                        @endforeach
                    </select>
                </div>
                <button id="clear-booking-filters" type="button" class="inline-flex items-center justify-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Clear') }}
                </button>
            </div>

            <div class="overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="overflow-x-auto">
                    <table id="bookings-table" class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Car') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Customer') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Start') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('End') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @foreach ($bookings as $booking)
                                <tr data-search-row data-status="{{ $booking->status }}">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">
                                        {{ $booking->car->make }} {{ $booking->car->model }} ({{ $booking->car->plate_number }})
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ $booking->customer_name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</td>
                                    @php
                                        $statusClasses = match ($booking->status) {
                                            'Upcoming' => 'text-blue-600 font-bold',
                                            'Ongoing' => 'text-green-600 font-bold',
                                            'Overdue' => 'text-red-600 font-bold',
                                            'Finished' => 'text-slate-500 dark:text-slate-400',
                                            'Cancelled' => 'text-slate-500 dark:text-slate-400 line-through',
                                            'Needs Attention' => 'text-orange-500 font-bold',
                                            default => 'text-slate-800 dark:text-slate-100',
                                        };
                                    @endphp
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="{{ $statusClasses }}">{{ $booking->status }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex justify-end">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                                {{ __('View') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="no-matching-bookings" style="display: none;">
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No bookings match the selected filters.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p id="booking-pagination-summary" class="text-sm text-slate-600 dark:text-slate-300" aria-live="polite"></p>
                <nav aria-label="{{ __('Booking pagination') }}" class="flex items-center gap-2">
                    <button
                        id="booking-page-previous"
                        type="button"
                        class="rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        {{ __('Previous') }}
                    </button>
                    <span id="booking-page-indicator" class="min-w-20 text-center text-sm text-slate-600 dark:text-slate-300" aria-live="polite"></span>
                    <button
                        id="booking-page-next"
                        type="button"
                        class="rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        {{ __('Next') }}
                    </button>
                </nav>
            </div>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('#search-input');
        const statusFilter = document.querySelector('#status-filter');
        const bookingRows = document.querySelectorAll('#bookings-table tbody tr[data-search-row]');
        const clearBookingFilters = document.querySelector('#clear-booking-filters');
        const pageSummary = document.querySelector('#booking-pagination-summary');
        const pageIndicator = document.querySelector('#booking-page-indicator');
        const previousPageButton = document.querySelector('#booking-page-previous');
        const nextPageButton = document.querySelector('#booking-page-next');
        const noMatchingBookingsRow = document.querySelector('#no-matching-bookings');
        const rowsPerPage = 10;
        let currentPage = 1;

        const filterBookingRows = () => {
            const searchText = searchInput.value.trim().toLowerCase();
            const selectedStatus = statusFilter.value;
            const matchingRows = Array.from(bookingRows).filter((row) => {
                const matchesSearch = row.textContent.toLowerCase().includes(searchText);
                const matchesStatus = selectedStatus === '' || row.dataset.status === selectedStatus;

                return matchesSearch && matchesStatus;
            });
            const pageCount = Math.max(1, Math.ceil(matchingRows.length / rowsPerPage));
            currentPage = Math.min(currentPage, pageCount);
            const firstRowIndex = (currentPage - 1) * rowsPerPage;
            const lastRowIndex = Math.min(firstRowIndex + rowsPerPage, matchingRows.length);

            bookingRows.forEach((row) => {
                row.style.display = 'none';
            });
            matchingRows.slice(firstRowIndex, lastRowIndex).forEach((row) => {
                row.style.display = '';
            });

            noMatchingBookingsRow.style.display = matchingRows.length === 0 ? '' : 'none';
            pageSummary.textContent = matchingRows.length === 0
                ? '{{ __('No bookings match the selected filters.') }}'
                : `{{ __('Showing') }} ${firstRowIndex + 1}–${lastRowIndex} {{ __('of') }} ${matchingRows.length} {{ __('bookings') }}`;
            pageIndicator.textContent = `${currentPage} / ${pageCount}`;
            previousPageButton.disabled = currentPage === 1;
            nextPageButton.disabled = currentPage === pageCount;
        };

        searchInput.addEventListener('input', () => {
            currentPage = 1;
            filterBookingRows();
        });
        statusFilter.addEventListener('change', () => {
            currentPage = 1;
            filterBookingRows();
        });
        clearBookingFilters.addEventListener('click', () => {
            searchInput.value = '';
            statusFilter.value = '';
            currentPage = 1;
            filterBookingRows();
        });
        previousPageButton.addEventListener('click', () => {
            currentPage -= 1;
            filterBookingRows();
        });
        nextPageButton.addEventListener('click', () => {
            currentPage += 1;
            filterBookingRows();
        });
        filterBookingRows();
    </script>
</x-app-layout>
