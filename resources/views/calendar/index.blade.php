<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">{{ __('Calendar') }}</h2>
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('calendar.index', ['month' => $previousMonth->month, 'year' => $previousMonth->year, 'car_id' => $selectedCarId]) }}" aria-label="{{ __('Previous Month') }}" class="rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    &lt;
                </a>
                <span class="min-w-28 text-center font-semibold text-slate-800 dark:text-slate-100">{{ $monthLabel }}</span>
                <a href="{{ route('calendar.index', ['month' => $nextMonth->month, 'year' => $nextMonth->year, 'car_id' => $selectedCarId]) }}" aria-label="{{ __('Next Month') }}" class="rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    &gt;
                </a>
                <a href="{{ route('calendar.index', ['month' => $today->month, 'year' => $today->year, 'car_id' => $selectedCarId]) }}" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-600 dark:text-emerald-200 dark:hover:bg-emerald-950/60">
                    {{ __('Today') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('calendar.index') }}" class="mb-4 flex items-end gap-3">
                <input type="hidden" name="month" value="{{ $startOfMonth->month }}">
                <input type="hidden" name="year" value="{{ $startOfMonth->year }}">
                <div class="w-full max-w-sm">
                    <label for="car_id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">{{ __('Filter by car') }}</label>
                    <select id="car_id" name="car_id" onchange="this.form.submit()" class="block w-full rounded-md border-neutral-300 bg-white shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="">{{ __('All cars') }}</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}" @selected((string) $selectedCarId === (string) $car->id)>{{ $car->make }} {{ $car->model }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-neutral-200 shadow-sm dark:border-neutral-800 dark:bg-neutral-800">
                <div class="w-full">
                    <div class="grid grid-cols-7 gap-px bg-neutral-200 dark:bg-neutral-800">
                        @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                            <div class="bg-neutral-100 dark:bg-neutral-900 px-1 py-2 text-center text-[10px] font-semibold uppercase tracking-wide text-neutral-700 dark:text-neutral-300 sm:px-2 sm:py-3 sm:text-sm">
                                {{ __($weekday) }}
                            </div>
                        @endforeach

                        @for ($blankDay = 0; $blankDay < $startDayOfWeek; $blankDay++)
                            <div class="min-h-20 bg-white dark:bg-neutral-900 sm:min-h-[120px]" aria-hidden="true"></div>
                        @endfor

                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            <div class="min-h-20 bg-white dark:bg-neutral-900 p-1 sm:min-h-[120px] sm:p-2">
                                <div class="mb-1 text-right text-xs font-semibold tabular-nums text-neutral-700 dark:text-neutral-100 sm:mb-2 sm:text-sm">
                                    {{ $day }}
                                </div>

                                @php
                                    $calendarDate = $startOfMonth->copy()->day($day)->startOfDay();
                                @endphp
                                <div class="space-y-1">
                                    @foreach ($bookingsByDay[$day] as $booking)
                                        @php
                                            $bookingStatusColor = match ($booking->status) {
                                                'Upcoming' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-900',
                                                'Ongoing' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
                                                'Overdue' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900',
                                                'Needs Attention' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900',
                                                'Finished' => 'bg-transparent text-green-700 border-green-400 dark:text-green-300 dark:border-green-700',
                                                'Cancelled' => 'bg-transparent text-neutral-600 border-neutral-400 dark:text-neutral-300 dark:border-neutral-600',
                                                default => 'bg-neutral-50 text-neutral-700 border-neutral-200 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700',
                                            };
                                            $startTime = \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A');
                                            $endTime = \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A');
                                            $bookingStatusClass = in_array($booking->status, ['Finished', 'Cancelled'], true)
                                                ? 'line-through opacity-50'
                                                : '';
                                        @endphp

                                        <a
                                            href="{{ route('bookings.show', $booking->id) }}"
                                            title="Customer: {{ $booking->customer_name }} | Car: {{ $booking->car->make }} {{ $booking->car->model }} | Time: {{ $startTime }} - {{ $endTime }}"
                                            class="block truncate rounded border px-1 py-1 text-[10px] font-medium transition-all duration-200 hover:scale-[1.02] hover:opacity-80 sm:px-2 sm:text-xs {{ $bookingStatusColor }} {{ $bookingStatusClass }}"
                                        >
                                            {{ $booking->car->model }} - {{ $booking->customer_name }}
                                        </a>
                                    @endforeach

                                    @foreach ($unavailabilities as $unavailability)
                                        @php
                                            $windowStart = \Carbon\Carbon::parse($unavailability->start_date)->startOfDay();
                                            $windowEnd = \Carbon\Carbon::parse($unavailability->end_date)->endOfDay();
                                        @endphp

                                        @if ($calendarDate->gte($windowStart) && $calendarDate->lte($windowEnd))
                                            <div
                                                title="{{ $unavailability->reason }} — {{ $unavailability->car->make }} {{ $unavailability->car->model }} ({{ $windowStart->format('M j, Y') }} to {{ $windowEnd->format('M j, Y') }})"
                                                class="block truncate rounded border border-dashed border-yellow-300 border-l-4 border-l-yellow-500 bg-yellow-50 px-1 py-1 text-[10px] font-medium text-yellow-800 sm:px-2 sm:text-xs dark:border-yellow-900/70 dark:border-l-yellow-500 dark:bg-yellow-950/60 dark:text-yellow-300"
                                            >
                                                {{ $unavailability->reason }} — {{ $unavailability->car->make }} {{ $unavailability->car->model }}
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
