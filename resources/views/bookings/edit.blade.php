<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">{{ __('Edit Booking') }}</h2>
            <a href="{{ route('bookings.show', $booking) }}" class="inline-flex items-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                {{ __('Back to Booking') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm sm:p-8">
                @if ($cars->isEmpty())
                    <p class="mb-6 rounded-md bg-yellow-50 p-4 text-sm text-yellow-800">
                        {{ __('There are no available cars to assign right now.') }}
                    </p>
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

                <form
                    method="POST"
                    action="{{ route('bookings.update', $booking) }}"
                    class="space-y-6"
                    x-data="{
                        rentalType: @js(old('rental_type', $booking->rental_type)),
                        destinationType: @js(old('destination_type', $booking->destination_type)),
                        rateType: @js(old('rate_type', $booking->rate_type ?? 'Fixed')),
                        selectedCarId: @js((string) old('car_id', $booking->car_id)),
                        previousCarStatus: @js(old('previous_car_status', $booking->car->status))
                    }"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="car_id" :value="__('Car')" />
                        <select id="car_id" name="car_id" x-model="selectedCarId" required class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}">
                                    {{ $car->make }} {{ $car->model }} ({{ $car->plate_number }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('car_id')" class="mt-2" />
                    </div>

                    <div
                        x-show="selectedCarId !== @js((string) $booking->car_id)"
                        style="display: none;"
                        class="space-y-4 rounded-md border border-amber-200 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/40"
                    >
                        <h3 class="font-semibold text-amber-900 dark:text-amber-100">{{ __('Previous Car Status') }}</h3>
                        <p class="text-sm text-amber-800 dark:text-amber-200">
                            {{ __('Choose the status for :car after this booking is moved.', ['car' => $booking->car->make.' '.$booking->car->model]) }}
                        </p>
                        <div>
                            <x-input-label for="previous_car_status" :value="__('Status After Reassignment')" />
                            <select
                                id="previous_car_status"
                                name="previous_car_status"
                                x-model="previousCarStatus"
                                x-bind:required="selectedCarId !== @js((string) $booking->car_id)"
                                x-bind:disabled="selectedCarId === @js((string) $booking->car_id)"
                                class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">{{ __('Select status') }}</option>
                                <option value="Available">{{ __('Available') }}</option>
                                <option value="Unavailable">{{ __('Unavailable') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('previous_car_status')" class="mt-2" />
                        </div>

                        <div x-show="previousCarStatus === 'Unavailable'" style="display: none;">
                            <x-input-label for="previous_car_unavailable_reason" :value="__('Unavailable Reason')" />
                            <select
                                id="previous_car_unavailable_reason"
                                name="previous_car_unavailable_reason"
                                x-bind:required="previousCarStatus === 'Unavailable' && selectedCarId !== @js((string) $booking->car_id)"
                                x-bind:disabled="previousCarStatus !== 'Unavailable' || selectedCarId === @js((string) $booking->car_id)"
                                class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">{{ __('Select reason') }}</option>
                                <option value="Maintenance" @selected(old('previous_car_unavailable_reason', $booking->car->unavailable_reason) === 'Maintenance')>{{ __('Maintenance') }}</option>
                                <option value="Personal Use" @selected(old('previous_car_unavailable_reason', $booking->car->unavailable_reason) === 'Personal Use')>{{ __('Personal Use') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('previous_car_unavailable_reason')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="customer_name" :value="__('Customer Name')" />
                            <x-text-input id="customer_name" name="customer_name" type="text" class="mt-1 block w-full" :value="old('customer_name', $booking->customer_name)" required />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="customer_contact" :value="__('Contact')" />
                            <x-text-input id="customer_contact" name="customer_contact" type="text" class="mt-1 block w-full" :value="old('customer_contact', $booking->customer_contact)" required />
                            <x-input-error :messages="$errors->get('customer_contact')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="destination" :value="__('Destination')" />
                        <x-text-input id="destination" name="destination" type="text" class="mt-1 block w-full" :value="old('destination', $booking->destination)" />
                        <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="destination_type" :value="__('Destination Type')" />
                        <select id="destination_type" name="destination_type" x-model="destinationType" required class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['Within Davao', 'Outside Davao', 'Custom'] as $type)
                                <option value="{{ $type }}">{{ __($type) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('destination_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Custom'" style="display: none;">
                        <x-input-label for="rate_type" :value="__('Rate Type')" />
                        <select id="rate_type" name="rate_type" x-model="rateType" x-bind:required="destinationType === 'Custom'" x-bind:disabled="destinationType !== 'Custom'" class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select rate type') }}</option>
                            <option value="Fixed">{{ __('Fixed') }}</option>
                            <option value="Bracketed">{{ __('Bracketed') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('rate_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Custom' && (rateType === 'Fixed' || rateType === 'Bracketed')" style="display: none;">
                        <label for="custom_rate" class="block text-sm font-medium text-slate-700 dark:text-slate-200">
                            <span x-show="rateType === 'Fixed'">{{ __('Fixed Custom Rate (PHP)') }}</span>
                            <span x-show="rateType === 'Bracketed'">{{ __('Custom Rate per 12-Hour Bracket (PHP)') }}</span>
                        </label>
                        <x-text-input id="custom_rate" name="custom_rate" type="number" min="0" max="999999.99" step="0.01" class="mt-1 block w-full" :value="old('custom_rate', $booking->custom_rate)" x-bind:required="destinationType === 'Custom' && (rateType === 'Fixed' || rateType === 'Bracketed')" x-bind:disabled="destinationType !== 'Custom' || (rateType !== 'Fixed' && rateType !== 'Bracketed')" />
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Rates apply per 12-hour block (e.g., 14 hours = 2 blocks).') }}</p>
                        <x-input-error :messages="$errors->get('custom_rate')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_datetime" :value="__('Start Date and Time')" />
                            <x-text-input id="start_datetime" name="start_datetime" type="datetime-local" class="mt-1 block w-full" :value="old('start_datetime', \Carbon\Carbon::parse($booking->start_datetime)->format('Y-m-d\TH:i'))" required />
                            <x-input-error :messages="$errors->get('start_datetime')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="end_datetime" :value="__('End Date and Time')" />
                            <x-text-input id="end_datetime" name="end_datetime" type="datetime-local" class="mt-1 block w-full" :value="old('end_datetime', \Carbon\Carbon::parse($booking->end_datetime)->format('Y-m-d\TH:i'))" required />
                            <x-input-error :messages="$errors->get('end_datetime')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="rental_type" :value="__('Booking Type')" />
                        <select id="rental_type" name="rental_type" x-model="rentalType" required class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="Self-Drive">{{ __('Self-Drive') }}</option>
                            <option value="With Driver">{{ __('With Driver') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('rental_type')" class="mt-2" />
                    </div>

                    <div x-show="rentalType === 'With Driver'" style="display: none;">
                        <x-input-label for="driver_name" :value="__('Driver Name')" />
                        <x-text-input id="driver_name" name="driver_name" type="text" class="mt-1 block w-full" :value="old('driver_name', $booking->driver_name)" x-bind:required="rentalType === 'With Driver'" />
                        <x-input-error :messages="$errors->get('driver_name')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('bookings.show', $booking) }}" class="rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit" class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Save Booking') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
