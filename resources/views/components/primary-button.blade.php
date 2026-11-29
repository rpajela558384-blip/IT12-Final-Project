<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white transition-all duration-200 hover:scale-[1.02] hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
