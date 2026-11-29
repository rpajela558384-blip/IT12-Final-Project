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
            <div class="grid gap-6 md:grid-cols-3">
                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Most Rented Car') }}</h3>
                    @if ($mostRentedCar)
                        <p class="mt-3 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $mostRentedCar->make }} {{ $mostRentedCar->model }}</p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Plate: :plate', ['plate' => $mostRentedCar->plate_number]) }}</p>
                    @else
                        <p class="mt-3 text-2xl font-bold text-slate-400 dark:text-slate-500">{{ __('N/A') }}</p>
                    @endif
                </section>

                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Average Duration') }}</h3>
                    <p class="mt-3 text-2xl font-bold text-slate-800 dark:text-slate-100">
                        {{ $averageDuration === null ? __('N/A') : number_format($averageDuration, 2).' '.__('hours') }}
                    </p>
                </section>

                <section class="rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                    <h3 class="text-sm font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Total Rentals') }}</h3>
                    <p class="mt-3 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ number_format($totalRentals) }}</p>
                </section>
            </div>

            @php
                $rentalChartLabels = $rentalsByCar->map(
                    fn ($rental) => $rental->car->make.' '.$rental->car->model.' ('.$rental->car->plate_number.')',
                )->values();
                $rentalChartValues = $rentalsByCar->pluck('total_rentals')->values();
            @endphp

            <section class="mt-8 rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Rentals per Car') }}</h3>
                <div class="relative h-80">
                    <canvas id="rentals-per-car-chart" role="img" aria-label="{{ __('Bar chart showing rentals per car') }}"></canvas>
                </div>
            </section>

            <section class="mt-8 overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="border-b border-slate-300 dark:border-slate-600 px-6 py-4">
                    <h3 class="text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Rentals by Car') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Car Make/Model') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Rentals') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Hours Rented') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @forelse ($rentalsByCar as $rental)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-800 dark:text-slate-100">
                                        {{ $rental->car->make }} {{ $rental->car->model }}
                                        <span class="ml-1 text-slate-500 dark:text-slate-400">({{ $rental->car->plate_number }})</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-700 dark:text-slate-200">{{ number_format($rental->total_rentals) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-700 dark:text-slate-200">{{ number_format($rental->total_hours_rented, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                        {{ __('No finished rentals found.') }}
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
        const rentalsPerCarCanvas = document.querySelector('#rentals-per-car-chart');
        const chartTextColor = document.documentElement.classList.contains('dark') ? '#e2e8f0' : '#334155';
        const chartGridColor = document.documentElement.classList.contains('dark') ? '#475569' : '#e2e8f0';

        const rentalsPerCarChart = new Chart(rentalsPerCarCanvas, {
            type: 'bar',
            data: {
                labels: @js($rentalChartLabels),
                datasets: [{
                    label: @js(__('Rentals')),
                    data: @js($rentalChartValues),
                    backgroundColor: 'rgba(79, 70, 229, 0.65)',
                    borderColor: 'rgb(79, 70, 229)',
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

            rentalsPerCarChart.options.color = textColor;
            Object.values(rentalsPerCarChart.options.scales).forEach((scale) => {
                scale.ticks.color = textColor;
                scale.grid.color = gridColor;
            });
            rentalsPerCarChart.update();
        });
    </script>
</x-app-layout>
