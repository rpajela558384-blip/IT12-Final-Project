@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-indigo-600 text-start text-base font-medium text-indigo-800 dark:text-indigo-200 bg-indigo-50 dark:bg-indigo-900/40 focus:outline-none focus:text-indigo-900 dark:focus:text-indigo-100 focus:bg-indigo-100 dark:focus:bg-indigo-900/60 focus:border-indigo-700 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-slate-700 dark:text-slate-200 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-200 dark:hover:bg-slate-600 hover:border-slate-300 dark:hover:border-slate-600 focus:outline-none focus:text-slate-900 dark:focus:text-slate-100 focus:bg-slate-100 dark:focus:bg-slate-700 focus:border-slate-400 dark:focus:border-slate-500 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
