<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl leading-tight text-neutral-800 dark:text-neutral-100">{{ __('Booking Details') }}</h2>
            <div class="flex flex-wrap justify-end gap-2">
                <a href="{{ route('bookings.pdf', $booking->id) }}" class="inline-flex items-center rounded bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                    {{ __('Export to PDF') }}
                </a>
                @if (! in_array($booking->status, ['Finished', 'Cancelled'], true))
                    <a href="{{ route('bookings.edit', $booking->id) }}" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                        {{ __('Edit Booking') }}
                    </a>
                @endif
                @if (in_array($booking->status, ['Upcoming', 'Ongoing', 'Overdue', 'Needs Attention'], true))
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                        @csrf
                        <button type="button" data-confirm-title="{{ __('Cancel Booking?') }}" data-confirm-message="{{ __('Are you sure you want to cancel this booking?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                            {{ __('Cancel Booking') }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('bookings.index') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800 dark:focus-visible:ring-offset-neutral-900">
                    {{ __('Back to Bookings') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/30 p-4 text-sm text-green-700 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/30 p-4 text-sm text-red-700 dark:text-red-200">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $startMileage = $startMileage ?? $booking->start_mileage;
                $returnMileage = $returnMileage ?? $booking->return_mileage;
                $statusBadgeClass = match ($booking->status) {
                    'Upcoming' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-900',
                    'Ongoing' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
                    'Overdue' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900',
                    'Needs Attention' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900',
                    'Finished' => 'bg-transparent text-green-700 border-green-400 dark:text-green-300 dark:border-green-700',
                    'Cancelled' => 'bg-transparent text-neutral-600 border-neutral-400 dark:text-neutral-300 dark:border-neutral-600',
                    default => 'border-neutral-200 bg-neutral-50 text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
                };
            @endphp

            <section class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Booking Summary') }}</h3>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-sm font-medium {{ $statusBadgeClass }}">
                        {{ $booking->status }}
                    </span>
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Customer Name') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                            @if ($booking->customer)
                                <a href="{{ route('customers.show', $booking->customer) }}" class="font-medium text-emerald-700 underline decoration-emerald-300 underline-offset-2 hover:text-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200">
                                    {{ $booking->customer->name }}
                                </a>
                            @else
                                {{ $booking->customer_name }}
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Contact') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->customer_contact }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Car') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                            {{ $booking->car->make }} {{ $booking->car->model }} <span class="text-neutral-500 dark:text-neutral-400">({{ $booking->car->plate_number }})</span>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Start Date and Time') }}</dt>
                        <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('End Date and Time') }}</dt>
                        <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Destination Type') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->destination_type }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Rate Type') }}</dt>
                        <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->rate_type }}</dd>
                    </div>

                    @if ($booking->destination_type === 'Other')
                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Destination Description') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->destination ?: __('Not provided') }}</dd>
                        </div>
                    @endif
                </dl>

                <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-neutral-200 pt-5 sm:grid-cols-3 dark:border-neutral-700">
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Total Charge') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($totalCharge, 2) }}</dd>
                    </div>
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Amount Paid') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($amountPaid, 2) }}</dd>
                    </div>
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Balance') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($balance, 2) }}</dd>
                    </div>
                </dl>
            </section>

            <details class="mt-4 rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <summary class="cursor-pointer rounded-2xl px-6 py-4 font-semibold text-neutral-800 marker:text-emerald-600 hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-neutral-100 dark:hover:bg-neutral-800/60">
                    {{ __('View Full Details') }}
                </summary>
                <div class="border-t border-neutral-200 p-6 sm:p-8 dark:border-neutral-800">
                    <dl class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('ID Type') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->id_type ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('ID Number') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->id_number ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('ID Image') }}</dt>
                            <dd class="mt-1">
                                @if ($booking->id_image_path)
                                    <a href="{{ asset('storage/'.$booking->id_image_path) }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                                        <img src="{{ asset('storage/'.$booking->id_image_path) }}" alt="{{ __('Customer ID image') }}" class="max-h-40 max-w-56 rounded-md border border-neutral-200 object-contain dark:border-neutral-700">
                                    </a>
                                @else
                                    <span class="text-sm text-neutral-800 dark:text-neutral-100">{{ __('Not provided') }}</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Agreement Signed') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                                @if ($booking->agreement_signed)
                                    {{ __('Signed') }}
                                    @if ($booking->signed_at)
                                        {{ __('on :date', ['date' => \Carbon\Carbon::parse($booking->signed_at)->format('M j, Y g:i A')]) }}
                                    @endif
                                    {{ __('by :name', ['name' => $booking->signer?->name ?? __('Unknown')]) }}
                                @else
                                    {{ __('Not signed') }}
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Destination Acknowledged') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                                {{ $booking->destination_acknowledged ? __('Acknowledged') : __('Not acknowledged') }}
                            </dd>
                        </div>

                        @if ($booking->waived_reason)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Late Fee Waiver Reason') }}</dt>
                                <dd class="mt-1 whitespace-pre-line break-words text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->waived_reason }}</dd>
                            </div>
                        @endif

                        @if ($booking->return_fuel_level)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Fuel Level') }}</dt>
                                <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->return_fuel_level }}</dd>
                            </div>
                        @endif

                        @if ($booking->return_cleanliness)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Cleanliness') }}</dt>
                                <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->return_cleanliness }}</dd>
                            </div>
                        @endif

                        @if ($booking->return_damage_notes)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Damage Notes') }}</dt>
                                <dd class="mt-1 whitespace-pre-line break-words text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->return_damage_notes }}</dd>
                            </div>
                        @endif

                        @if ($startMileage !== null && $returnMileage !== null)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Start Mileage') }}</dt>
                                <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ number_format((int) $startMileage) }} km</dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Return Mileage') }}</dt>
                                <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ number_format((int) $returnMileage) }} km</dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Distance Traveled') }}</dt>
                                <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ number_format((int) $returnMileage - (int) $startMileage) }} km</dd>
                            </div>
                        @endif

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Return Condition / Notes') }}</dt>
                            <dd class="mt-1 whitespace-pre-line break-words text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->return_condition ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Actual Return Time') }}</dt>
                            <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">
                                {{ $booking->actual_return_datetime ? \Carbon\Carbon::parse($booking->actual_return_datetime)->format('M j, Y g:i A') : __('Not returned') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Booking Type') }}</dt>
                            <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->rental_type }}</dd>
                        </div>

                        @if ($booking->driver_name)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Driver Name') }}</dt>
                                <dd class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $booking->driver_name }}</dd>
                            </div>
                        @endif

                        <div>
                            <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Base Rate') }}</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format((float) $booking->base_rate, 2) }}</dd>
                        </div>

                        @if ($booking->custom_rate !== null)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">
                                    {{ $booking->rate_type === 'Fixed' ? __('Fixed Rate') : __('Rate per 12-Hour Bracket') }}
                                </dt>
                                <dd class="mt-1 text-sm font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format((float) $booking->custom_rate, 2) }}</dd>
                            </div>
                        @endif

                        @if ($booking->created_at)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Created At') }}</dt>
                                <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ $booking->created_at->format('M j, Y g:i A') }}</dd>
                            </div>
                        @endif

                        @if ($booking->updated_at)
                            <div>
                                <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Last Updated') }}</dt>
                                <dd class="mt-1 text-sm tabular-nums text-neutral-800 dark:text-neutral-100">{{ $booking->updated_at->format('M j, Y g:i A') }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </details>

            <section class="mt-6 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Payments') }}</h3>

                <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Total Charge') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($totalCharge, 2) }}</dd>
                    </div>
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Amount Paid') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($amountPaid, 2) }}</dd>
                    </div>
                    <div class="rounded-lg bg-neutral-50 p-4 dark:bg-neutral-800/60">
                        <dt class="text-sm font-medium text-neutral-600 dark:text-neutral-400">{{ __('Balance') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format($balance, 2) }}</dd>
                    </div>
                </dl>

                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Amount') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Method') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Reference No.') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Paid At') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-400">{{ __('Recorded By') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($booking->payments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm font-medium tabular-nums text-neutral-800 dark:text-neutral-100">PHP {{ number_format((float) $payment->amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-neutral-700 dark:text-neutral-200">{{ $payment->method }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-neutral-700 dark:text-neutral-200">{{ $payment->reference_no ?: __('Not provided') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-neutral-700 dark:text-neutral-200">{{ \Carbon\Carbon::parse($payment->paid_at)->format('M j, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-neutral-700 dark:text-neutral-200">{{ $payment->recorder?->name ?? __('Deleted user') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('No payments recorded yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($booking->status === 'Cancelled')
                    <p class="mt-6 border-t border-neutral-200 pt-5 text-sm text-neutral-600 dark:border-neutral-800 dark:text-neutral-400">{{ __('Payments are not accepted for cancelled bookings.') }}</p>
                @elseif ($balance > 0)
                    <form method="POST" action="{{ route('payments.store', $booking) }}" class="mt-6 space-y-5 border-t border-neutral-200 pt-6 dark:border-neutral-800">
                        @csrf
                        <h4 class="font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Record a Payment') }}</h4>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="amount" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Amount') }}</label>
                                <input id="amount" name="amount" type="number" min="0.01" max="{{ min($balance, 999999.99) }}" step="0.01" value="{{ old('amount') }}" required class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                @if ($amountPaid <= 0)
                                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Minimum first payment: 20% of Total Charge') }}</p>
                                @endif
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                            </div>

                            <div>
                                <label for="method" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Payment Method') }}</label>
                                <select id="method" name="method" required class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                    <option value="">{{ __('Select payment method') }}</option>
                                    @foreach (['Cash', 'Bank Transfer', 'GCash'] as $method)
                                        <option value="{{ $method }}" @selected(old('method') === $method)>{{ __($method) }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('method')" class="mt-2" />
                            </div>

                            <div>
                                <label for="reference_no" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Reference No. (Optional)') }}</label>
                                <input id="reference_no" name="reference_no" type="text" maxlength="255" value="{{ old('reference_no') }}" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <x-input-error :messages="$errors->get('reference_no')" class="mt-2" />
                            </div>

                            <div>
                                <label for="paid_at" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('Paid At') }}</label>
                                <input id="paid_at" name="paid_at" type="datetime-local" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" required class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                <x-input-error :messages="$errors->get('paid_at')" class="mt-2" />
                            </div>
                        </div>

                        <button type="button" data-confirm-title="{{ __('Record Payment?') }}" data-confirm-message="{{ __('Are you sure you want to record this payment?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="rounded-md bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                            {{ __('Record Payment') }}
                        </button>
                    </form>
                @else
                    <p class="mt-6 border-t border-neutral-200 pt-5 text-sm font-medium text-green-700 dark:border-neutral-800 dark:text-green-300">{{ __('This booking is paid in full.') }}</p>
                @endif
            </section>

            @if (in_array($booking->status, ['Overdue', 'Finished'], true) && $booking->extra_charge_computed !== null)
                <section class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 shadow-sm dark:border-red-900/70 dark:bg-red-950/60">
                    <h3 class="text-lg font-semibold text-red-900 dark:text-red-100">{{ __('Late Fee') }}</h3>
                    <p class="mt-2 text-sm text-red-800 dark:text-red-200">
                        {{ __('Calculated from the 12-hour or 24-hour rate bracket, rounded up per late hour.') }}
                    </p>
                    <p class="mt-2 text-2xl font-bold text-red-900 dark:text-red-100">
                        PHP {{ number_format((float) $booking->extra_charge_computed, 2) }}
                    </p>

                    @if ($booking->is_waived)
                        <p class="mt-3 font-semibold text-green-700 dark:text-green-200">{{ __('This fee has been waived.') }}</p>
                    @endif
                </section>
            @endif

            @if (
                in_array($booking->status, ['Upcoming', 'Ongoing', 'Overdue'], true)
                || (in_array($booking->status, ['Overdue', 'Finished'], true) && ! $booking->is_waived && (float) ($booking->extra_charge_computed ?? 0) > 0)
            )
                <section class="mt-6 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8 dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Actions') }}</h3>
                    <div class="mt-5 space-y-5">
                        @if ($booking->status === 'Upcoming')
                            <form method="POST" action="{{ route('bookings.start', $booking) }}">
                                @csrf
                                <button type="button" data-confirm-title="{{ __('Start Booking?') }}" data-confirm-message="{{ __('Are you sure you want to start this booking?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                    {{ __('Start Booking') }}
                                </button>
                            </form>
                        @endif

                        @if (in_array($booking->status, ['Ongoing', 'Overdue'], true))
                            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-5 dark:border-neutral-700 dark:bg-neutral-800/50">
                                <h4 class="text-base font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Extend Booking') }}</h4>
                                <form method="POST" action="{{ route('bookings.extend', $booking) }}" class="mt-4 space-y-4">
                                    @csrf
                                    <div>
                                        <label for="new_end_datetime" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                            {{ __('New End Date and Time') }}
                                        </label>
                                        <input
                                            id="new_end_datetime"
                                            name="new_end_datetime"
                                            type="datetime-local"
                                            min="{{ \Carbon\Carbon::parse($booking->end_datetime)->format('Y-m-d\TH:i') }}"
                                            value="{{ old('new_end_datetime') }}"
                                            required
                                            class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                                        >
                                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Longer bookings repeat the 12–24-hour rate for each full day, then charge the matching rate for any remaining time.') }}</p>
                                    </div>
                                    <button type="button" data-confirm-title="{{ __('Extend Booking?') }}" data-confirm-message="{{ __('Are you sure you want to extend this booking?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                        {{ __('Save Extension') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if (in_array($booking->status, ['Ongoing', 'Overdue'], true))
                            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-5 dark:border-neutral-700 dark:bg-neutral-800/50">
                                <h4 class="text-base font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Finish / Return Car') }}</h4>
                                <p class="mt-3 text-sm text-neutral-600 dark:text-neutral-400">
                                    {{ __('Select the actual time the customer returned the car.') }}
                                </p>
                                <form method="POST" action="{{ route('bookings.finish', $booking) }}" class="mt-4 space-y-4" x-data="{ carStatus: @js(old('car_status', '')) }">
                                    @csrf
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <label for="actual_return_datetime" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Actual Return Time') }}
                                            </label>
                                            <input id="actual_return_datetime" name="actual_return_datetime" type="datetime-local" value="{{ old('actual_return_datetime', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                        </div>

                                        <div>
                                            <label for="return_mileage" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Return Mileage (km)') }}
                                            </label>
                                            <input id="return_mileage" name="return_mileage" type="number" min="0" step="1" value="{{ old('return_mileage', $booking->return_mileage) }}" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                            <x-input-error :messages="$errors->get('return_mileage')" class="mt-2" />
                                        </div>

                                        <div>
                                            <label for="return_fuel_level" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Fuel Level') }}
                                            </label>
                                            <select id="return_fuel_level" name="return_fuel_level" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select fuel level') }}</option>
                                                @foreach (['Full', '3/4', '1/2', '1/4', 'Empty'] as $fuelLevel)
                                                    <option value="{{ $fuelLevel }}" @selected(old('return_fuel_level', $booking->return_fuel_level) === $fuelLevel)>{{ $fuelLevel }}</option>
                                                @endforeach
                                            </select>
                                            <x-input-error :messages="$errors->get('return_fuel_level')" class="mt-2" />
                                        </div>

                                        <div>
                                            <label for="return_cleanliness" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Cleanliness') }}
                                            </label>
                                            <select id="return_cleanliness" name="return_cleanliness" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select cleanliness') }}</option>
                                                @foreach (['Clean', 'Needs Wash', 'Dirty'] as $cleanliness)
                                                    <option value="{{ $cleanliness }}" @selected(old('return_cleanliness', $booking->return_cleanliness) === $cleanliness)>{{ __($cleanliness) }}</option>
                                                @endforeach
                                            </select>
                                            <x-input-error :messages="$errors->get('return_cleanliness')" class="mt-2" />
                                        </div>

                                        <div>
                                            <label for="return_condition" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Return Condition / Notes') }}
                                            </label>
                                            <textarea id="return_condition" name="return_condition" rows="3" maxlength="500" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ old('return_condition', $booking->return_condition) }}</textarea>
                                            <x-input-error :messages="$errors->get('return_condition')" class="mt-2" />
                                        </div>

                                        <div>
                                            <label for="return_damage_notes" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Damage Notes') }}
                                            </label>
                                            <textarea id="return_damage_notes" name="return_damage_notes" rows="3" maxlength="1000" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ old('return_damage_notes', $booking->return_damage_notes) }}</textarea>
                                            <x-input-error :messages="$errors->get('return_damage_notes')" class="mt-2" />
                                        </div>

                                        <div>
                                            <label for="car_status" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Car Status After Return') }}
                                            </label>
                                            <select id="car_status" name="car_status" x-model="carStatus" required class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select status') }}</option>
                                                <option value="Available">{{ __('Available') }}</option>
                                                <option value="Unavailable">{{ __('Unavailable') }}</option>
                                            </select>
                                        </div>

                                        <div x-show="carStatus === 'Unavailable'" style="display: none;">
                                            <label for="unavailable_reason" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                                {{ __('Unavailable Reason') }}
                                            </label>
                                            <select id="unavailable_reason" name="unavailable_reason" x-bind:disabled="carStatus !== 'Unavailable'" x-bind:required="carStatus === 'Unavailable'" class="w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                                <option value="">{{ __('Select reason if unavailable') }}</option>
                                                <option value="Maintenance" @selected(old('unavailable_reason') === 'Maintenance')>{{ __('Maintenance') }}</option>
                                                <option value="Personal Use" @selected(old('unavailable_reason') === 'Personal Use')>{{ __('Personal Use') }}</option>
                                            </select>
                                            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('Required when the car is unavailable.') }}</p>
                                        </div>
                                    </div>

                                    <button type="button" data-confirm-title="{{ __('Finish / Return Car?') }}" data-confirm-message="{{ __('Are you sure you want to finish and return this car?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                                        {{ __('Confirm Car Return') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if (in_array($booking->status, ['Overdue', 'Finished'], true) && ! $booking->is_waived && (float) ($booking->extra_charge_computed ?? 0) > 0)
                            <form method="POST" action="{{ route('bookings.waive', $booking) }}">
                                @csrf
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                    <div class="w-full sm:max-w-md">
                                        <label for="waived_reason" class="block text-sm font-medium text-neutral-700 dark:text-neutral-200">{{ __('Waiver Reason (optional)') }}</label>
                                        <input id="waived_reason" name="waived_reason" type="text" maxlength="255" value="{{ old('waived_reason') }}" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                                        @error('waived_reason')
                                            <p class="mt-1 text-sm text-red-600 dark:text-red-300">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <button type="button" data-confirm-title="{{ __('Waive Fee?') }}" data-confirm-message="{{ __('Are you sure you want to waive this fee?') }}" @click="openConfirm({ title: $el.dataset.confirmTitle, message: $el.dataset.confirmMessage, onConfirm: () => $el.form.requestSubmit() })" class="inline-flex items-center rounded bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800">
                                        {{ __('Waive Fee') }}
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
