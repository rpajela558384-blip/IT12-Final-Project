<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center rounded-md border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-slate-700 shadow-sm transition-all duration-200 hover:scale-[1.02] hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 dark:focus:ring-offset-slate-800 disabled:opacity-25']) }}>
    {{ $slot }}
</button>
