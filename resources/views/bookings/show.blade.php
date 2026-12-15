<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Booking Details') }}</h2>
            <div class="flex flex-wrap justify-end gap-2">
                <a href="{{ route('bookings.pdf', $booking->id) }}" class="inline-flex items-center rounded bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Export to PDF') }}
                </a>
                @if (! in_array($booking->status, ['Finished', 'Cancelled'], true))
                    <a href="{{ route('bookings.edit', $booking->id) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                        {{ __('Edit Booking') }}
                    </a>
                @endif
                @if (in_array($booking->status, ['Upcoming', 'Ongoing', 'Overdue', 'Needs Attention'], true))
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('{{ __('Are you sure you want to cancel this booking?') }}')">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Cancel Booking') }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('bookings.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800 dark:focus-visible:ring-offset-neutral-900">
                    {{ __('Back to Bookings') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/30 p-4 text-sm text-green-700 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/30 p-4 text-sm text-red-700 dark:text-red-200">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Customer Name') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->customer_name }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Contact') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->customer_contact }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Car') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                            {{ $booking->car->make }} {{ $booking->car->model }} ({{ $booking->car->plate_number }})
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Destination') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                            {{ $booking->destination ?: __('Not specified') }} ({{ $booking->destination_type }})
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Start') }}</dt>
                        <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('End') }}</dt>
                        <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</dd>
                    </div>

                    @if ($booking->actual_return_datetime)
                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Actual Return Time') }}</dt>
                            <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ \Carbon\Carbon::parse($booking->actual_return_datetime)->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Booking Type') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->rental_type }}</dd>
                    </div>

                    @if ($booking->driver_name)
                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Driver Name') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->driver_name }}</dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Status') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->status }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Base Rate') }}</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format((float) $booking->base_rate, 2) }}</dd>
                    </div>

                    @if ($booking->custom_rate !== null)
                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Custom Rate') }}</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format((float) $booking->custom_rate, 2) }}</dd>
                        </div>
                    @endif

                    <div class="border-t border-neutral-200 pt-5 sm:col-span-2 dark:border-neutral-700">
                        <dt class="text-base font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Total Charge') }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">
                            PHP {{ number_format((float) ($booking->custom_rate ?? $booking->base_rate) + (! $booking->is_waived ? (float) ($booking->extra_charge_computed ?? 0) : 0), 2) }}
                        </dd>
                    </div>
                </dl>
            </section>

            @if (in_array($booking->status, ['Overdue', 'Finished'], true) && $booking->extra_charge_computed !== null)
                <section class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 shadow-sm dark:border-red-900/70 dark:bg-red-950/60">
                    <h3 class="text-lg font-semibold text-red-900 dark:text-red-100">{{ __('Late Fee') }}</h3>
                    <p class="mt-2 text-sm text-red-800 dark:text-red-200">
                        {{ __('Calculated from the 12-hour or 24-hour rate bracket, rounded up per late hour.') }}
                    </p>
                    <p class="mt-2 text-2xl font-bold text-red-900 dark:text-red-100">
                        PHP {{ number_format((float) $booking->extra_charge_computed, 2) }}
                    </p>

                    @if ($booking->is_waived)
                        <p class="mt-3 font-semibold text-green-700 dark:text-green-200">{{ __('This fee has been waived.') }}</p>
                    @endif
                </section>
            @endif

            @if (
                in_array($booking->status, ['Upcoming', 'Ongoing', 'Overdue'], true)
                || (in_array($booking->status, ['Overdue', 'Finished'], true) && ! $booking->is_waived && (float) ($booking->extra_charge_computed ?? 0) > 0)
            )
                <section class="mt-6 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Actions') }}</h3>
                    <div class="mt-5 space-y-5">
                        @if ($booking->status === 'Upcoming')
                            <form method="POST" action="{{ route('bookings.start', $booking) }}" onsubmit="return confirm('{{ __('Are you sure you want to start this booking?') }}')">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                    {{ __('Start Booking') }}
                                </button>
                            </form>
                        @endif

                        @if (in_array($booking->status, ['Ongoing', 'Overdue'], true))
                            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-5 dark:border-neutral-700 dark:bg-neutral-800/50">
                                <h4 class="text-base font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Extend Booking') }}</h4>
                                <form method="POST" action="{{ route('bookings.extend', $booking) }}" class="mt-4 space-y-4" onsubmit="return confirm('{{ __('Are you sure you want to extend this booking?') }}')">
                                    @csrf
                                    <div>
                                        <label for="new_end_datetime" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                            {{ __('New End Date and Time') }}
                                        </label>
                                        <input
                                            id="new_end_datetime"
                                            name="new_end_datetime"
                                            type="datetime-local"
                                            min="{{ \Carbon\Carbon::parse($booking->end_datetime)->format('Y-m-d\TH:i') }}"
                                            value="{{ old('new_end_datetime') }}"
                                            required
                                            class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                                        >
                                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Longer bookings repeat the 12–24-hour rate for each full day, then charge the matching rate for any remaining time.') }}</p>
                                    </div>
                                    <button type="submit" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                        {{ __('Save Extension') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if (in_array($booking->status, ['Ongoing', 'Overdue'], true))
                            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-5 dark:border-neutral-700 dark:bg-neutral-800/50">
                                <h4 class="text-base font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Finish / Return Car') }}</h4>
                                <p class="mt-3 text-sm text-neutral-600 dark:text-neutral-400">
                                    {{ __('Select the actual time the customer returned the car.') }}
                                </p>
                                <form method="POST" action="{{ route('bookings.finish', $booking) }}" class="mt-4 space-y-4" x-data="{ carStatus: @js(old('car_status', '')) }" onsubmit="return confirm('{{ __('Are you sure you want to finish and return this car?') }}')">
                                    @csrf
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <label for="actual_return_datetime" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Actual Return Time') }}
                                            </label>
                                            <input id="actual_return_datetime" name="actual_return_datetime" type="datetime-local" value="{{ old('actual_return_datetime', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                        </div>

                                        <div>
                                            <label for="car_status" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Car Status After Return') }}
                                            </label>
                                            <select id="car_status" name="car_status" x-model="carStatus" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select status') }}</option>
                                                <option value="Available">{{ __('Available') }}</option>
                                                <option value="Unavailable">{{ __('Unavailable') }}</option>
                                            </select>
                                        </div>

                                        <div x-show="carStatus === 'Unavailable'" style="display: none;">
                                            <label for="unavailable_reason" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Unavailable Reason') }}
                                            </label>
                                            <select id="unavailable_reason" name="unavailable_reason" x-bind:disabled="carStatus !== 'Unavailable'" x-bind:required="carStatus === 'Unavailable'" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select reason if unavailable') }}</option>
                                                <option value="Maintenance" @selected(old('unavailable_reason') === 'Maintenance')>{{ __('Maintenance') }}</option>
                                                <option value="Personal Use" @selected(old('unavailable_reason') === 'Personal Use')>{{ __('Personal Use') }}</option>
                                            </select>
                                            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Required when the car is unavailable.') }}</p>
                                        </div>
                                    </div>

                                    <button type="submit" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                        {{ __('Confirm Car Return') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if (in_array($booking->status, ['Overdue', 'Finished'], true) && ! $booking->is_waived && (float) ($booking->extra_charge_computed ?? 0) > 0)
                            <form method="POST" action="{{ route('bookings.waive', $booking) }}" onsubmit="return confirm('{{ __('Are you sure you want to waive this fee?') }}')">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                    {{ __('Waive Fee') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
