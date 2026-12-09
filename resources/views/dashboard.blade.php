<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ __('Operational Command Center') }}</h3>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Monitor your fleet, bookings, and recent activity.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('bookings.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                        {{ __('New Booking') }}
                    </a>
                    @if (Auth::user()->role === 'Admin')
                        <a href="{{ route('cars.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Add Car') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @if (Auth::user()->role === 'Admin')
                    <a href="{{ route('cars.index') }}" class="block overflow-hidden rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:bg-slate-800 dark:focus:ring-offset-slate-800">
                @else
                    <div class="overflow-hidden rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800">
                @endif
                    <h3 class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Total Cars') }}</h3>
                    <p class="mt-2 text-3xl font-semibold text-slate-800 dark:text-slate-100">{{ $totalCars }}</p>
                @if (Auth::user()->role === 'Admin')
                    </a>
                @else
                    </div>
                @endif

                <a href="{{ route('bookings.index', ['status' => 'Ongoing']) }}" class="block overflow-hidden rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:bg-slate-800 dark:focus:ring-offset-slate-800">
                    <h3 class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Active Bookings') }}</h3>
                    <p class="mt-2 text-3xl font-semibold text-slate-800 dark:text-slate-100">{{ $activeBookings }}</p>
                </a>

                <a href="{{ route('bookings.index', ['status' => 'Upcoming']) }}" class="block overflow-hidden rounded-lg bg-slate-50 p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:bg-slate-800 dark:focus:ring-offset-slate-800">
                    <h3 class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Upcoming Bookings') }}</h3>
                    <p class="mt-2 text-3xl font-semibold text-slate-800 dark:text-slate-100">{{ $upcomingBookings }}</p>
                </a>
            </div>

            <section class="mt-8 rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm">
                <h3 class="text-lg font-medium text-slate-800 dark:text-slate-100">
                    {{ __('Needs Attention / Overdue Alerts') }}
                </h3>
                @if ($alerts->isEmpty())
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ __('No alerts at this time.') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 dark:divide-slate-700">
                            <thead class="bg-neutral-100 dark:bg-slate-700 text-left text-sm font-semibold text-neutral-800 dark:text-slate-100">
                                <tr>
                                    <th class="px-6 py-4">{{ __('Customer') }}</th>
                                    <th class="px-6 py-4">{{ __('Car') }}</th>
                                    <th class="px-6 py-4 tabular-nums">{{ __('Start') }}</th>
                                    <th class="px-6 py-4 tabular-nums">{{ __('End') }}</th>
                                    <th class="px-6 py-4">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 dark:divide-slate-700 bg-white text-sm text-neutral-800 dark:bg-slate-800 dark:text-slate-100">
                                @foreach ($alerts as $booking)
                                    @php
                                        $alertStatusClasses = match ($booking->status) {
                                            'Overdue' => 'text-red-700 bg-red-50 border-red-200',
                                            'Needs Attention' => 'text-yellow-600 bg-yellow-50 border-yellow-200',
                                            default => 'text-neutral-700 bg-neutral-50 border-neutral-200',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="block hover:underline">
                                                {{ $booking->customer_name }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="block hover:underline">
                                                {{ $booking->car->make }} {{ $booking->car->model }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 tabular-nums">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="block hover:underline">
                                                {{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 tabular-nums">
                                            <a href="{{ route('bookings.show', $booking->id) }}" class="block hover:underline">
                                                {{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <a href="{{ route('bookings.show', $booking->id) }}">
                                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $alertStatusClasses }}">
                                                    {{ __($booking->status) }}
                                                </span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        {{ $alerts->links() }}
                    </div>
                @endif
            </section>

            <section class="mt-8 rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-medium text-slate-800 dark:text-slate-100">{{ __('Fleet Status') }}</h3>
                    <span class="text-sm text-slate-500 dark:text-slate-400">{{ trans_choice(':count active car|:count active cars', $activeCars->count(), ['count' => $activeCars->count()]) }}</span>
                </div>
                @if ($activeCars->isEmpty())
                    <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ __('No active cars found.') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                            <thead class="bg-slate-100 dark:bg-slate-700 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Car') }}</th>
                                    <th class="px-4 py-3">{{ __('Plate Number') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                                @foreach ($activeCars as $car)
                                    @php
                                        $fleetStatus = $car->status === 'Unavailable'
                                            ? 'Unavailable'
                                            : ($rentedCarIds->contains($car->id) ? 'Booked' : 'Available');
                                        $fleetStatusClasses = match ($fleetStatus) {
                                            'Available' => 'bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-200',
                                            'Booked' => 'bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-200',
                                            'Unavailable' => 'bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-200',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-slate-800 dark:text-slate-100">{{ $car->make }} {{ $car->model }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $car->plate_number }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $fleetStatusClasses }}">{{ __($fleetStatus) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="mt-8 rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm">
                <h3 class="text-lg font-medium text-slate-800 dark:text-slate-100">{{ __('Recent Activity') }}</h3>
                @if ($recentActivity->isEmpty())
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ __('No recent activity.') }}</p>
                @else
                    <ol class="mt-4 divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach ($recentActivity as $activity)
                            <li class="flex flex-col gap-1 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between sm:gap-6">
                                <p class="text-sm text-slate-700 dark:text-slate-100">
                                    <span class="font-semibold">{{ $activity->user?->name ?? __('System') }}</span>
                                    <span class="text-slate-500 dark:text-slate-400">—</span>
                                    {{ $activity->details ?: $activity->action }}
                                </p>
                                <time class="shrink-0 text-xs text-slate-500 dark:text-slate-400" datetime="{{ $activity->created_at->toIso8601String() }}">
                                    {{ $activity->created_at->format('M j, Y g:i A') }}
                                </time>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

        </div>
    </div>
</x-app-layout>
