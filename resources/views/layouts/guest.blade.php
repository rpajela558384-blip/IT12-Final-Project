<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <script>
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }

            const fontSizePresets = ['small', 'medium', 'large', 'extra-large'];
            const savedFontSizePreset = localStorage.getItem('font-size-preset');
            const fontSizePreset = fontSizePresets.includes(savedFontSizePreset) ? savedFontSizePreset : 'medium';
            document.documentElement.classList.add(`text-size-${fontSizePreset}`);
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body {
                font-family: 'Inter', sans-serif;
            }
        </style>
    </head>
    <body class="font-sans text-neutral-800 antialiased dark:text-neutral-100">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-neutral-50 dark:bg-neutral-950">
            <div>
                <a href="/" class="rounded text-neutral-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:text-neutral-100 dark:focus-visible:ring-offset-neutral-950">
                    <span class="text-xl font-semibold tracking-wide">NAIRUD Car Rental</span>
                </a>
            </div>

            <div class="mt-6 w-full overflow-hidden border border-neutral-200 bg-white px-6 py-4 text-neutral-800 shadow-sm sm:max-w-md sm:rounded-lg dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
