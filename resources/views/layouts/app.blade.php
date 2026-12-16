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

        <style>
            :root {
                scrollbar-color: #d4d4d4 transparent;
                scrollbar-width: thin;
            }

            .dark {
                scrollbar-color: #404040 transparent;
            }

            ::-webkit-scrollbar {
                width: 0.625rem;
                height: 0.625rem;
            }

            ::-webkit-scrollbar-track {
                background: transparent;
            }

            ::-webkit-scrollbar-thumb {
                border-radius: 9999px;
                background-color: #d4d4d4;
            }

            .dark::-webkit-scrollbar-thumb,
            .dark *::-webkit-scrollbar-thumb {
                background-color: #404040;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-neutral-50 antialiased dark:bg-neutral-950" style="font-family: 'Inter', sans-serif;">
        <div
            x-data="{ sidebarCollapsed: false, sidebarOpen: false }"
            @keydown.escape.window="sidebarOpen = false"
            class="min-h-screen bg-neutral-50 text-neutral-800 transition-colors duration-200 dark:bg-neutral-950 dark:text-neutral-100"
        >
            @include('layouts.navigation')

            <div class="min-h-screen bg-neutral-50 transition-[margin] duration-200 dark:bg-neutral-950" :class="sidebarCollapsed ? 'md:ml-20' : 'md:ml-64'">
                <div class="sticky top-0 z-30 flex items-center gap-3 border-b border-neutral-200 bg-white px-4 py-3 text-neutral-800 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100 md:hidden">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-md text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-neutral-200 dark:hover:bg-neutral-800"
                        aria-label="{{ __('Open navigation') }}"
                        aria-controls="primary-sidebar"
                        :aria-expanded="sidebarOpen.toString()"
                        @click="sidebarOpen = true"
                    >
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>
                    <span class="text-sm font-semibold tracking-wide">{{ __('NAIRUD Car Rental') }}</span>
                </div>

                <!-- Page Heading -->
                @isset($header)
                    <header class="border-b border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">
                        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
        <x-confirm-modal />
        <script>
            window.openConfirm = function ({ title, message, onConfirm }) {
                window.dispatchEvent(new CustomEvent('open-confirm', {
                    detail: { title, message, onConfirm }
                }));
            };
        </script>
    </body>
</html>
