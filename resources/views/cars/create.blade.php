<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Add New Car') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                <form method="POST" action="{{ route('cars.store') }}" class="space-y-6 [&_label]:text-neutral-700 dark:[&_label]:text-neutral-300 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100">
                    @csrf
                    @include('cars.partials.form')

                    <div class="flex items-center justify-end gap-4">
                        <a href="{{ route('cars.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</a>
                        <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            {{ __('Submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
