<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">
                {{ __('Manage Rates') }}: {{ $car->make }} {{ $car->model }}
            </h2>
            <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded bg-slate-700 px-4 py-2 text-sm font-semibold text-white transition-all duration-200 hover:-translate-y-px hover:bg-slate-800">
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

            <section class="overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="border-b border-slate-300 dark:border-slate-600 px-6 py-4">
                    <h3 class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Existing Rates') }}</h3>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $car->plate_number }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Destination Type') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Duration Bracket') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Amount') }}</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @forelse ($rates as $rate)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <form id="update-rate-{{ $rate->id }}" method="POST" action="{{ route('cars.rates.update', [$car, $rate]) }}">
                                            @csrf
                                            @method('PUT')
                                        </form>
                                        <label class="sr-only" for="destination-{{ $rate->id }}">{{ __('Destination Type') }}</label>
                                        <select id="destination-{{ $rate->id }}" name="destination_type" form="update-rate-{{ $rate->id }}" class="rounded-md border-slate-300 dark:border-slate-600 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach (['Within Davao', 'Outside Davao'] as $destinationType)
                                                <option value="{{ $destinationType }}" @selected($rate->destination_type === $destinationType)>{{ $destinationType }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <label class="sr-only" for="duration-{{ $rate->id }}">{{ __('Duration Bracket') }}</label>
                                        <select id="duration-{{ $rate->id }}" name="duration_bracket" form="update-rate-{{ $rate->id }}" class="rounded-md border-slate-300 dark:border-slate-600 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach (['Under 12 Hours', '12-24 Hours'] as $durationBracket)
                                                <option value="{{ $durationBracket }}" @selected($rate->duration_bracket === $durationBracket)>{{ $durationBracket }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <label class="sr-only" for="amount-{{ $rate->id }}">{{ __('Amount') }}</label>
                                        <input id="amount-{{ $rate->id }}" name="amount" type="number" min="0" max="999999.99" step="0.01" value="{{ $rate->amount }}" form="update-rate-{{ $rate->id }}" required class="w-36 rounded-md border-slate-300 dark:border-slate-600 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <button type="submit" form="update-rate-{{ $rate->id }}" class="inline-flex items-center rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                            {{ __('Update Rate') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                        {{ __('No rates configured for this car.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Add a Rate') }}</h3>
                <form method="POST" action="{{ route('cars.rates.store', $car) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div>
                        <label for="new-destination-type" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Destination Type') }}</label>
                        <select id="new-destination-type" name="destination_type" required class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select destination') }}</option>
                            @foreach (['Within Davao', 'Outside Davao'] as $destinationType)
                                <option value="{{ $destinationType }}" @selected(old('destination_type') === $destinationType)>{{ $destinationType }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new-duration-bracket" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Duration Bracket') }}</label>
                        <select id="new-duration-bracket" name="duration_bracket" required class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select duration') }}</option>
                            @foreach (['Under 12 Hours', '12-24 Hours'] as $durationBracket)
                                <option value="{{ $durationBracket }}" @selected(old('duration_bracket') === $durationBracket)>{{ $durationBracket }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new-amount" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Amount') }}</label>
                        <input id="new-amount" name="amount" type="number" min="0" max="999999.99" step="0.01" value="{{ old('amount') }}" required class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="inline-flex w-full items-center justify-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Add Rate') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
