<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">
                {{ __('Manage Rates') }}: {{ $car->make }} {{ $car->model }}
            </h2>
            <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 transition-colors hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                {{ __('Back to Cars') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 dark:bg-green-900/30 p-4 text-sm text-green-700 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 dark:bg-red-900/30 p-4 text-sm text-red-700 dark:text-red-200">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="border-b border-neutral-200 bg-neutral-50 px-6 py-4 dark:border-neutral-800 dark:bg-neutral-800/50">
                    <h3 class="font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Existing Rates') }}</h3>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ $car->plate_number }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Destination Type') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Duration Bracket') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Amount') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-neutral-600 dark:text-neutral-400">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 bg-white dark:divide-neutral-800 dark:bg-neutral-900">
                            @forelse ($rates as $rate)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <form id="update-rate-{{ $rate->id }}" method="POST" action="{{ route('cars.rates.update', [$car, $rate]) }}">
                                            @csrf
                                            @method('PUT')
                                        </form>
                                        <label class="sr-only" for="destination-{{ $rate->id }}">{{ __('Destination Type') }}</label>
                                        <select id="destination-{{ $rate->id }}" name="destination_type" form="update-rate-{{ $rate->id }}" class="rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                            @foreach (['Within Davao', 'Outside Davao'] as $destinationType)
                                                <option value="{{ $destinationType }}" @selected($rate->destination_type === $destinationType)>{{ $destinationType }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <label class="sr-only" for="duration-{{ $rate->id }}">{{ __('Duration Bracket') }}</label>
                                        <select id="duration-{{ $rate->id }}" name="duration_bracket" form="update-rate-{{ $rate->id }}" class="rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                            @foreach (['Under 12 Hours', '12-24 Hours'] as $durationBracket)
                                                <option value="{{ $durationBracket }}" @selected($rate->duration_bracket === $durationBracket)>{{ $durationBracket }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <label class="sr-only" for="amount-{{ $rate->id }}">{{ __('Amount') }}</label>
                                        <input id="amount-{{ $rate->id }}" name="amount" type="number" min="0" max="999999.99" step="0.01" value="{{ $rate->amount }}" form="update-rate-{{ $rate->id }}" required class="w-36 rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <button type="submit" form="update-rate-{{ $rate->id }}" class="inline-flex items-center rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                            {{ __('Update Rate') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                                        {{ __('No rates configured for this car.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <h3 class="mb-4 text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Add a Rate') }}</h3>
                <form method="POST" action="{{ route('cars.rates.store', $car) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div>
                        <label for="new-destination-type" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Destination Type') }}</label>
                        <select id="new-destination-type" name="destination_type" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="">{{ __('Select destination') }}</option>
                            @foreach (['Within Davao', 'Outside Davao'] as $destinationType)
                                <option value="{{ $destinationType }}" @selected(old('destination_type') === $destinationType)>{{ $destinationType }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new-duration-bracket" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Duration Bracket') }}</label>
                        <select id="new-duration-bracket" name="duration_bracket" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                            <option value="">{{ __('Select duration') }}</option>
                            @foreach (['Under 12 Hours', '12-24 Hours'] as $durationBracket)
                                <option value="{{ $durationBracket }}" @selected(old('duration_bracket') === $durationBracket)>{{ $durationBracket }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new-amount" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Amount') }}</label>
                        <input id="new-amount" name="amount" type="number" min="0" max="999999.99" step="0.01" value="{{ old('amount') }}" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="inline-flex w-full items-center justify-center rounded bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                            {{ __('Add Rate') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
