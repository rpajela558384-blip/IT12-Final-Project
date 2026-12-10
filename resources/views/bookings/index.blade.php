<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Bookings') }}</h2>
            <a href="{{ route('bookings.create') }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                {{ __('Add New Booking') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300">
                    {{ session('success') }}
                </div>
            @endif

            <form method="GET" action="{{ route('bookings.index') }}" class="mb-6 flex flex-col gap-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="flex-1">
                    <label for="search-input" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Search') }}</label>
                    <input id="search-input" name="search" type="search" value="{{ request('search', '') }}" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100" placeholder="{{ __('Search') }}">
                </div>
                <div class="sm:w-56">
                    <label for="status-filter" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Status') }}</label>
                    <select id="status-filter" name="status" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('All') }}</option>
                        @foreach (['Upcoming', 'Ongoing', 'Overdue', 'Finished', 'Cancelled', 'Needs Attention'] as $bookingStatus)
                            <option value="{{ $bookingStatus }}" @selected(request('status') === $bookingStatus)>{{ __($bookingStatus) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date-from" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Start Date') }}</label>
                    <input id="date-from" name="date_from" type="date" value="{{ request('date_from') }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                </div>
                <div>
                    <label for="date-to" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('End Date') }}</label>
                    <input id="date-to" name="date_to" type="date" value="{{ request('date_to') }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                </div>
                <div>
                    <label for="booking-sort-id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('ID Sorting') }}</label>
                    <select id="booking-sort-id" name="sort_id" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('Default') }}</option>
                        <option value="asc" @selected(request('sort_id') === 'asc')>{{ __('Ascending') }}</option>
                        <option value="desc" @selected(request('sort_id') === 'desc')>{{ __('Descending') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Filter') }}
                </button>
                <button id="clear-booking-filters" type="button" class="inline-flex items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    {{ __('Clear') }}
                </button>
            </form>

            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table id="bookings-table" class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('ID') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Car') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Customer') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Start') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('End') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @foreach ($bookings as $booking)
                                <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50" data-search-row data-status="{{ $booking->status }}">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">#{{ $booking->id }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800 dark:text-neutral-100">
                                        {{ $booking->car->make }} {{ $booking->car->model }} ({{ $booking->car->plate_number }})
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->customer_name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</td>
                                    @php
                                        $statusClasses = match ($booking->status) {
                                            'Upcoming' => 'text-neutral-700 bg-neutral-100 border-neutral-200 dark:text-neutral-300 dark:bg-neutral-800 dark:border-neutral-700',
                                            'Ongoing' => 'text-green-700 bg-green-50 border-green-200 dark:text-green-300 dark:bg-green-950/60 dark:border-green-900/70',
                                            'Overdue' => 'text-red-700 bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-950/60 dark:border-red-900/70',
                                            'Finished' => 'text-green-700 bg-green-50 border-green-200 dark:text-green-300 dark:bg-green-950/60 dark:border-green-900/70',
                                            'Cancelled' => 'text-neutral-600 bg-neutral-100 border-neutral-200 dark:text-neutral-300 dark:bg-neutral-800 dark:border-neutral-700',
                                            'Needs Attention' => 'text-yellow-600 bg-yellow-50 border-yellow-200 dark:text-yellow-300 dark:bg-yellow-950/60 dark:border-yellow-900/70',
                                            default => 'text-neutral-700 bg-neutral-100 border-neutral-200 dark:text-neutral-300 dark:bg-neutral-800 dark:border-neutral-700',
                                        };
                                    @endphp
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $booking->status }}</span>
    
    @if($booking->status === 'Needs Attention')
        <div class="text-xs text-neutral-500 mt-1 max-w-[200px] whitespace-normal leading-tight">
            Car is unavailable or in use. Reassign or cancel.
        </div>
    @elseif($booking->status === 'Overdue')
        <div class="text-xs text-neutral-500 mt-1 max-w-[200px] whitespace-normal leading-tight">
            Past return time. Process return or extend.
        </div>
    @endif
</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex justify-end">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                {{ __('View') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="no-matching-bookings" style="display: none;">
                                <td colspan="7" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                                    {{ __('No bookings match the selected filters.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p id="booking-pagination-summary" class="text-sm text-neutral-600 dark:text-neutral-400" aria-live="polite"></p>
                <nav aria-label="{{ __('Booking pagination') }}" class="flex items-center gap-2">
                    <button
                        id="booking-page-previous"
                        type="button"
                        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
                    >
                        {{ __('Previous') }}
                    </button>
                    <span id="booking-page-indicator" class="min-w-20 text-center text-sm text-neutral-600 dark:text-neutral-400" aria-live="polite"></span>
                    <button
                        id="booking-page-next"
                        type="button"
                        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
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
                const rowText = row.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
                const matchesSearch = rowText.includes(searchText);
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
            window.location.href = '{{ route('bookings.index') }}';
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
