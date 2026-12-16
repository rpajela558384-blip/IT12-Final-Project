<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Reports') }}</h2>
            <button type="button" onclick="exportReportPdf()" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-950">
                {{ __('Export to PDF') }}
            </button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <form id="report-pdf-form" method="POST" action="{{ route('reports.pdf') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="pie_chart_image" id="pie_chart_image">
                    <input type="hidden" name="bar_chart_image" id="bar_chart_image">
                    <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                    <input type="hidden" name="end_date" value="{{ $endDate->toDateString() }}">
                </form>
            <form method="GET" action="{{ route('reports.index') }}" class="mb-8 flex flex-col gap-4 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:flex-row sm:flex-wrap sm:items-end">
                <div>
                    <label for="start-date" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Start Date') }}</label>
                    <input id="start-date" name="start_date" type="date" value="{{ $startDate->toDateString() }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                </div>
                <div>
                    <label for="end-date" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('End Date') }}</label>
                    <input id="end-date" name="end_date" type="date" value="{{ $endDate->toDateString() }}" min="{{ $startDate->toDateString() }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                    {{ __('Generate') }}
                </button>
            </form>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Total Finished Bookings') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">{{ number_format($totalBookings) }}</p>
                </section>

                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Total Revenue') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($totalRevenue, 2) }}</p>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Late fees included.') }}</p>
                </section>

                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Total Collected') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($totalCollected, 2) }}</p>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Payments received in this date range.') }}</p>
                </section>

                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Outstanding Balance') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($outstandingBalance, 2) }}</p>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Remaining balance on finished bookings.') }}</p>
                </section>

                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Average Trip Value') }}</h3>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">
                        {{ $averageTripValue === null ? __('N/A') : 'PHP '.number_format($averageTripValue, 2) }}
                    </p>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Per completed booking.') }}</p>
                </section>

                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('Most Rented Car') }}</h3>
                    @if ($mostBookedCar)
                        <p class="mt-3 text-2xl font-bold text-neutral-800 dark:text-neutral-100">{{ $mostBookedCar->make }} {{ $mostBookedCar->model }}</p>
                        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('Plate: :plate', ['plate' => $mostBookedCar->plate_number]) }}</p>
                    @else
                        <p class="mt-3 text-2xl font-bold text-neutral-500 dark:text-neutral-400">{{ __('N/A') }}</p>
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
                    'Finished' => '#22c55e',
                    'Ongoing' => '#059669',
                    'Upcoming' => '#3b82f6',
                    'Cancelled' => '#a3a3a3',
                    'Overdue' => '#dc2626',
                    'Needs Attention' => '#d97706',
                    default => '#64748b',
                })->values();
            @endphp

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="mb-4 text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Booking Status Breakdown') }}</h3>
                    <div class="relative h-80">
                        <canvas id="booking-status-chart" role="img" aria-label="{{ __('Pie chart showing booking status breakdown') }}"></canvas>
                    </div>
                </section>
                <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="mb-4 text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Most Rented Cars') }}</h3>
                    <div class="relative h-80">
                        <canvas id="bookings-per-car-chart" role="img" aria-label="{{ __('Bar chart showing rentals per car') }}"></canvas>
                    </div>
                </section>
            </div>

            <section class="mt-8 overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="border-b border-neutral-200 bg-neutral-50 px-6 py-4 dark:border-neutral-800 dark:bg-neutral-800/50">
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Car Performance Breakdown') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Car Name') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Total Trips') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Total Hours') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Total Revenue') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Collected') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Outstanding') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 bg-white dark:divide-neutral-800 dark:bg-neutral-900">
                            @forelse ($carPerformance as $performance)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-neutral-800 dark:text-neutral-100">
                                        {{ $performance->car->make }} {{ $performance->car->model }}
                                        <span class="ml-1 text-neutral-500 dark:text-neutral-400">({{ $performance->car->plate_number }})</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ number_format($performance->total_trips) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ number_format($performance->total_hours_rented, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-neutral-700 dark:text-neutral-200">PHP {{ number_format($performance->total_revenue, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-neutral-700 dark:text-neutral-200">PHP {{ number_format($performance->total_collected, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums text-neutral-700 dark:text-neutral-200">PHP {{ number_format($performance->total_outstanding, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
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
        const chartTextColor = document.documentElement.classList.contains('dark') ? '#e5e5e5' : '#404040';
        const chartGridColor = document.documentElement.classList.contains('dark') ? '#404040' : '#e5e5e5';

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
                animation: false,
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
                animation: false,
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

        function exportReportPdf() {
            document.getElementById('pie_chart_image').value = bookingStatusChart.toBase64Image();
            document.getElementById('bar_chart_image').value = bookingsPerCarChart.toBase64Image();
            document.getElementById('report-pdf-form').submit();
        }
    </script>
</x-app-layout>
