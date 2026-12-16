<x-app-layout>
    @php($isStaff = Auth::user()->role === 'Staff')
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Edit Car') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                @if (session('success'))
                    <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/70 dark:bg-red-950/60 dark:text-red-300">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('cars.update', $car) }}" class="space-y-6 [&_label]:text-neutral-700 dark:[&_label]:text-neutral-300 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100" x-data="{ status: @js(old('status', $car->status)) }">
                    @csrf
                    @method('PUT')
                    <fieldset @disabled($isStaff) class="space-y-6">
                        <legend class="sr-only">{{ __('Car Details') }}</legend>
                        @include('cars.partials.form')

                        <div>
                            <label for="late_fee_per_hour" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Late Fee Per Hour') }}</label>
                            <input id="late_fee_per_hour" name="late_fee_per_hour" type="number" min="0" max="999999.99" step="0.01" value="{{ old('late_fee_per_hour', $lateFeePerHour) }}" @disabled($isStaff) required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <x-input-error :messages="$errors->get('late_fee_per_hour')" class="mt-2" />
                        </div>

                        <div>
                            <label for="grace_period_hours" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Grace Period (Hours)') }}</label>
                            <input id="grace_period_hours" name="grace_period_hours" type="number" min="0" max="999999.99" step="0.01" value="{{ old('grace_period_hours', $gracePeriodHours) }}" @disabled($isStaff) required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <x-input-error :messages="$errors->get('grace_period_hours')" class="mt-2" />
                        </div>
                    </fieldset>

                    <div>
                        <label for="car_status" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Car Status') }}</label>
                        <select id="car_status" name="status" x-model="status" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="Available">{{ __('Available') }}</option>
                            <option value="Unavailable">{{ __('Unavailable') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div x-show="status === 'Unavailable'" style="display: none;">
                        <label for="unavailable_reason" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Unavailable Reason') }}</label>
                        <select id="unavailable_reason" name="unavailable_reason" x-bind:disabled="status !== 'Unavailable'" x-bind:required="status === 'Unavailable'" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="">{{ __('Select reason if unavailable') }}</option>
                            <option value="Maintenance" @selected(old('unavailable_reason', $car->unavailable_reason) === 'Maintenance')>{{ __('Maintenance') }}</option>
                            <option value="Personal Use" @selected(old('unavailable_reason', $car->unavailable_reason) === 'Personal Use')>{{ __('Personal Use') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('unavailable_reason')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-4">
                        <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</a>
                        <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            {{ __('Submit') }}
                        </button>
                    </div>
                </form>

                @unless ($isStaff)
                    <section class="mt-8 border-t border-neutral-200 pt-8 dark:border-neutral-800">
                        <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Car Unavailability / Maintenance') }}</h3>

                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Reason') }}</th>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Start Date') }}</th>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('End Date') }}</th>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Notes') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200 bg-white dark:divide-neutral-800 dark:bg-neutral-900">
                                    @forelse ($unavailabilities as $unavailability)
                                        <tr>
                                            <td class="whitespace-nowrap px-4 py-3 text-sm text-neutral-800 dark:text-neutral-100">{{ $unavailability->reason }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ $unavailability->start_date->format('M j, Y') }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ $unavailability->end_date->format('M j, Y') }}</td>
                                            <td class="px-4 py-3 text-sm text-neutral-700 dark:text-neutral-200">{{ $unavailability->notes ?: '—' }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                <form method="POST" action="{{ route('cars.unavailabilities.destroy', [$car, $unavailability]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" data-confirm-title="{{ __('Delete Unavailability Window?') }}" data-confirm-message="{{ __('Are you sure you want to delete this car unavailability window?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded-md bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('No unavailability windows recorded.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('cars.unavailabilities.store', $car) }}" class="mt-6 space-y-5 border-t border-neutral-200 pt-6 dark:border-neutral-800">
                            @csrf
                            <h4 class="font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Add Unavailability Window') }}</h4>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="unavailability_reason" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Reason') }}</label>
                                    <select id="unavailability_reason" name="reason" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                        <option value="">{{ __('Select reason') }}</option>
                                        @foreach (['Maintenance', 'Personal Use'] as $reason)
                                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __($reason) }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                                </div>

                                <div>
                                    <label for="unavailability_start_date" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Start Date') }}</label>
                                    <input id="unavailability_start_date" name="start_date" type="date" value="{{ old('start_date') }}" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                                </div>

                                <div>
                                    <label for="unavailability_end_date" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('End Date') }}</label>
                                    <input id="unavailability_end_date" name="end_date" type="date" value="{{ old('end_date') }}" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                    <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                                </div>

                                <div>
                                    <label for="unavailability_notes" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Notes') }}</label>
                                    <textarea id="unavailability_notes" name="notes" rows="3" maxlength="500" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ old('notes') }}</textarea>
                                    <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                                </div>
                            </div>

                            <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                {{ __('Add Unavailability') }}
                            </button>
                        </form>
                    </section>
                @endunless
            </div>
        </div>
    </div>
</x-app-layout>
