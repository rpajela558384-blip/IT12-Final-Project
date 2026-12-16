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

                <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" data-booking-quote data-quote-url="{{ route('bookings.quote') }}" data-customer-lookup-url="{{ route('customers.lookup') }}" class="space-y-6 [&_label]:text-neutral-700 dark:[&_label]:text-neutral-300 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100"
                    x-data="{ rentalType: @js(old('rental_type', 'Self-Drive')), destinationType: @js(old('destination_type', '')), rateType: @js(old('rate_type', old('destination_type') === 'Other' ? 'Fixed' : 'Standard')), selectedCarId: @js((string) old('car_id', '')), carDetails: @js($cars->mapWithKeys(fn ($car) => [(string) $car->id => ['seats' => $car->seats, 'transmission' => $car->transmission, 'fuel_type' => $car->fuel_type, 'year' => $car->year, 'color' => $car->color, 'plate_number' => $car->plate_number]])->all()) }"
                    x-effect="if (destinationType === 'Other') { if (rateType === 'Standard') rateType = 'Fixed' } else { rateType = 'Standard' }">
                    @csrf

                    <div>
                        <x-input-label for="car_id" :value="__('Car')" />
                        <select id="car_id" name="car_id" x-model="selectedCarId" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" required>
                            <option value="">{{ __('Select a car') }}</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}" @selected(old('car_id') == $car->id)>
                                    {{ $car->make }} {{ $car->model }} — {{ $car->plate_number }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('car_id')" class="mt-2" />
                    </div>

                    <div x-show="selectedCarId" style="display: none;" class="rounded-lg border border-neutral-200 bg-neutral-50 p-4 text-sm text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800/60 dark:text-neutral-300">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3">
                            <p><span class="font-medium">{{ __('Seats') }}:</span> <span x-text="carDetails[selectedCarId]?.seats ?? '-'"></span></p>
                            <p><span class="font-medium">{{ __('Transmission') }}:</span> <span x-text="carDetails[selectedCarId]?.transmission ?? '-'"></span></p>
                            <p><span class="font-medium">{{ __('Fuel Type') }}:</span> <span x-text="carDetails[selectedCarId]?.fuel_type ?? '-'"></span></p>
                            <p><span class="font-medium">{{ __('Year') }}:</span> <span x-text="carDetails[selectedCarId]?.year ?? '-'"></span></p>
                            <p><span class="font-medium">{{ __('Color') }}:</span> <span x-text="carDetails[selectedCarId]?.color ?? '-'"></span></p>
                            <p><span class="font-medium">{{ __('Plate Number') }}:</span> <span x-text="carDetails[selectedCarId]?.plate_number ?? '-'"></span></p>
                        </div>
                    </div>

                    <section class="space-y-3 rounded-lg border border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-700 dark:bg-neutral-800/60">
                        <div>
                            <x-input-label for="customer_lookup" :value="__('Find Existing Customer')" />
                            <input id="customer_lookup" type="search" autocomplete="off" placeholder="{{ __('Search name, contact, or ID number') }}" value="{{ old('customer_lookup') }}" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" aria-controls="customer-lookup-results" aria-expanded="false" />
                            <input id="customer_id" type="hidden" name="customer_id" value="{{ old('customer_id', $selectedCustomerData['id'] ?? '') }}" />
                            <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
                            <div id="customer-lookup-results" role="listbox" class="mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-neutral-200 bg-white shadow-lg dark:border-neutral-700 dark:bg-neutral-900" aria-live="polite"></div>
                        </div>
                        <button id="customer-new-button" type="button" class="hidden rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                            {{ __('New Customer') }}
                        </button>
                        <div id="customer-history-panel" hidden class="hidden grid grid-cols-1 gap-3 border-t border-neutral-200 pt-3 text-sm sm:grid-cols-3 dark:border-neutral-700">
                            <p><span class="font-medium">{{ __('Total bookings') }}:</span> <span data-customer-booking-count></span></p>
                            <p><span class="font-medium">{{ __('Last booking') }}:</span> <span data-customer-last-booking></span></p>
                            <p><span class="font-medium">{{ __('Outstanding balance') }}:</span> <span data-customer-outstanding></span></p>
                        </div>
                    </section>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="id_type" :value="__('ID Type')" />
                            <select id="id_type" name="id_type" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <option value="">{{ __('Select ID type') }}</option>
                                @foreach (['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other'] as $idType)
                                    <option value="{{ $idType }}" @selected(old('id_type') === $idType)>{{ __($idType) }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('id_type')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="id_number" :value="__('ID Number')" />
                            <x-text-input id="id_number" name="id_number" type="text" maxlength="100" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('id_number')" />
                            <x-input-error :messages="$errors->get('id_number')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="id_image" :value="__('ID Photo')" />
                        <div id="customer-id-image-preview" hidden class="hidden mt-2 rounded-md border border-neutral-200 bg-white p-3 dark:border-neutral-700 dark:bg-neutral-900">
                            <p class="mb-2 text-xs font-medium text-neutral-600 dark:text-neutral-400">{{ __('Existing customer ID photo') }}</p>
                            <a id="customer-id-image-link" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-3 text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">
                                <img id="customer-id-image" alt="{{ __('Customer ID photo preview') }}" class="h-16 w-24 rounded border border-neutral-200 object-cover dark:border-neutral-700" />
                                <span>{{ __('View full-size image') }}</span>
                            </a>
                        </div>
                        <input id="id_image" name="id_image" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 block w-full rounded-md border border-neutral-300 text-sm text-neutral-700 file:mr-4 file:border-0 file:bg-neutral-100 file:px-4 file:py-2 file:text-neutral-700 hover:file:bg-neutral-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:file:bg-neutral-700 dark:file:text-neutral-100" />
                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('For an existing customer, leave blank to keep their saved ID photo or choose a replacement.') }}</p>
                        <x-input-error :messages="$errors->get('id_image')" class="mt-2" />
                    </div>

                    <div class="space-y-3">
                        <label class="flex items-start gap-3 text-sm text-neutral-700 dark:text-neutral-300">
                            <input type="hidden" name="agreement_signed" value="0">
                            <input type="checkbox" name="agreement_signed" value="1" @checked(old('agreement_signed')) class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer appearance-auto rounded border-neutral-300 !bg-white text-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:!bg-neutral-800">
                            <span>{{ __('Signed rental agreement (paper form)') }}</span>
                        </label>
                        <label class="flex items-start gap-3 text-sm text-neutral-700 dark:text-neutral-300">
                            <input type="hidden" name="destination_acknowledged" value="0">
                            <input type="checkbox" name="destination_acknowledged" value="1" @checked(old('destination_acknowledged')) class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer appearance-auto rounded border-neutral-300 !bg-white text-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:!bg-neutral-800">
                            <span>{{ __('Customer acknowledged declared destination') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="customer_name" :value="__('Customer Name')" />
                            <x-text-input id="customer_name" name="customer_name" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('customer_name')" required />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="customer_contact" :value="__('Contact')" />
                            <x-text-input id="customer_contact" name="customer_contact" type="tel" placeholder="09XXXXXXXXX" maxlength="11" pattern="09[0-9]{9}" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('customer_contact')" required />
                            <x-input-error :messages="$errors->get('customer_contact')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="destination_type" :value="__('Destination Type')" />
                        <select id="destination_type" name="destination_type" x-model="destinationType" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" required>
                            <option value="">{{ __('Select destination type') }}</option>
                            @foreach (['Within Davao', 'Outside Davao', 'Other'] as $destinationType)
                                <option value="{{ $destinationType }}" @selected(old('destination_type') === $destinationType)>
                                    {{ __($destinationType) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('destination_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Other'" style="display: none;">
                        <x-input-label for="destination" :value="__('Destination')" />
                        <x-text-input id="destination" name="destination" type="text" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('destination')" x-bind:required="destinationType === 'Other'" x-bind:disabled="destinationType !== 'Other'" />
                        <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="rate_type" :value="__('Rate Type')" />
                        <input type="hidden" name="rate_type" value="Standard" x-bind:disabled="destinationType === 'Other'">
                        <select id="rate_type" name="rate_type" x-model="rateType" x-bind:disabled="destinationType !== 'Other'" required class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="Standard" x-bind:disabled="destinationType === 'Other'">{{ __('Standard') }}</option>
                            <option value="Fixed">{{ __('Fixed') }}</option>
                            <option value="Bracketed">{{ __('Bracketed') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('rate_type')" class="mt-2" />
                    </div>

                    <div x-show="destinationType === 'Other' && (rateType === 'Fixed' || rateType === 'Bracketed')" style="display: none;">
                        <label for="custom_rate" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                            <span x-show="rateType === 'Fixed'">{{ __('Fixed Custom Rate (PHP)') }}</span>
                            <span x-show="rateType === 'Bracketed'">{{ __('Custom Rate per 12-Hour Bracket (PHP)') }}</span>
                        </label>
                        <x-text-input id="custom_rate" name="custom_rate" type="number" min="0" max="999999.99" step="0.01" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('custom_rate')" x-bind:required="destinationType === 'Other' && (rateType === 'Fixed' || rateType === 'Bracketed')" x-bind:disabled="destinationType !== 'Other' || (rateType !== 'Fixed' && rateType !== 'Bracketed')" />
                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('Rates apply per 12-hour block (e.g., 14 hours = 2 blocks).') }}</p>
                        <x-input-error :messages="$errors->get('custom_rate')" class="mt-2" />
                    </div>

                    <section id="booking-quote-preview" aria-live="polite" class="rounded-xl border border-emerald-900/10 bg-neutral-50 p-5 dark:border-neutral-800 dark:bg-neutral-800/60">
                        <h3 class="text-sm font-semibold text-neutral-700 dark:text-neutral-300">{{ __('Total Charge Preview') }}</h3>
                        <p id="quote-total" class="mt-2 text-2xl font-bold tabular-nums text-neutral-800 dark:text-neutral-100">—</p>
                        <p id="quote-breakdown" class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">—</p>
                        <p id="quote-message" class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Select a car and dates') }}</p>
                    </section>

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
                        <x-input-label for="start_mileage" :value="__('Starting Mileage (km)')" />
                        <x-text-input id="start_mileage" name="start_mileage" type="number" min="0" step="1" class="mt-1 block w-full border-neutral-300 focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" :value="old('start_mileage')" />
                        <x-input-error :messages="$errors->get('start_mileage')" class="mt-2" />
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
                <script>
                    (() => {
                        const form = document.querySelector('[data-booking-quote]');
                        if (!form) return;

                        const car = form.querySelector('#car_id');
                        const start = form.querySelector('#start_datetime');
                        const end = form.querySelector('#end_datetime');
                        const destination = form.querySelector('#destination_type');
                        const rateType = form.querySelector('#rate_type');
                        const customRate = form.querySelector('#custom_rate');
                        const total = form.querySelector('#quote-total');
                        const breakdown = form.querySelector('#quote-breakdown');
                        const message = form.querySelector('#quote-message');
                        let timer;
                        let requestId = 0;

                        async function updateQuote(currentRequestId) {
                            if (!car.value || !start.value || !end.value || !destination.value) {
                                total.textContent = '—';
                                breakdown.textContent = '—';
                                message.textContent = 'Select a car and dates';
                                return;
                            }
                            if (destination.value === 'Other' && (!rateType.value || customRate.value.trim() === '')) {
                                total.textContent = '—';
                                breakdown.textContent = '—';
                                message.textContent = 'Enter a custom rate to preview.';
                                return;
                            }

                            const params = new URLSearchParams({
                                car_id: car.value,
                                start_datetime: start.value,
                                end_datetime: end.value,
                                destination_type: destination.value,
                                rate_type: rateType.value,
                            });
                            if (destination.value === 'Other') params.set('custom_rate', customRate.value);

                            total.textContent = '—';
                            breakdown.textContent = '—';
                            message.textContent = 'Calculating quote…';

                            try {
                                const response = await fetch(`${form.dataset.quoteUrl}?${params.toString()}`, {
                                    headers: { Accept: 'application/json' },
                                });
                                const data = await response.json();
                                if (currentRequestId !== requestId) return;
                                if (!response.ok) {
                                    message.textContent = Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to calculate the quote.';
                                    return;
                                }

                                total.textContent = `₱${Number(data.total).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                                breakdown.textContent = data.breakdown || '—';
                                message.textContent = data.message || '';
                            } catch {
                                if (currentRequestId === requestId) {
                                    message.textContent = 'Unable to load quote. Please try again.';
                                }
                            }
                        }

                        function scheduleQuote() {
                            requestId += 1;
                            const currentRequestId = requestId;
                            clearTimeout(timer);
                            timer = setTimeout(() => updateQuote(currentRequestId), 300);
                        }

                        [car, start, end, destination, rateType, customRate].forEach((input) => {
                            if (!input) return;
                            input.addEventListener('input', scheduleQuote);
                            input.addEventListener('change', scheduleQuote);
                        });
                        scheduleQuote();
                    })();
                </script>
                <script>
                    (() => {
                        const form = document.querySelector('[data-booking-quote]');
                        if (!form) return;

                        const search = form.querySelector('#customer_lookup');
                        const customerId = form.querySelector('#customer_id');
                        const results = form.querySelector('#customer-lookup-results');
                        const newCustomerButton = form.querySelector('#customer-new-button');
                        const history = form.querySelector('#customer-history-panel');
                        const name = form.querySelector('#customer_name');
                        const contact = form.querySelector('#customer_contact');
                        const idType = form.querySelector('#id_type');
                        const idNumber = form.querySelector('#id_number');
                        const idImagePreview = form.querySelector('#customer-id-image-preview');
                        const idImageLink = form.querySelector('#customer-id-image-link');
                        const idImage = form.querySelector('#customer-id-image');
                        const bookingCount = history.querySelector('[data-customer-booking-count]');
                        const lastBooking = history.querySelector('[data-customer-last-booking]');
                        const outstanding = history.querySelector('[data-customer-outstanding]');
                        const initialCustomer = @js($selectedCustomerData);
                        let timer;
                        let requestId = 0;

                        function setVisible(element, visible) {
                            element.hidden = !visible;
                            element.classList.toggle('hidden', !visible);
                        }

                        function showCustomerIdImage(url) {
                            if (!url) {
                                idImageLink.removeAttribute('href');
                                idImage.removeAttribute('src');
                                setVisible(idImagePreview, false);
                                return;
                            }

                            idImageLink.href = url;
                            idImage.src = url;
                            setVisible(idImagePreview, true);
                        }

                        function setCustomerFieldsReadOnly(readOnly) {
                            name.readOnly = readOnly;
                            contact.readOnly = readOnly;
                            idNumber.readOnly = readOnly;
                            idType.disabled = readOnly;
                        }

                        function showMessage(message) {
                            results.replaceChildren();
                            const item = document.createElement('p');
                            item.className = 'px-4 py-3 text-sm text-neutral-600 dark:text-neutral-300';
                            item.textContent = message;
                            results.append(item);
                            setVisible(results, true);
                            search.setAttribute('aria-expanded', 'true');
                        }

                        function showCustomerResults(customers) {
                            results.replaceChildren();
                            if (customers.length === 0) {
                                showMessage('No matching customers found.');
                                return;
                            }

                            customers.forEach((customer) => {
                                const option = document.createElement('button');
                                option.type = 'button';
                                option.setAttribute('role', 'option');
                                option.className = 'block w-full border-b border-neutral-100 px-4 py-3 text-left last:border-0 hover:bg-emerald-50 focus:bg-emerald-50 focus:outline-none dark:border-neutral-800 dark:hover:bg-neutral-800 dark:focus:bg-neutral-800';
                                const title = document.createElement('span');
                                title.className = 'block text-sm font-medium text-neutral-800 dark:text-neutral-100';
                                title.textContent = customer.name;
                                const detail = document.createElement('span');
                                detail.className = 'block text-xs text-neutral-600 dark:text-neutral-400';
                                detail.textContent = `${customer.contact}${customer.id_number ? ` · ${customer.id_number}` : ''}`;
                                option.append(title, detail);
                                option.addEventListener('click', () => selectCustomer(customer));
                                results.append(option);
                            });
                            setVisible(results, true);
                            search.setAttribute('aria-expanded', 'true');
                        }

                        function selectCustomer(customer) {
                            customerId.value = customer.id;
                            search.value = `${customer.name} — ${customer.contact}`;
                            name.value = customer.name;
                            contact.value = customer.contact;
                            idType.value = customer.id_type || '';
                            idNumber.value = customer.id_number || '';
                            showCustomerIdImage(customer.id_image_url);
                            setCustomerFieldsReadOnly(true);
                            setVisible(newCustomerButton, true);
                            bookingCount.textContent = customer.booking_count;
                            lastBooking.textContent = customer.last_booking_date
                                ? new Date(`${customer.last_booking_date}T00:00:00`).toLocaleDateString()
                                : 'No previous bookings';
                            outstanding.textContent = `PHP ${Number(customer.outstanding_balance).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                            setVisible(history, true);
                            setVisible(results, false);
                            results.replaceChildren();
                            search.setAttribute('aria-expanded', 'false');
                        }

                        search.addEventListener('input', () => {
                            requestId += 1;
                            const currentRequestId = requestId;
                            clearTimeout(timer);
                            const hadSelectedCustomer = customerId.value !== '';
                            customerId.value = '';
                            if (hadSelectedCustomer) {
                                name.value = '';
                                contact.value = '';
                                idType.value = '';
                                idNumber.value = '';
                            }
                            showCustomerIdImage(null);
                            setCustomerFieldsReadOnly(false);
                            setVisible(newCustomerButton, false);
                            setVisible(history, false);
                            setVisible(results, false);
                            results.replaceChildren();
                            search.setAttribute('aria-expanded', 'false');

                            const query = search.value.trim();
                            if (query.length < 2) return;

                            timer = setTimeout(async () => {
                                try {
                                    const response = await fetch(`${form.dataset.customerLookupUrl}?search=${encodeURIComponent(query)}`, {
                                        headers: { Accept: 'application/json' },
                                    });
                                    const data = await response.json();
                                    if (currentRequestId !== requestId) return;
                                    if (!response.ok) {
                                        showMessage(data.message || 'Unable to search customers.');
                                        return;
                                    }
                                    showCustomerResults(data);
                                } catch {
                                    if (currentRequestId === requestId) {
                                        showMessage('Unable to search customers. Please try again.');
                                    }
                                }
                            }, 250);
                        });

                        newCustomerButton.addEventListener('click', () => {
                            requestId += 1;
                            customerId.value = '';
                            search.value = '';
                            name.value = '';
                            contact.value = '';
                            idType.value = '';
                            idNumber.value = '';
                            showCustomerIdImage(null);
                            setCustomerFieldsReadOnly(false);
                            setVisible(newCustomerButton, false);
                            setVisible(history, false);
                            setVisible(results, false);
                            results.replaceChildren();
                            search.setAttribute('aria-expanded', 'false');
                            name.focus();
                        });

                        if (initialCustomer) selectCustomer(initialCustomer);
                    })();
                </script>
            </div>
        </div>
    </div>
</x-app-layout>
