<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Customer Details') }}</h2>
            <div class="flex gap-2">
                <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    {{ __('Edit Customer') }}
                </a>
                <a href="{{ route('customers.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    {{ __('Back to Customers') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/70 dark:bg-green-950/60 dark:text-green-300">
                    {{ session('success') }}
                </div>
            @endif

            <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-start justify-between gap-6">
                    <div>
                        <h3 class="text-2xl font-semibold text-neutral-800 dark:text-neutral-100">{{ $customer->name }}</h3>
                        <p class="mt-2 text-sm tabular-nums text-neutral-600 dark:text-neutral-400">{{ $customer->contact }}</p>
                    </div>
                    @if ($customer->id_image_path)
                        <a href="{{ asset('storage/'.$customer->id_image_path) }}" target="_blank" rel="noopener noreferrer" class="shrink-0">
                            <img src="{{ asset('storage/'.$customer->id_image_path) }}" alt="{{ __('Customer ID image') }}" class="max-h-40 max-w-56 rounded-md border border-neutral-200 object-contain dark:border-neutral-700">
                        </a>
                    @endif
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-5 border-t border-neutral-200 pt-6 sm:grid-cols-2 dark:border-neutral-800">
                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('ID Type') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $customer->id_type ?: __('Not provided') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('ID Number') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $customer->id_number ?: __('Not provided') }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Notes') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-neutral-800 dark:text-neutral-100">{{ $customer->notes ?: __('No notes') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-neutral-200 px-6 py-5 dark:border-neutral-800">
                    <div>
                        <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Booking History') }}</h3>
                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __(':count total bookings', ['count' => $totalBookings]) }}</p>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Outstanding Balance') }}</div>
                        <div class="mt-1 text-xl font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($outstandingBalance, 2) }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Booking ID') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Car') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Start') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('End') }}</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">{{ __('Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($bookings as $booking)
                                @php
                                    $statusClass = match ($booking->status) {
                                        'Upcoming' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-900',
                                        'Ongoing' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
                                        'Overdue' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900',
                                        'Needs Attention' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900',
                                        'Finished' => 'bg-transparent text-green-700 border-green-400 dark:text-green-300 dark:border-green-700',
                                        'Cancelled' => 'bg-transparent text-neutral-600 border-neutral-400 dark:text-neutral-300 dark:border-neutral-600',
                                        default => 'bg-neutral-50 text-neutral-700 border-neutral-200 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700',
                                    };
                                @endphp
                                <tr class="odd:bg-white even:bg-neutral-50 dark:odd:bg-neutral-900 dark:even:bg-neutral-800/50">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                        <a href="{{ route('bookings.show', $booking) }}" class="text-emerald-700 hover:underline dark:text-emerald-300">#{{ $booking->id }}</a>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800 dark:text-neutral-100">
                                        {{ $booking->car->make }} {{ $booking->car->model }}
                                        <span class="text-neutral-500 dark:text-neutral-400">({{ $booking->car->plate_number }})</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ $booking->status }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($booking->outstanding_balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('No booking history found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
