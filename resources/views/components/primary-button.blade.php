<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded bg-emerald-600 px-4 py-2 font-semibold text-white transition-all duration-200 hover:scale-[1.02] hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
