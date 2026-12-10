@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-md border border-neutral-300 bg-white text-neutral-800 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100 dark:focus:border-emerald-600 dark:focus:ring-emerald-600']) }}>
