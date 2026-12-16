<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('User Management') }}</h2>
            <x-primary-button
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'create-user')"
                class="!bg-emerald-600 !text-white hover:!bg-emerald-700 focus:!ring-emerald-600 focus-visible:!ring-emerald-600 dark:focus:!ring-offset-neutral-900"
            >{{ __('Add New User') }}</x-primary-button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/70 dark:bg-red-950/60 dark:text-red-300">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('users.index') }}" class="flex flex-col gap-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="sm:w-56">
                    <label for="search-input" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Search') }}</label>
                    <input id="search-input" type="search" placeholder="{{ __('Search') }}" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                </div>
                <div class="sm:w-56">
                    <label for="role-filter" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Role') }}</label>
                    <select id="role-filter" name="role" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('All') }}</option>
                        <option value="Admin" @selected(request('role') === 'Admin')>{{ __('Admin') }}</option>
                        <option value="Staff" @selected(request('role') === 'Staff')>{{ __('Staff') }}</option>
                    </select>
                </div>
                <div class="sm:w-56">
                    <label for="status-filter" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Status') }}</label>
                    <select id="status-filter" name="status" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('All') }}</option>
                        <option value="Active" @selected(request('status') === 'Active')>{{ __('Active') }}</option>
                        <option value="Inactive" @selected(request('status') === 'Inactive')>{{ __('Inactive') }}</option>
                    </select>
                </div>
                <div>
                    <label for="sort-id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('ID Sorting') }}</label>
                    <select id="sort-id" name="sort_id" class="rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:bg-neutral-950 dark:border-neutral-800 dark:text-neutral-100">
                        <option value="">{{ __('Default') }}</option>
                        <option value="asc" @selected(request('sort_id') === 'asc')>{{ __('Ascending') }}</option>
                        <option value="desc" @selected(request('sort_id') === 'desc')>{{ __('Descending') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    {{ __('Clear') }}
                </a>
            </form>

            <x-modal name="create-user" :show="$errors->createUser->isNotEmpty()" focusable>
                    <form method="POST" action="{{ route('users.store') }}" class="rounded-2xl border border-neutral-200 bg-white p-6 text-neutral-800 shadow-sm dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100">
                        @csrf
                        <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Add New User') }}</h3>
                        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('Set a password or leave it blank to use the default password: password123') }}</p>
                        <div class="mt-6 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="new-name" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Name') }}</label>
                                <input id="new-name" name="name" value="{{ old('name') }}" required maxlength="255" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <x-input-error class="mt-2" :messages="$errors->createUser->get('name')" />
                            </div>
                            <div>
                                <label for="new-username" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Username') }}</label>
                                <input id="new-username" name="username" value="{{ old('username') }}" required maxlength="255" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <x-input-error class="mt-2" :messages="$errors->createUser->get('username')" />
                            </div>
                            <div>
                                <label for="new-role" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Role') }}</label>
                                <select id="new-role" name="role" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                    <option value="Staff" @selected(old('role', 'Staff') === 'Staff')>{{ __('Staff') }}</option>
                                    <option value="Admin" @selected(old('role') === 'Admin')>{{ __('Admin') }}</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->createUser->get('role')" />
                            </div>
                            <div>
                                <label for="new-password" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Password') }}</label>
                                <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="255" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <x-input-error class="mt-2" :messages="$errors->createUser->get('password')" />
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end gap-3">
                            <x-secondary-button x-on:click="$dispatch('close')" class="!border-neutral-300 !bg-white !text-neutral-700 hover:!bg-neutral-100 focus:!ring-emerald-600 dark:!border-neutral-700 dark:!bg-neutral-800 dark:!text-neutral-200 dark:hover:!bg-neutral-700 dark:focus:!ring-offset-neutral-900">{{ __('Cancel') }}</x-secondary-button>
                            <x-primary-button class="!bg-emerald-600 !text-white hover:!bg-emerald-700 focus:!ring-emerald-600 focus-visible:!ring-emerald-600 dark:focus:!ring-offset-neutral-900">{{ __('Create User') }}</x-primary-button>
                        </div>
                    </form>
            </x-modal>

            <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table id="users-table" class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Name') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Username') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Role') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($users as $user)
                                <tr data-user-id="{{ $user->id }}" class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $user->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">{{ $user->username }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">{{ $user->role }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'border-green-200 bg-green-50 text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300' : 'border-neutral-200 bg-neutral-100 text-neutral-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' }}">
                                            {{ $user->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <div x-data="{ editUserOpen: false }" class="flex flex-wrap items-center justify-end gap-2">
                                            <x-secondary-button type="button" @click="editUserOpen = true" class="!border-neutral-300 !bg-white !text-neutral-700 hover:!bg-neutral-100 focus:!ring-emerald-600 dark:!border-neutral-700 dark:!bg-neutral-800 dark:!text-neutral-200 dark:hover:!bg-neutral-700 dark:focus:!ring-offset-neutral-900">{{ __('Edit') }}</x-secondary-button>

                                            @if ($user->is_active && (int) $user->id !== (int) Auth::id())
                                                <form method="POST" action="{{ route('users.destroy', $user) }}" class="flex items-center">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" data-confirm-title="{{ __('Deactivate User?') }}" data-confirm-message="{{ __('Are you sure you want to deactivate this user?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="rounded-md bg-red-700 px-3 py-2 text-sm font-semibold text-white hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2">
                                                        {{ __('Deactivate') }}
                                                    </button>
                                                </form>
                                            @elseif (! $user->is_active)
                                                <form method="POST" action="{{ route('users.activate', $user) }}" class="flex items-center">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button" data-confirm-title="{{ __('Activate User?') }}" data-confirm-message="{{ __('Are you sure you want to activate this user?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                        {{ __('Activate') }}
                                                    </button>
                                                </form>
                                            @endif

                                            <div x-cloak x-show="editUserOpen" style="display: none;" x-on:keydown.escape.window="editUserOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 text-left">
                                                <div class="absolute inset-0 bg-neutral-950/70" @click="editUserOpen = false"></div>
                                                <div class="relative max-h-[calc(100vh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl border border-neutral-200 bg-white p-6 text-neutral-800 shadow-xl dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100" role="dialog" aria-modal="true" aria-labelledby="edit-user-title-{{ $user->id }}">
                                                    <h3 id="edit-user-title-{{ $user->id }}" class="mb-5 text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Edit User') }}</h3>
                                                    <form id="edit-user-form-{{ $user->id }}" method="POST" action="{{ route('users.update', $user) }}" class="space-y-4 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100">
                                                        @csrf
                                                        @method('PUT')
                                                        <div>
                                                            <label for="name-{{ $user->id }}" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Name') }}</label>
                                                            <input id="name-{{ $user->id }}" name="name" value="{{ $user->name }}" required maxlength="255" class="w-full rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                        </div>
                                                        <div>
                                                            <label for="username-{{ $user->id }}" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Username') }}</label>
                                                            <input id="username-{{ $user->id }}" name="username" value="{{ $user->username }}" required maxlength="255" class="w-full rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                        </div>
                                                        <div>
                                                            <label for="role-{{ $user->id }}" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Role') }}</label>
                                                            <select id="role-{{ $user->id }}" name="role" required class="w-full rounded-md border-neutral-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                                <option value="Staff" @selected($user->role === 'Staff')>{{ __('Staff') }}</option>
                                                                <option value="Admin" @selected($user->role === 'Admin')>{{ __('Admin') }}</option>
                                                            </select>
                                                        </div>
                                                    </form>
                                                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                        <form method="POST" action="{{ route('users.reset-password', $user) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <x-secondary-button type="button" data-confirm-title="{{ __('Reset Password?') }}" data-confirm-message="{{ __('Are you sure you want to reset this user\'s password?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="!border-neutral-300 !bg-white !text-neutral-700 hover:!bg-neutral-100 focus:!ring-emerald-600 dark:!border-neutral-700 dark:!bg-neutral-800 dark:!text-neutral-200 dark:hover:!bg-neutral-700 dark:focus:!ring-offset-neutral-900">{{ __('Reset Password') }}</x-secondary-button>
                                                        </form>
                                                        <div class="flex justify-end gap-3">
                                                            <x-secondary-button type="button" @click="editUserOpen = false" class="!border-neutral-300 !bg-white !text-neutral-700 hover:!bg-neutral-100 focus:!ring-emerald-600 dark:!border-neutral-700 dark:!bg-neutral-800 dark:!text-neutral-200 dark:hover:!bg-neutral-700 dark:focus:!ring-offset-neutral-900">{{ __('Cancel') }}</x-secondary-button>
                                                            <x-primary-button type="submit" form="edit-user-form-{{ $user->id }}" class="!bg-emerald-600 !text-white hover:!bg-emerald-700 focus:!ring-emerald-600 focus-visible:!ring-emerald-600 dark:focus:!ring-offset-neutral-900">{{ __('Save Changes') }}</x-primary-button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('No users found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <script>
        const userSearchInput = document.querySelector('#search-input');
        const userRows = document.querySelectorAll('#users-table tbody tr[data-user-id]');

        const filterUsers = () => {
            const searchText = userSearchInput.value.trim().toLowerCase();

            userRows.forEach((row) => {
                const searchableText = `${row.cells[0].textContent} ${row.cells[1].textContent} ${row.dataset.userId}`.toLowerCase();
                row.style.display = searchableText.includes(searchText) ? '' : 'none';
            });
        };

        userSearchInput.addEventListener('keyup', filterUsers);
        filterUsers();
    </script>
</x-app-layout>
