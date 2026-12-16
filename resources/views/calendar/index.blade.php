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
                <div class="grid grid-cols-7 gap-px bg-neutral-200 dark:bg-neutral-800">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                        <div class="bg-neutral-100 px-1 py-2 text-center text-[10px] font-semibold uppercase tracking-wide text-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 sm:px-2 sm:py-3 sm:text-sm">
                            {{ __($weekday) }}
                        </div>
                    @endforeach
                </div>

                @for ($weekIndex = 0; $weekIndex < $weekCount; $weekIndex++)
                    @php
                        $weekStart = $gridStart->copy()->addDays($weekIndex * 7);
                        $weekItems = $calendarItemsByWeek[$weekIndex];
                        $laneCount = $weekItems === [] ? 0 : max(array_column($weekItems, 'lane')) + 1;
                        $rowMinHeight = max(140, 40 + ($laneCount * 28));
                    @endphp
                    <div class="relative border-t border-neutral-200 bg-neutral-200 dark:border-neutral-800 dark:bg-neutral-800" style="min-height: {{ $rowMinHeight }}px;">
                        <div class="grid grid-cols-7 gap-px" style="min-height: {{ $rowMinHeight }}px;">
                            @for ($column = 0; $column < 7; $column++)
                                @php
                                    $calendarDate = $weekStart->copy()->addDays($column);
                                    $isCurrentMonth = $calendarDate->month === $startOfMonth->month
                                        && $calendarDate->year === $startOfMonth->year;
                                    $isToday = $calendarDate->isSameDay($today);
                                @endphp
                                <div class="min-w-0 min-h-[140px] bg-white p-1 dark:bg-neutral-900 sm:p-2 {{ $isToday ? 'ring-2 ring-inset ring-emerald-500' : '' }}">
                                    <div class="mb-1 text-right text-xs font-semibold tabular-nums sm:mb-2 sm:text-sm {{ $isCurrentMonth ? 'text-neutral-700 dark:text-neutral-100' : 'text-neutral-400 dark:text-neutral-600' }}">
                                        {{ $calendarDate->day }}
                                    </div>
                                </div>
                            @endfor
                        </div>

                        <div class="pointer-events-none absolute inset-x-0 top-8 grid grid-cols-7 gap-x-px gap-y-1" style="grid-auto-rows: 1.5rem;">
                            @foreach ($weekItems as $item)
                                @php
                                    $segmentStyle = sprintf(
                                        'grid-column: %d / span %d; grid-row: %d;',
                                        $item['start_col'] + 1,
                                        $item['span'],
                                        $item['lane'] + 1,
                                    );
                                @endphp
                                @if ($item['type'] === 'booking')
                                    <a
                                        href="{{ $item['link'] }}"
                                        title="{{ $item['title'] }}"
                                        style="{{ $segmentStyle }}"
                                        class="pointer-events-auto z-10 block min-w-0 truncate whitespace-nowrap rounded border px-1 py-1 text-[10px] font-medium leading-4 transition-opacity hover:opacity-80 sm:px-2 sm:text-xs {{ $item['color'] }}"
                                    >
                                        {{ $item['label'] }}
                                    </a>
                                @else
                                    <div
                                        title="{{ $item['title'] }}"
                                        style="{{ $segmentStyle }}"
                                        class="pointer-events-auto z-10 block min-w-0 truncate whitespace-nowrap rounded border px-1 py-1 text-[10px] font-medium leading-4 sm:px-2 sm:text-xs {{ $item['color'] }}"
                                    >
                                        {{ $item['label'] }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
</x-app-layout>
