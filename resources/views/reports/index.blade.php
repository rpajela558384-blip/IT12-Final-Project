<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">{{ __('Reports') }}</h2>
            <a href="{{ route('reports.pdf') }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                {{ __('Export to PDF') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('reports.index') }}" class="mb-8 flex flex-col gap-4 rounded-lg bg-slate-50 p-4 shadow-sm dark:bg-slate-800 sm:flex-row sm:flex-wrap sm:items-end">
                <div>
                    <label for="start-date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Start Date') }}</label>
                    <input id="start-date" name="start_date" type="date" value="{{ $startDate->toDateString() }}" class="rounded-md border-slate-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-slate-600">
                </div>
                <div>
                    <label for="end-date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('End Date') }}</label>
                    <input id="end-date" name="end_date" type="date" value="{{ $endDate->toDateString() }}" min="{{ $startDate->toDateString() }}" class="rounded-md border-slate-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-slate-600">
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800">
                    {{ __('Generate') }}
                </button>
            </form>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Total Bookings') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ number_format($totalBookings) }}</p>
                </section>

                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Total Revenue') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800 dark:text-slate-100">PHP {{ number_format($totalRevenue, 2) }}</p>
                </section>

                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Average Trip Value') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800 dark:text-slate-100">
                        {{ $averageTripValue === null ? __('N/A') : 'PHP '.number_format($averageTripValue, 2) }}
                    </p>
                </section>

                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Most Rented Car') }}</h3>
                    @if ($mostBookedCar)
                        <p class="mt-3 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $mostBookedCar->make }} {{ $mostBookedCar->model }}</p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Plate: :plate', ['plate' => $mostBookedCar->plate_number]) }}</p>
                    @else
                        <p class="mt-3 text-2xl font-bold text-slate-400 dark:text-slate-500">{{ __('N/A') }}</p>
                    @endif
                </section>
            </div>

            @php
                $bookingChartLabels = $bookingsByCar->map(
                    fn ($bookingSummary) => $bookingSummary->car->make.' '.$bookingSummary->car->model.' ('.$bookingSummary->car->plate_number.')',
                )->values();
                $bookingChartValues = $bookingsByCar->pluck('total_bookings')->values();
                $bookingStatusLabels = $bookingStatusBreakdown->map(
                    fn ($statusSummary) => __($statusSummary->status),
                )->values();
                $bookingStatusValues = $bookingStatusBreakdown->pluck('total')->values();
                $bookingStatusColors = $bookingStatusBreakdown->map(fn ($statusSummary) => match ($statusSummary->status) {
                    'Finished' => '#16a34a',
                    'Ongoing' => '#15803d',
                    'Upcoming' => '#94a3b8',
                    'Cancelled' => '#64748b',
                    'Overdue' => '#b91c1c',
                    'Needs Attention' => '#ca8a04',
                    default => '#6b7280',
                })->values();
            @endphp

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg bg-slate-50 p-6 shadow-sm dark:bg-slate-800">
                    <h3 class="mb-4 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Booking Status Breakdown') }}</h3>
                    <div class="relative h-80">
                        <canvas id="booking-status-chart" role="img" aria-label="{{ __('Pie chart showing booking status breakdown') }}"></canvas>
                    </div>
                </section>
                <section class="rounded-lg bg-slate-50 p-6 shadow-sm dark:bg-slate-800">
                    <h3 class="mb-4 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Most Rented Cars') }}</h3>
                    <div class="relative h-80">
                        <canvas id="bookings-per-car-chart" role="img" aria-label="{{ __('Bar chart showing rentals per car') }}"></canvas>
                    </div>
                </section>
            </div>

            <section class="mt-8 overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="border-b border-slate-300 dark:border-slate-600 px-6 py-4">
                    <h3 class="text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Car Performance Breakdown') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Car Name') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Trips') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Hours') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Revenue') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @forelse ($carPerformance as $performance)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-800 dark:text-slate-100">
                                        {{ $performance->car->make }} {{ $performance->car->model }}
                                        <span class="ml-1 text-slate-500 dark:text-slate-400">({{ $performance->car->plate_number }})</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($performance->total_trips) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($performance->total_hours_rented, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-slate-700 dark:text-slate-200">PHP {{ number_format($performance->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                        {{ __('No finished bookings found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const bookingsPerCarCanvas = document.querySelector('#bookings-per-car-chart');
        const bookingStatusCanvas = document.querySelector('#booking-status-chart');
        const chartTextColor = document.documentElement.classList.contains('dark') ? '#e2e8f0' : '#334155';
        const chartGridColor = document.documentElement.classList.contains('dark') ? '#475569' : '#e2e8f0';

        const bookingStatusChart = new Chart(bookingStatusCanvas, {
            type: 'pie',
            data: {
                labels: @json($bookingStatusLabels),
                datasets: [{
                    data: @json($bookingStatusValues),
                    backgroundColor: @json($bookingStatusColors),
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: chartTextColor }
                    }
                }
            }
        });

        const bookingsPerCarChart = new Chart(bookingsPerCarCanvas, {
            type: 'bar',
            data: {
                labels: @json($bookingChartLabels),
                datasets: [{
                    label: @json(__('Rentals')),
                    data: @json($bookingChartValues),
                    backgroundColor: 'rgba(5, 150, 105, 0.65)',
                    borderColor: 'rgb(5, 150, 105)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: chartTextColor,
                scales: {
                    x: {
                        ticks: { color: chartTextColor },
                        grid: { color: chartGridColor }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: chartTextColor },
                        grid: { color: chartGridColor }
                    }
                }
            }
        });

        document.addEventListener('theme-changed', (event) => {
            const textColor = event.detail.dark ? '#e2e8f0' : '#334155';
            const gridColor = event.detail.dark ? '#475569' : '#e2e8f0';

            bookingStatusChart.options.plugins.legend.labels.color = textColor;
            bookingStatusChart.update();
            bookingsPerCarChart.options.color = textColor;
            Object.values(bookingsPerCarChart.options.scales).forEach((scale) => {
                scale.ticks.color = textColor;
                scale.grid.color = gridColor;
            });
            bookingsPerCarChart.update();
        });
    </script>
</x-app-layout>
