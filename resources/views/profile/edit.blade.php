<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-700 dark:text-slate-100 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 sm:px-6 lg:grid-cols-2 lg:px-8">
            <section
                x-data="{
                    darkMode: document.documentElement.classList.contains('dark'),
                    fontSizePreset: localStorage.getItem('font-size-preset') || 'medium',
                    initializePreferences() {
                        this.setFontSizePreset(this.fontSizePreset);
                    },
                    setFontSizePreset(preset) {
                        const presets = ['small', 'medium', 'large', 'extra-large'];
                        this.fontSizePreset = presets.includes(preset) ? preset : 'medium';
                        document.documentElement.classList.remove(
                            'text-size-small',
                            'text-size-medium',
                            'text-size-large',
                            'text-size-extra-large',
                        );
                        document.documentElement.classList.add(`text-size-${this.fontSizePreset}`);
                        localStorage.setItem('font-size-preset', this.fontSizePreset);
                    },
                    toggleDarkMode() {
                        this.darkMode = ! this.darkMode;
                        document.documentElement.classList.toggle('dark', this.darkMode);
                        localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
                        document.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.darkMode } }));
                    }
                }"
                x-init="initializePreferences()"
                class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900 lg:col-span-2"
            >
                <div class="space-y-6">
                    <div class="mb-2">
                        <h3 class="text-lg font-medium text-slate-800 dark:text-slate-100">{{ __('Accessibility & Appearance') }}</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Choose a comfortable text size and color theme. Your preferences are saved on this device.') }}</p>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="font-size-preset" class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Font Size') }}</label>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Adjust the text size across the application.') }}</p>
                            <select
                                id="font-size-preset"
                                x-model="fontSizePreset"
                                @change="setFontSizePreset(fontSizePreset)"
                                class="mt-3 w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100 dark:focus:border-emerald-600 dark:focus:ring-emerald-600"
                            >
                                <option value="small">{{ __('Small') }}</option>
                                <option value="medium">{{ __('Medium (Default)') }}</option>
                                <option value="large">{{ __('Large') }}</option>
                                <option value="extra-large">{{ __('Extra Large') }}</option>
                            </select>
                        </div>

                        <div>
                            <h4 class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Dark Mode') }}</h4>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Use a darker color theme throughout the application.') }}</p>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="darkMode.toString()"
                                @click="toggleDarkMode()"
                                class="mt-3 inline-flex min-w-24 items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900"
                            >
                                <span x-text="darkMode ? '{{ __('On') }}' : '{{ __('Off') }}'">{{ __('Off') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                @include('profile.partials.update-password-form')
            </div>

        </div>
    </div>
</x-app-layout>
