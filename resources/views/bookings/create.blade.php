<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Create Booking') }}</h2>
                <a href="{{ route('bookings.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Back to Bookings') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                @if ($cars->isEmpty())
                    <p class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-700 dark:border-yellow-900/70 dark:bg-yellow-950/60 dark:text-yellow-300">
                        {{ __('There are no available cars to book right now.') }}
                    </p>
                @endif

                <form method="POST" action="{{ route('bookings.store') }}" class="space-y-6 [&_label]:text-neutral-700 dark:[&_label]:text-neutral-300 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100" x-data="{ rentalType: @js(old('rental_type', 'Self-Drive')), destinationType: @js(old('destination_type', '')), rateType: @js(old('rate_type', 'Fixed')) }">
                    @csrf

                    <div>
                        <x-input-label for="car_id" :value="__('Car')" />
                        <select id="car_id" name="car_id" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" required>
                            <option value="">{{ __('Select a car') }}</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}" @selected(old('car_id') == $car->id)>
                                    {{ $car->make }} {{ $car->model }} — {{ $car->plate_number }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('car_id')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="customer_name" :value="__('Customer Name')" />
                            <x-text-input id="customer_name" name="customer_name" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('customer_name')" required />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="customer_contact" :value="__('Contact')" />
                            <x-text-input id="customer_contact" name="customer_contact" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('customer_contact')" required />
                            <x-input-error :messages="$errors->get('customer_contact')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="destination" :value="__('Destination')" />
                        <x-text-input id="destination" name="destination" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('destination')" />
                        <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="destination_type" :value="__('Destination Type')" />
                        <select id="destination_type" name="destination_type" x-model="destinationType" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" required>
                            <option value="">{{ __('Select destination type') }}</option>
                            @foreach (['Within Davao', 'Outside Davao', 'Custom'] as $destinationType)
                                <option value="{{ $destinationType }}" @selected(old('destination_type') === $destinationType)>
                                    {{ __($destinationType) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('destination_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Custom'" style="display: none;">
                        <x-input-label for="rate_type" :value="__('Rate Type')" />
                        <select id="rate_type" name="rate_type" x-model="rateType" x-bind:required="destinationType === 'Custom'" x-bind:disabled="destinationType !== 'Custom'" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="">{{ __('Select rate type') }}</option>
                            <option value="Fixed">{{ __('Fixed') }}</option>
                            <option value="Bracketed">{{ __('Bracketed') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('rate_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Custom' && (rateType === 'Fixed' || rateType === 'Bracketed')" style="display: none;">
                        <label for="custom_rate" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                            <span x-show="rateType === 'Fixed'">{{ __('Fixed Custom Rate (PHP)') }}</span>
                            <span x-show="rateType === 'Bracketed'">{{ __('Custom Rate per 12-Hour Bracket (PHP)') }}</span>
                        </label>
                        <x-text-input id="custom_rate" name="custom_rate" type="number" min="0" max="999999.99" step="0.01" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('custom_rate')" x-bind:required="destinationType === 'Custom' && (rateType === 'Fixed' || rateType === 'Bracketed')" x-bind:disabled="destinationType !== 'Custom' || (rateType !== 'Fixed' && rateType !== 'Bracketed')" />
                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('Rates apply per 12-hour block (e.g., 14 hours = 2 blocks).') }}</p>
                        <x-input-error :messages="$errors->get('custom_rate')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_datetime" :value="__('Start Date and Time')" />
                            <x-text-input id="start_datetime" name="start_datetime" type="datetime-local" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('start_datetime')" required />
                            <x-input-error :messages="$errors->get('start_datetime')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="end_datetime" :value="__('End Date and Time')" />
                            <x-text-input id="end_datetime" name="end_datetime" type="datetime-local" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('end_datetime')" required />
                            <x-input-error :messages="$errors->get('end_datetime')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="rental_type" :value="__('Booking Type')" />
                        <select id="rental_type" name="rental_type" x-model="rentalType" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" required>
                            <option value="Self-Drive" @selected(old('rental_type', 'Self-Drive') === 'Self-Drive')>{{ __('Self-Drive') }}</option>
                            <option value="With Driver" @selected(old('rental_type') === 'With Driver')>{{ __('With Driver') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('rental_type')" class="mt-2" />
                    </div>

                    <div x-show="rentalType === 'With Driver'" style="display: none;">
                        <x-input-label for="driver_name" :value="__('Driver Name')" />
                        <x-text-input id="driver_name" name="driver_name" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('driver_name')" x-bind:required="rentalType === 'With Driver'" />
                        <x-input-error :messages="$errors->get('driver_name')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end">
                        <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50" @disabled($cars->isEmpty())>
                            {{ __('Submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
