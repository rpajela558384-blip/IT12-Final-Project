<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Edit Customer') }}</h2>
            <a href="{{ route('customers.show', $customer) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200">{{ __('Back to Customer') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                @if ($errors->any())
                    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/70 dark:bg-red-950/60 dark:text-red-300">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('customers.update', $customer) }}" enctype="multipart/form-data" class="space-y-6 [&_label]:text-neutral-700 dark:[&_label]:text-neutral-300 [&_input]:!border-neutral-300 [&_input]:!bg-white [&_input]:!text-neutral-800 [&_input:focus]:!border-emerald-600 [&_input:focus]:!ring-emerald-600 [&_select]:!border-neutral-300 [&_select]:!bg-white [&_select]:!text-neutral-800 [&_select:focus]:!border-emerald-600 [&_select:focus]:!ring-emerald-600 [&_textarea]:!border-neutral-300 [&_textarea]:!bg-white [&_textarea]:!text-neutral-800 [&_textarea:focus]:!border-emerald-600 [&_textarea:focus]:!ring-emerald-600 dark:[&_input]:!border-neutral-700 dark:[&_input]:!bg-neutral-800 dark:[&_input]:!text-neutral-100 dark:[&_select]:!border-neutral-700 dark:[&_select]:!bg-neutral-800 dark:[&_select]:!text-neutral-100 dark:[&_textarea]:!border-neutral-700 dark:[&_textarea]:!bg-neutral-800 dark:[&_textarea]:!text-neutral-100">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="mb-1 block text-sm font-medium">{{ __('Name') }}</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required maxlength="255" class="w-full rounded-md shadow-sm">
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="contact" class="mb-1 block text-sm font-medium">{{ __('Contact') }}</label>
                        <input id="contact" name="contact" type="tel" value="{{ old('contact', $customer->contact) }}" placeholder="09XXXXXXXXX" required class="w-full rounded-md shadow-sm">
                        <x-input-error :messages="$errors->get('contact')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="id_type" class="mb-1 block text-sm font-medium">{{ __('ID Type') }}</label>
                            <select id="id_type" name="id_type" class="w-full rounded-md shadow-sm">
                                <option value="">{{ __('Select ID type') }}</option>
                                @foreach (['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other'] as $idType)
                                    <option value="{{ $idType }}" @selected(old('id_type', $customer->id_type) === $idType)>{{ __($idType) }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('id_type')" class="mt-2" />
                        </div>

                        <div>
                            <label for="id_number" class="mb-1 block text-sm font-medium">{{ __('ID Number') }}</label>
                            <input id="id_number" name="id_number" type="text" value="{{ old('id_number', $customer->id_number) }}" maxlength="255" class="w-full rounded-md shadow-sm">
                            <x-input-error :messages="$errors->get('id_number')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <label for="id_image" class="mb-1 block text-sm font-medium">{{ __('ID Image') }}</label>
                        @if ($customer->id_image_path)
                            <div class="mb-3">
                                <a href="{{ asset('storage/'.$customer->id_image_path) }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                                    <img src="{{ asset('storage/'.$customer->id_image_path) }}" alt="{{ __('Customer ID image') }}" class="max-h-40 max-w-56 rounded-md border border-neutral-200 object-contain dark:border-neutral-700">
                                </a>
                            </div>
                        @endif
                        <input id="id_image" name="id_image" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="w-full rounded-md border border-neutral-300 bg-white text-sm text-neutral-800 file:mr-4 file:rounded-md file:border-0 file:bg-neutral-100 file:px-4 file:py-2 file:font-semibold file:text-neutral-700 hover:file:bg-neutral-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 dark:file:bg-neutral-700 dark:file:text-neutral-100 dark:hover:file:bg-neutral-600">
                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Optional. Leave empty to keep the current image. JPG or PNG, up to 2 MB.') }}</p>
                        <x-input-error :messages="$errors->get('id_image')" class="mt-2" />
                    </div>

                    <div>
                        <label for="notes" class="mb-1 block text-sm font-medium">{{ __('Notes') }}</label>
                        <textarea id="notes" name="notes" rows="4" class="w-full rounded-md shadow-sm">{{ old('notes', $customer->notes) }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('customers.show', $customer) }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            {{ __('Save Changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
