<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">{{ __('Edit Car') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm sm:p-8">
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

                <form method="POST" action="{{ route('cars.update', $car) }}" class="space-y-6" x-data="{ status: @js(old('status', $car->status)) }">
                    @csrf
                    @method('PUT')
                    @include('cars.partials.form')

                    <div>
                        <label for="car_status" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Car Status') }}</label>
                        <select id="car_status" name="status" x-model="status" required class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="Available">{{ __('Available') }}</option>
                            <option value="Unavailable">{{ __('Unavailable') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div x-show="status === 'Unavailable'" style="display: none;">
                        <label for="unavailable_reason" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Unavailable Reason') }}</label>
                        <select id="unavailable_reason" name="unavailable_reason" x-bind:disabled="status !== 'Unavailable'" x-bind:required="status === 'Unavailable'" class="w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select reason if unavailable') }}</option>
                            <option value="Maintenance" @selected(old('unavailable_reason', $car->unavailable_reason) === 'Maintenance')>{{ __('Maintenance') }}</option>
                            <option value="Personal Use" @selected(old('unavailable_reason', $car->unavailable_reason) === 'Personal Use')>{{ __('Personal Use') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('unavailable_reason')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-4">
                        <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">{{ __('Cancel') }}</a>
                        <button type="submit" class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
