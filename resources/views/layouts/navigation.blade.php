<button
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity
    type="button"
    class="fixed inset-0 z-40 bg-neutral-950/60 md:hidden"
    aria-label="{{ __('Close navigation') }}"
    @click="sidebarOpen = false"
></button>

<aside
    id="primary-sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col overflow-y-auto bg-emerald-950 px-4 py-5 text-emerald-50 transition-all duration-200 md:translate-x-0"
    :class="[sidebarCollapsed ? 'md:w-20' : 'md:w-64', sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']"
>
    <div class="mb-8 flex items-center justify-between gap-2" :class="sidebarCollapsed ? 'md:justify-center' : ''">
        <a
            href="{{ route('dashboard') }}"
            class="flex min-w-0 items-center gap-3 rounded px-2 text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300"
            title="{{ __('NAIRUD Car Rental') }}"
            @click="sidebarOpen = false"
        >
            <svg class="h-9 w-9 shrink-0 text-emerald-300" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                <path d="M7 23.5h26l-2.7-8.2a3 3 0 0 0-2.8-2H12.5a3 3 0 0 0-2.8 2L7 23.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                <path d="M6 23.5v7h4v-3h20v3h4v-7M11 23.5v-2m18 2v-2M12 16h16M14 31h12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <circle cx="12" cy="24.5" r="1.5" fill="currentColor" />
                <circle cx="28" cy="24.5" r="1.5" fill="currentColor" />
            </svg>
            <span class="min-w-0 sidebar-label" :class="sidebarCollapsed ? 'md:hidden' : ''">
                <span class="block text-base font-semibold leading-tight tracking-wide">{{ __('NAIRUD Car Rental') }}</span>
            </span>
        </a>
        <button
            type="button"
            class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-md text-emerald-100 hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 md:inline-flex"
            :aria-label="sidebarCollapsed ? '{{ __('Expand sidebar') }}' : '{{ __('Collapse sidebar') }}'"
            :title="sidebarCollapsed ? '{{ __('Expand sidebar') }}' : '{{ __('Collapse sidebar') }}'"
            :aria-expanded="(!sidebarCollapsed).toString()"
            @click="sidebarCollapsed = !sidebarCollapsed"
        >
            <svg x-show="!sidebarCollapsed" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path d="m14 18-6-6 6-6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <svg x-show="sidebarCollapsed" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path d="m10 6 6 6-6 6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </div>

    <nav aria-label="{{ __('Primary navigation') }}" class="flex-1 space-y-1">
        @php
            $navigationLinkClasses = 'group flex items-center gap-3 rounded-md px-3 py-3 text-sm font-medium text-emerald-50 transition-colors hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300';
            $activeNavigationLinkClasses = 'bg-emerald-800/80';
        @endphp

        <a href="{{ route('dashboard') }}" aria-label="{{ __('Dashboard') }}" title="{{ __('Dashboard') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('dashboard')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1V10Z" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Dashboard') }}</span>
        </a>
        <a href="{{ route('calendar.index') }}" aria-label="{{ __('Calendar') }}" title="{{ __('Calendar') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('calendar.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke-width="1.8" /><path d="M16 3v4M8 3v4M3 10h18" stroke-width="1.8" stroke-linecap="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Calendar') }}</span>
        </a>
        <a href="{{ route('bookings.index') }}" aria-label="{{ __('Bookings') }}" title="{{ __('Bookings') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('bookings.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z" stroke-width="1.8" stroke-linejoin="round" /><path d="M7 2v4m10-4v4M7 10h10M7 14h6" stroke-width="1.8" stroke-linecap="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Bookings') }}</span>
        </a>
        <a href="{{ route('cars.index') }}" aria-label="{{ __('Cars') }}" title="{{ __('Cars') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('cars.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 16.5h16l-1.6-6.2a2 2 0 0 0-1.9-1.5H7.5a2 2 0 0 0-1.9 1.5L4 16.5Z" stroke-width="1.8" stroke-linejoin="round" /><path d="M3 16.5v3h3v-2h12v2h3v-3M7 13h.01M17 13h.01" stroke-width="1.8" stroke-linecap="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Cars') }}</span>
        </a>
        <a href="{{ route('customers.index') }}" aria-label="{{ __('Customers') }}" title="{{ __('Customers') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('customers.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="9" cy="8" r="3" stroke-width="1.8" /><path d="M3.5 20v-1.5A4.5 4.5 0 0 1 8 14h2a4.5 4.5 0 0 1 4.5 4.5V20H3.5ZM16 5.5a3 3 0 0 1 0 5.9m1.5 2.8a4.5 4.5 0 0 1 3 4.3V20h-3.5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Customers') }}</span>
        </a>
        @if (Auth::user()->role === 'Admin')
            <a href="{{ route('users.index') }}" aria-label="{{ __('Users') }}" title="{{ __('Users') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('users.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20m13-9a3 3 0 1 0 0-6m3 15v-1.5a4.5 4.5 0 0 0-3.5-4.4" stroke-width="1.8" stroke-linecap="round" /><circle cx="10" cy="8" r="3" stroke-width="1.8" /></svg>
                <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Users') }}</span>
            </a>
        @endif
        <a href="{{ route('reports.index') }}" aria-label="{{ __('Reports') }}" title="{{ __('Reports') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('reports.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 20V4m0 16h17M8 16v-4m5 4V7m5 9v-6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Reports') }}</span>
        </a>
        @if (Auth::user()->role === 'Admin')
            <a href="{{ route('audit-logs.index') }}" aria-label="{{ __('Audit Logs') }}" title="{{ __('Audit Logs') }}" @click="sidebarOpen = false" @class([$navigationLinkClasses, $activeNavigationLinkClasses => request()->routeIs('audit-logs.*')]) :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z" stroke-width="1.8" stroke-linejoin="round" /><path d="m9 12 2 2 4-4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <span :class="sidebarCollapsed ? 'md:hidden' : ''">{{ __('Audit Logs') }}</span>
            </a>
        @endif
    </nav>

    <details class="relative mt-6 border-t border-emerald-800 pt-4">
        <summary
            class="flex cursor-pointer list-none items-center gap-3 rounded-md px-3 py-3 text-left hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300"
            :class="sidebarCollapsed ? 'md:justify-center md:px-0' : ''"
            aria-label="{{ __('User menu') }}"
        >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-sm font-semibold text-emerald-50">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
            </span>
            <span class="min-w-0 flex-1 sidebar-label" :class="sidebarCollapsed ? 'md:hidden' : ''">
                <span class="block truncate text-sm font-semibold text-emerald-50">{{ Auth::user()->name }}</span>
                <span class="block truncate text-xs text-emerald-200">{{ Auth::user()->username }}</span>
            </span>
            <svg class="h-4 w-4 shrink-0 fill-current sidebar-label" :class="sidebarCollapsed ? 'md:hidden' : ''" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
        </summary>
        <div
            class="absolute bottom-full left-0 mb-2 w-full rounded-md border border-emerald-800 bg-emerald-950 p-1 shadow-lg"
            :class="sidebarCollapsed ? 'md:bottom-0 md:left-full md:mb-0 md:ml-2 md:w-56' : ''"
        >
            <a href="{{ route('profile.edit') }}" class="block rounded px-3 py-2 text-sm text-emerald-50 hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300" @click="sidebarOpen = false">
                {{ __('Profile') }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="block w-full rounded px-3 py-2 text-left text-sm text-emerald-50 hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </details>
</aside>
