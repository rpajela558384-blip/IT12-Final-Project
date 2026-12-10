<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">{{ __('Calendar') }}</h2>
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('calendar.index', ['month' => $previousMonth->month, 'year' => $previousMonth->year]) }}" aria-label="{{ __('Previous Month') }}" class="rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    &lt;
                </a>
                <span class="min-w-28 text-center font-semibold text-slate-800 dark:text-slate-100">{{ $monthLabel }}</span>
                <a href="{{ route('calendar.index', ['month' => $nextMonth->month, 'year' => $nextMonth->year]) }}" aria-label="{{ __('Next Month') }}" class="rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    &gt;
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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

                                <div class="space-y-1">
                                    @foreach ($bookingsByDay[$day] as $booking)
                                        @php
                                            $bookingColor = match ((int) $booking->car_id) {
                                                1 => 'bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-200',
                                                2 => 'bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-200',
                                                3 => 'bg-orange-100 dark:bg-orange-900/50 text-orange-800 dark:text-orange-200',
                                                default => 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200',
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
                                            class="block truncate rounded px-1 py-1 text-[10px] font-medium transition-all duration-200 hover:scale-[1.02] hover:opacity-80 sm:px-2 sm:text-xs {{ $bookingColor }} {{ $bookingStatusClass }}"
                                        >
                                            {{ $booking->car->model }} - {{ $booking->customer_name }}
                                        </a>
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
