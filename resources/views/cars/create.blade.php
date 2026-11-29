<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">{{ __('Add New Car') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-slate-50 dark:bg-slate-800 p-6 shadow-sm sm:p-8">
                <form method="POST" action="{{ route('cars.store') }}" class="space-y-6">
                    @csrf
                    @include('cars.partials.form')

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
