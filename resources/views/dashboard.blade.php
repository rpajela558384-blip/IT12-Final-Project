<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-2xl font-semibold tracking-tight text-neutral-800 dark:text-neutral-100">{{ __('Operational Command Center') }}</h3>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('Monitor your fleet, bookings, and recent activity.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('bookings.create') }}" class="inline-flex items-center rounded-md bg-emerald-600 px-5 py-3 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                        {{ __('New Booking') }}
                    </a>
                    @if (Auth::user()->role === 'Admin')
                        <a href="{{ route('cars.create') }}" class="inline-flex items-center rounded-md bg-emerald-600 px-5 py-3 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            {{ __('Add Car') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @if (Auth::user()->role === 'Admin')
                    <a href="{{ route('cars.index') }}" class="block overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition hover:border-emerald-900/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-800 dark:bg-neutral-900">
                @else
                    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                @endif
                    <h3 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Total Cars') }}</h3>
                    <p class="mt-2 text-3xl font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">{{ $totalCars }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('Registered vehicles in the rental fleet.') }}</p>
                @if (Auth::user()->role === 'Admin')
                    </a>
                @else
                    </div>
                @endif

                <a href="{{ route('bookings.index', ['status' => 'Ongoing']) }}" class="block overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition hover:border-emerald-900/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Active Bookings') }}</h3>
                    <p class="mt-2 text-3xl font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">{{ $activeBookings }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('Currently in progress.') }}</p>
                </a>

                <a href="{{ route('bookings.index', ['status' => 'Upcoming']) }}" class="block overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition hover:border-emerald-900/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Upcoming Bookings') }}</h3>
                    <p class="mt-2 text-3xl font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">{{ $upcomingBookings }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('Scheduled and awaiting pickup.') }}</p>
                </a>
            </div>

            <section class="mt-8 rounded-2xl border border-yellow-200 bg-yellow-50/80 p-5 shadow-sm dark:border-yellow-900/70 dark:bg-yellow-950/60">
                <h3 class="text-lg font-semibold text-yellow-900 dark:text-yellow-100">{{ __('Expiring Soon') }}</h3>
                @if ($expiringCars->isEmpty())
                    <p class="mt-2 text-sm text-yellow-800 dark:text-yellow-200">{{ __('No insurance or registration expiries in the next 30 days.') }}</p>
                @else
                    <ul class="mt-3 divide-y divide-yellow-200 dark:divide-yellow-900/70">
                        @foreach ($expiringCars as $car)
                            @foreach ([
                                ['type' => __('Insurance'), 'date' => $car->insurance_expiry],
                                ['type' => __('Registration'), 'date' => $car->registration_expiry],
                            ] as $expiry)
                                @if ($expiry['date'] && $expiry['date']->gte($today) && $expiry['date']->lte($expiryWindowEnd))
                                    <li class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                        <span class="font-medium text-neutral-800 dark:text-neutral-100">{{ $car->make }} {{ $car->model }} ({{ $car->plate_number }})</span>
                                        <span class="flex items-center gap-3 text-sm text-yellow-800 dark:text-yellow-200">
                                            <span>{{ $expiry['type'] }}</span>
                                            <time class="tabular-nums" datetime="{{ $expiry['date']->toDateString() }}">{{ $expiry['date']->format('M j, Y') }}</time>
                                        </span>
                                    </li>
                                @endif
                            @endforeach
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="mt-8 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">
                    {{ __('Needs Attention / Overdue Alerts') }}
                </h3>
                @if ($alerts->isEmpty())
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">{{ __('No alerts at this time.') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                            <thead class="bg-neutral-50 text-left text-sm font-semibold text-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <tr>
                                    <th class="px-6 py-4">{{ __('Customer') }}</th>
                                    <th class="px-6 py-4">{{ __('Car') }}</th>
                                    <th class="px-6 py-4 tabular-nums">{{ __('Start') }}</th>
                                    <th class="px-6 py-4 tabular-nums">{{ __('End') }}</th>
                                    <th class="px-6 py-4">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 text-sm text-neutral-800 dark:divide-neutral-800 dark:text-neutral-100">
                                @foreach ($alerts as $booking)
                                    @php
                                        $alertStatusClasses = match ($booking->status) {
                                            'Overdue' => 'text-red-700 bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-950/60 dark:border-red-900/70',
                                            'Needs Attention' => 'text-yellow-600 bg-yellow-50 border-yellow-200 dark:text-yellow-300 dark:bg-yellow-950/60 dark:border-yellow-900/70',
                                            default => 'text-neutral-700 bg-neutral-100 border-neutral-200 dark:text-neutral-300 dark:bg-neutral-800 dark:border-neutral-700',
                                        };
                                    @endphp
                                    <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50">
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

            <section class="mt-8 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Fleet Status') }}</h3>
                    <span class="text-sm tabular-nums text-neutral-500 dark:text-neutral-400">{{ trans_choice(':count active car|:count active cars', $activeCars->count(), ['count' => $activeCars->count()]) }}</span>
                </div>
                @if ($activeCars->isEmpty())
                    <p class="mt-4 text-sm text-neutral-600 dark:text-neutral-400">{{ __('No active cars found.') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                            <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                                <tr>
                                    <th class="px-6 py-4">{{ __('Car') }}</th>
                                    <th class="px-6 py-4">{{ __('Plate Number') }}</th>
                                    <th class="px-6 py-4">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                @foreach ($activeCars as $car)
                                    @php
                                        $fleetStatus = $car->status === 'Unavailable'
                                            ? 'Unavailable'
                                            : ($rentedCarIds->contains($car->id) ? 'Booked' : 'Available');
                                        $fleetStatusClasses = match ($fleetStatus) {
                                            'Available' => 'text-green-700 bg-green-50 border border-green-200 dark:text-green-300 dark:bg-green-950/60 dark:border-green-900/70',
                                            'Booked' => 'text-yellow-700 bg-yellow-50 border border-yellow-200 dark:text-yellow-300 dark:bg-yellow-950/60 dark:border-yellow-900/70',
                                            'Unavailable' => 'text-red-700 bg-red-50 border border-red-200 dark:text-red-300 dark:bg-red-950/60 dark:border-red-900/70',
                                        };
                                    @endphp
                                    <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50">
                                        <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $car->make }} {{ $car->model }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ $car->plate_number }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $fleetStatusClasses }}">{{ __($fleetStatus) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="mt-8 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Recent Activity') }}</h3>
                @if ($recentActivity->isEmpty())
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">{{ __('No recent activity.') }}</p>
                @else
                    <ol class="mt-4 divide-y divide-neutral-200 dark:divide-neutral-800">
                        @foreach ($recentActivity as $activity)
                            <li class="flex flex-col gap-1 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between sm:gap-6">
                                <p class="text-sm text-neutral-700 dark:text-neutral-100">
                                    <span class="font-semibold">{{ $activity->user?->name ?? __('System') }}</span>
                                    <span class="text-neutral-500 dark:text-neutral-400">—</span>
                                    {{ $activity->details ?: $activity->action }}
                                </p>
                                <time class="shrink-0 text-xs tabular-nums text-neutral-500 dark:text-neutral-400" datetime="{{ $activity->created_at->toIso8601String() }}">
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
