<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-700 dark:text-slate-100">{{ __('Audit Logs') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-6 flex flex-col gap-4 rounded-lg bg-slate-50 p-4 shadow-sm dark:bg-slate-800 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="sm:w-56">
                    <label for="audit-user-filter" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('User') }}</label>
                    <select id="audit-user-filter" name="user_id" class="w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="audit-date-from" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Start Date') }}</label>
                    <input id="audit-date-from" name="date_from" type="date" value="{{ request('date_from') }}" class="rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600">
                </div>
                <div>
                    <label for="audit-date-to" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('End Date') }}</label>
                    <input id="audit-date-to" name="date_to" type="date" value="{{ request('date_to') }}" class="rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600">
                </div>
                <div>
                    <label for="audit-sort-id" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('ID Sorting') }}</label>
                    <select id="audit-sort-id" name="sort_id" class="rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600">
                        <option value="">{{ __('Default') }}</option>
                        <option value="asc" @selected(request('sort_id') === 'asc')>{{ __('Ascending') }}</option>
                        <option value="desc" @selected(request('sort_id') === 'desc')>{{ __('Descending') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('audit-logs.index') }}" class="inline-flex items-center justify-center rounded border border-slate-300 bg-slate-50 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 dark:focus:ring-offset-slate-800">
                    {{ __('Clear') }}
                </a>
            </form>

            <div class="overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-800 shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-100 dark:bg-slate-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Date/Time') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('User Name') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Action') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Target') }}</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-800">
                            @forelse ($auditLogs as $auditLog)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-700 dark:text-slate-200">{{ $auditLog->created_at->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800 dark:text-slate-100">{{ $auditLog->user->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $auditLog->action }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-700 dark:text-slate-200">{{ ucfirst(str_replace('_', ' ', $auditLog->target_table)) }} #{{ $auditLog->target_id }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-200">{{ $auditLog->details ?: __('No additional details.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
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
