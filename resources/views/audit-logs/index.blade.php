<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Audit Logs') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-6 flex flex-col gap-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="sm:w-56">
                    <label for="audit-user-filter" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('User') }}</label>
                    <select id="audit-user-filter" name="user_id" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="audit-date-from" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Start Date') }}</label>
                    <input id="audit-date-from" name="date_from" type="date" value="{{ request('date_from') }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                </div>
                <div>
                    <label for="audit-date-to" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('End Date') }}</label>
                    <input id="audit-date-to" name="date_to" type="date" value="{{ request('date_to') }}" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                </div>
                <div>
                    <label for="audit-sort-id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('ID Sorting') }}</label>
                    <select id="audit-sort-id" name="sort_id" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('Default') }}</option>
                        <option value="asc" @selected(request('sort_id') === 'asc')>{{ __('Ascending') }}</option>
                        <option value="desc" @selected(request('sort_id') === 'desc')>{{ __('Descending') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('audit-logs.index') }}" class="inline-flex items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    {{ __('Clear') }}
                </a>
            </form>

            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Date/Time') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('User Name') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Action') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Target') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($auditLogs as $auditLog)
                                <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ $auditLog->created_at->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $auditLog->user->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-neutral-800 dark:text-neutral-100">{{ $auditLog->action }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-600 dark:text-neutral-300">{{ ucfirst(str_replace('_', ' ', $auditLog->target_table)) }} #{{ $auditLog->target_id }}</td>
                                    <td class="px-6 py-4 text-sm text-neutral-700 dark:text-neutral-200">{{ $auditLog->details ?: __('No additional details.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                                        {{ __('No audit logs found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $auditLogs->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
