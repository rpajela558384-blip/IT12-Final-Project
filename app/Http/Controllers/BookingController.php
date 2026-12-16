<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarRate;
use App\Models\Customer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const UNEDITABLE_STATUSES = ['Finished', 'Cancelled'];

    public function index(Request $request): View
    {
        $bookingsQuery = Booking::with('car');

        $status = $request->query('status');
        if (in_array($status, ['Upcoming', 'Ongoing', 'Overdue', 'Finished', 'Cancelled', 'Needs Attention'], true)) {
            $bookingsQuery->where('status', $status);
        }

        if ($request->filled('date_from')) {
            $bookingsQuery->whereDate('start_datetime', '>=', $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $bookingsQuery->whereDate('start_datetime', '<=', $request->query('date_to'));
        }

        $sortId = strtolower((string) $request->query('sort_id', ''));
        if (in_array($sortId, ['asc', 'desc'], true)) {
            $bookingsQuery->orderBy('id', $sortId);
        } else {
            $bookingsQuery->orderByRaw("CASE status
                WHEN 'Needs Attention' THEN 0
                WHEN 'Overdue' THEN 1
                WHEN 'Ongoing' THEN 2
                WHEN 'Upcoming' THEN 3
                WHEN 'Finished' THEN 4
                WHEN 'Cancelled' THEN 5
                ELSE 6
            END")
                ->orderByDesc('start_datetime');
        }

        $bookings = $bookingsQuery->get();

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request): View
    {
        $cars = Car::query()
            ->where('status', 'Available')
            ->where('is_disabled', false)
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        $selectedCustomerId = $request->session()->getOldInput('customer_id');
        $selectedCustomer = $selectedCustomerId ? Customer::query()->find($selectedCustomerId) : null;
        $selectedCustomerData = $selectedCustomer
            ? $this->customerLookupData($selectedCustomer)
            : null;

        return view('bookings.create', compact('cars', 'selectedCustomerData'));
    }

    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'car_id' => ['required', 'integer', Rule::exists('cars', 'id')],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao', 'Other'])],
            'rate_type' => [
                'required',
                Rule::in($request->input('destination_type') === 'Other' ? ['Fixed', 'Bracketed'] : ['Standard']),
            ],
            'custom_rate' => ['nullable', 'required_if:destination_type,Other', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        $car = Car::query()->findOrFail($validated['car_id']);
        $start = Carbon::parse($validated['start_datetime']);
        $end = Carbon::parse($validated['end_datetime']);
        $totalHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
        $carName = trim($car->make.' '.$car->model);

        if ($validated['destination_type'] === 'Other') {
            $customRate = (float) $validated['custom_rate'];

            if ($validated['rate_type'] === 'Fixed') {
                $total = $customRate;
                $breakdown = sprintf(
                    '%s · Other · Fixed rate %s',
                    $carName,
                    '₱'.number_format($total, 2, '.', ','),
                );
                $message = __('Fixed rate of PHP :amount.', [
                    'amount' => number_format($total, 2, '.', ','),
                ]);
            } else {
                $calculation = $this->calculateBracketedRate(
                    $totalHours,
                    fn (string $bracket): float => $customRate,
                );
                $total = $calculation['total'];
                $breakdown = sprintf(
                    '%s · Other · %s = %s',
                    $carName,
                    $calculation['expression'],
                    '₱'.number_format($total, 2, '.', ','),
                );
                $message = __('Bracketed rate calculation: :calculation = PHP :total.', [
                    'calculation' => $calculation['expression'],
                    'total' => number_format($total, 2, '.', ','),
                ]);
            }
        } else {
            $calculation = $this->calculateBracketedRate(
                $totalHours,
                fn (string $bracket): float => $this->configuredRate(
                    $car,
                    $validated['destination_type'],
                    $bracket,
                    'destination_type',
                ),
            );
            $total = $calculation['total'];
            $breakdown = sprintf(
                '%s · %s · %s = %s',
                $carName,
                $validated['destination_type'],
                $calculation['expression'],
                '₱'.number_format($total, 2, '.', ','),
            );
            $message = __('Standard rate calculation: :calculation = PHP :total.', [
                'calculation' => $calculation['expression'],
                'total' => number_format($total, 2, '.', ','),
            ]);
        }

        return response()->json([
            'total' => round($total, 2),
            'breakdown' => $breakdown,
            'message' => $message,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));

        if ($search === '') {
            return response()->json([]);
        }

        $customers = Customer::query()
            ->where(function (EloquentBuilder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('contact', 'like', '%'.$search.'%')
                    ->orWhere('id_number', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json(
            $customers->map(fn (Customer $customer): array => $this->customerLookupData($customer))->values(),
        );
    }

    public function edit(Booking $booking): View
    {
        $this->ensureBookingIsEditable($booking);
        $booking->load('car', 'customer');
        $cars = Car::query()
            ->where(function (EloquentBuilder $query) use ($booking): void {
                $query->where(function (EloquentBuilder $query): void {
                    $query->where('is_disabled', false)
                        ->where('status', 'Available');
                })
                    ->orWhere('id', $booking->car_id);
            })
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        $selectedCustomerId = old('customer_id', $booking->customer_id);
        $selectedCustomer = $selectedCustomerId ? Customer::query()->find($selectedCustomerId) : null;
        $selectedCustomerData = $selectedCustomer
            ? $this->customerLookupData($selectedCustomer)
            : null;

        return view('bookings.edit', compact('booking', 'cars', 'selectedCustomerData'));
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureBookingIsEditable($booking);

        $validated = $request->validate([
            'car_id' => [
                'required',
                'integer',
                Rule::exists('cars', 'id')->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => $query
                        ->where('is_disabled', false)
                        ->where('status', 'Available'))
                    ->orWhere('id', $booking->car_id)),
            ],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => $request->filled('customer_id')
                ? ['nullable']
                : ['required', 'string', 'max:255'],
            'customer_contact' => $request->filled('customer_id')
                ? ['nullable']
                : ['required', 'regex:/^09[0-9]{9}$/'],
            'destination' => ['nullable', 'required_if:destination_type,Other', 'string'],
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao', 'Other'])],
            'rate_type' => [
                'required',
                Rule::in($request->input('destination_type') === 'Other' ? ['Fixed', 'Bracketed'] : ['Standard']),
            ],
            'custom_rate' => ['nullable', 'required_if:destination_type,Other', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'start_mileage' => ['nullable', 'integer', 'min:0'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => [
                'bail',
                'required',
                'date',
                'after:start_datetime',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $startDateTime = $request->input('start_datetime');
                    if (! is_string($startDateTime) || ! is_string($value)) {
                        return;
                    }

                    $startTimestamp = strtotime($startDateTime);
                    $endTimestamp = strtotime($value);
                    if (
                        $startTimestamp !== false
                        && $endTimestamp !== false
                        && $endTimestamp < $startTimestamp + (12 * 60 * 60)
                    ) {
                        $fail('The minimum rental duration is 12 hours.');
                    }
                },
            ],
            'rental_type' => ['required', Rule::in(['Self-Drive', 'With Driver'])],
            'driver_name' => ['nullable', 'required_if:rental_type,With Driver', 'string', 'max:255'],
            'id_type' => ['nullable', Rule::in(['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other'])],
            'id_number' => ['nullable', 'string', 'max:100'],
            'id_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'agreement_signed' => ['nullable', 'boolean'],
            'destination_acknowledged' => ['nullable', 'boolean'],
            'previous_car_status' => [
                Rule::requiredIf(fn (): bool => (int) $request->input('car_id') !== (int) $booking->car_id),
                Rule::in(['Available', 'Unavailable']),
            ],
            'previous_car_unavailable_reason' => [
                'nullable',
                'required_if:previous_car_status,Unavailable',
                Rule::in(['Maintenance', 'Personal Use']),
            ],
        ]);
        $validated['destination'] = $validated['destination_type'] === 'Other' ? ($validated['destination'] ?? null) : null;
        $validated['custom_rate'] = $validated['destination_type'] === 'Other' ? ($validated['custom_rate'] ?? null) : null;
        $validated['driver_name'] = $validated['driver_name'] ?? null;
        $validated['agreement_signed'] = $request->boolean('agreement_signed');
        $validated['destination_acknowledged'] = $request->boolean('destination_acknowledged');
        unset($validated['id_image']);
        $idImagePath = $request->hasFile('id_image')
            ? $request->file('id_image')->store('ids', 'public')
            : null;

        $start = Carbon::parse($validated['start_datetime']);
        $end = Carbon::parse($validated['end_datetime']);
        $totalHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

        DB::transaction(function () use ($booking, $validated, $start, $end, $totalHours, $idImagePath): void {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);
            $this->ensureBookingIsEditable($booking);
            $oldCar = Car::query()
                ->lockForUpdate()
                ->findOrFail($booking->car_id);
            $newCar = Car::query()
                ->lockForUpdate()
                ->find($validated['car_id']);

            $carChanged = ! $newCar || (int) $newCar->id !== (int) $oldCar->id;
            if (! $newCar || ($carChanged && ($newCar->is_disabled || $newCar->status !== 'Available'))) {
                throw ValidationException::withMessages([
                    'car_id' => __('The selected car is no longer available.'),
                ]);
            }

            if ($carChanged && ! isset($validated['previous_car_status'])) {
                throw ValidationException::withMessages([
                    'previous_car_status' => __('Choose the previous car status before changing cars.'),
                ]);
            }

            $hasConflict = Booking::query()
                ->where('car_id', $newCar->id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                ->where('start_datetime', '<', $end->copy()->addHours(2))
                ->where('end_datetime', '>', $start->copy()->subHours(2))
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'start_datetime' => __('This car is already booked during that time or within the 2-hour turnaround period.'),
                ]);
            }

            $this->ensureNoUnavailabilityOverlap($newCar, $start, $end);
            $customer = $this->resolveBookingCustomer($validated, $idImagePath, $booking->id_image_path);
            $oldCustomerId = $booking->customer_id;
            $oldIdType = $booking->id_type;
            $oldIdNumber = $booking->id_number;
            $oldIdImagePath = $booking->id_image_path;

            $rateInputsChanged = $carChanged
                || $validated['destination'] !== $booking->destination
                || $validated['destination_type'] !== $booking->destination_type
                || $validated['rate_type'] !== $booking->rate_type
                || ($validated['custom_rate'] === null ? null : (float) $validated['custom_rate'])
                    !== ($booking->custom_rate === null ? null : (float) $booking->custom_rate)
                || ! $start->equalTo(Carbon::parse($booking->start_datetime))
                || ! $end->equalTo(Carbon::parse($booking->end_datetime));

            if ($validated['destination_type'] === 'Other') {
                $customRate = $validated['custom_rate'];
                $rateType = $validated['rate_type'];
                $baseRate = $rateType === 'Fixed'
                    ? (float) $customRate
                    : $this->calculateBracketedRate(
                        $totalHours,
                        fn (string $bracket): float => (float) $customRate,
                    )['total'];
            } else {
                $baseRate = $rateInputsChanged
                    ? $this->calculateBaseRate(
                        $newCar,
                        $validated['destination_type'],
                        $totalHours,
                    )
                    : $booking->base_rate;
                $customRate = null;
                $rateType = 'Standard';
            }

            if ($carChanged) {
                if (
                    $validated['previous_car_status'] === 'Unavailable'
                    && Booking::query()
                        ->where('car_id', $oldCar->id)
                        ->where('id', '!=', $booking->id)
                        ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'previous_car_status' => __('A car with active bookings cannot be marked unavailable.'),
                    ]);
                }

                $oldCar->update([
                    'status' => $validated['previous_car_status'],
                    'unavailable_reason' => $validated['previous_car_status'] === 'Unavailable'
                        ? $validated['previous_car_unavailable_reason']
                        : null,
                ]);
            }

            $oldStart = Carbon::parse($booking->start_datetime);
            $oldEnd = Carbon::parse($booking->end_datetime);
            $oldBaseRate = (float) $booking->base_rate;
            $oldCustomerName = $booking->customer_name;
            $oldCustomerContact = $booking->customer_contact;
            $oldDestination = $booking->destination;
            $oldDestinationType = $booking->destination_type;
            $oldRateType = $booking->rate_type;
            $oldCustomRate = $booking->custom_rate === null ? null : (float) $booking->custom_rate;
            $oldRentalType = $booking->rental_type;

            $bookingFields = [
                'car_id' => $newCar->id,
                'customer_id' => $customer->id,
                'customer_name' => $validated['customer_name'],
                'customer_contact' => $validated['customer_contact'],
                'destination' => $validated['destination'],
                'destination_type' => $validated['destination_type'],
                'rate_type' => $rateType,
                'custom_rate' => $customRate,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'start_mileage' => $validated['start_mileage'] ?? null,
                'rental_type' => $validated['rental_type'],
                'driver_name' => $validated['rental_type'] === 'With Driver'
                    ? $validated['driver_name']
                    : null,
                'base_rate' => $baseRate,
                'id_type' => $validated['id_type'],
                'id_number' => $validated['id_number'],
                'id_image_path' => $validated['id_image_path'],
                'agreement_signed' => $validated['agreement_signed'],
                'destination_acknowledged' => $validated['destination_acknowledged'],
            ];
            if ($validated['agreement_signed'] && (! $booking->agreement_signed || $booking->signed_at === null)) {
                $bookingFields['signed_at'] = now();
                $bookingFields['signed_by'] = Auth::id();
            }
            $booking->update($bookingFields);

            if ((int) ($oldCustomerId ?? 0) !== (int) $customer->id) {
                $previousCustomer = $oldCustomerId ? 'customer #'.$oldCustomerId : 'no linked customer';
                $this->recordBookingAudit(
                    $booking,
                    'Changed Booking Customer',
                    sprintf(
                        'Changed the customer link for booking #%d from %s to %s (Customer #%d).',
                        $booking->id,
                        $previousCustomer,
                        $customer->name,
                        $customer->id,
                    ),
                );
            }

            $identityChanges = [];
            if ($oldIdType !== $booking->id_type) {
                $identityChanges[] = 'ID type';
            }
            if ($oldIdNumber !== $booking->id_number) {
                $identityChanges[] = 'ID number';
            }
            if ($oldIdImagePath !== $booking->id_image_path) {
                $identityChanges[] = 'ID image';
            }
            if ($identityChanges !== []) {
                $this->recordBookingAudit(
                    $booking,
                    'Updated Booking ID Details',
                    sprintf(
                        'Updated ID details for booking #%d (%s).',
                        $booking->id,
                        implode(', ', $identityChanges),
                    ),
                );
            }

            // FORCE STATUS RESET: If the booking was stuck in Needs Attention, move it back to Upcoming
            if ($booking->status === 'Needs Attention') {
                $booking->status = 'Upcoming';
                $booking->save();
            }

            $changes = [];
            if ($carChanged) {
                $changes[] = sprintf('the car changed from %s to %s', $this->describeCar($oldCar), $this->describeCar($newCar));
                $changes[] = sprintf('the previous car status was set to %s', $validated['previous_car_status']);
            }
            if (! $start->equalTo($oldStart) || ! $end->equalTo($oldEnd)) {
                $changes[] = sprintf(
                    'the booking period changed from %s to %s, ending at %s',
                    $oldStart->format('M j, Y g:i A'),
                    $start->format('M j, Y g:i A'),
                    $end->format('M j, Y g:i A'),
                );
            }
            if ($oldCustomerName !== $validated['customer_name']) {
                $changes[] = sprintf('the customer name changed from %s to %s', $oldCustomerName, $validated['customer_name']);
            }
            if ($oldCustomerContact !== $validated['customer_contact']) {
                $changes[] = 'the customer contact details were updated';
            }
            if ($oldDestination !== $validated['destination'] || $oldDestinationType !== $validated['destination_type']) {
                $changes[] = 'the destination details were updated';
            }
            $newCustomRate = $customRate === null ? null : (float) $customRate;
            if ($oldRateType !== $rateType || $oldCustomRate !== $newCustomRate) {
                $changes[] = $rateType === 'Standard'
                    ? 'the rate classification changed to Standard'
                    : sprintf(
                        'the %s custom rate was set to PHP %s',
                        strtolower($rateType),
                        number_format((float) $customRate, 2, '.', ','),
                    );
            }
            if ($oldRentalType !== $validated['rental_type']) {
                $changes[] = sprintf('the booking type changed to %s', $validated['rental_type']);
            }
            if ($oldBaseRate !== (float) $baseRate) {
                $changes[] = sprintf(
                    'the base rate changed from PHP %s to PHP %s',
                    number_format($oldBaseRate, 2, '.', ','),
                    number_format((float) $baseRate, 2, '.', ','),
                );
            }

            $details = $changes === []
                ? sprintf('Updated booking #%d for %s with no field changes.', $booking->id, $booking->customer_name)
                : sprintf('Updated booking #%d for %s. %s.', $booking->id, $booking->customer_name, ucfirst(implode('; ', $changes)));
            $this->recordBookingAudit($booking, 'Updated Booking', $details);
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Booking updated successfully.'));
    }

    public function show(Booking $booking): View
    {
        Booking::updateStatuses();
        $booking->refresh();
        $booking->load('car', 'creator', 'signer', 'customer', 'payments.recorder');

        $totalChargeCents = $this->totalChargeInCents($booking);
        $amountPaidCents = (int) round((float) $booking->payments->sum('amount') * 100);
        $totalCharge = $totalChargeCents / 100;
        $amountPaid = $amountPaidCents / 100;
        $balance = max(0, $totalChargeCents - $amountPaidCents) / 100;

        return view('bookings.show', compact('booking', 'totalCharge', 'amountPaid', 'balance'));
    }

    public function storePayment(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status === 'Cancelled') {
            throw ValidationException::withMessages([
                'booking' => __('Payments are not accepted for cancelled bookings.'),
            ]);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'method' => ['required', Rule::in(['Cash', 'Bank Transfer', 'GCash'])],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($lockedBooking->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'booking' => __('Payments are not accepted for cancelled bookings.'),
                ]);
            }

            $totalChargeCents = $this->totalChargeInCents($lockedBooking);
            $amountPaidCents = (int) round((float) $lockedBooking->payments()->sum('amount') * 100);
            $remainingBalanceCents = max(0, $totalChargeCents - $amountPaidCents);
            $paymentAmountCents = (int) round((float) $validated['amount'] * 100);

            if ($paymentAmountCents > $remainingBalanceCents) {
                throw ValidationException::withMessages([
                    'amount' => __('Payment cannot exceed the remaining balance of PHP :balance.', [
                        'balance' => number_format($remainingBalanceCents / 100, 2, '.', ','),
                    ]),
                ]);
            }

            if ($amountPaidCents === 0) {
                $minimumPaymentCents = (int) round($totalChargeCents * 0.2);

                if ($paymentAmountCents < $minimumPaymentCents) {
                    throw ValidationException::withMessages([
                        'amount' => __('The first payment must be at least 20% of the total charge (PHP :minimum).', [
                            'minimum' => number_format($minimumPaymentCents / 100, 2, '.', ','),
                        ]),
                    ]);
                }
            }

            $payment = $lockedBooking->payments()->create([
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'paid_at' => $validated['paid_at'],
                'recorded_by' => Auth::id(),
            ]);
            $this->recordAudit(
                'Recorded Payment',
                'payments',
                $payment->id,
                sprintf(
                    'Recorded a PHP %s payment via %s for booking #%d.',
                    number_format((float) $payment->amount, 2, '.', ','),
                    $payment->method,
                    $lockedBooking->id,
                ),
            );
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Payment recorded successfully.'));
    }

    public function downloadPdf(Booking $booking)
    {
        $booking->load('car', 'payments');

        $totalPrice = (float) $booking->base_rate
            + (! $booking->is_waived ? (float) ($booking->extra_charge_computed ?? 0) : 0);
        $amountPaidCents = (int) round((float) $booking->payments->sum('amount') * 100);
        $amountPaid = $amountPaidCents / 100;
        $totalPriceCents = (int) round($totalPrice * 100);
        $balance = max(0, $totalPriceCents - $amountPaidCents) / 100;

        return Pdf::loadView('bookings.pdf', compact('booking', 'totalPrice', 'amountPaid', 'balance'))
            ->download('NAIRUD_Booking_Receipt_'.$booking->id.'.pdf');
    }

    public function start(Request $request, Booking $booking): RedirectResponse
    {
        $carUnavailable = DB::transaction(function () use ($booking): bool {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, ['Upcoming', 'Ongoing'], true)) {
                throw ValidationException::withMessages([
                    'booking' => __('Only upcoming bookings can be started.'),
                ]);
            }

            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($booking->car_id);

            $carInUse = Booking::query()
                ->where('car_id', $car->id)
                ->whereIn('status', ['Ongoing', 'Overdue'])
                ->where('id', '!=', $booking->id)
                ->exists();

            if ($carInUse) {
                throw ValidationException::withMessages([
                    'booking' => __('Cannot start this booking because the car is currently in use by another booking.'),
                ]);
            }

            if ($car->status === 'Unavailable') {
                $booking->update(['status' => 'Needs Attention']);
                $this->recordBookingAudit(
                    $booking,
                    'Start Booking Blocked',
                    sprintf(
                        'Could not start the booking for %s because %s is unavailable; booking #%d was marked Needs Attention.',
                        $booking->customer_name,
                        $this->describeCar($car),
                        $booking->id,
                    ),
                );
                $this->recordBookingAudit(
                    $booking,
                    'Linked Booking Customer',
                    sprintf(
                        'Linked booking #%d to %s (Customer #%d).',
                        $booking->id,
                        $customer->name,
                        $customer->id,
                    ),
                );

                return true;
            }

            if ($booking->status !== 'Upcoming') {
                throw ValidationException::withMessages([
                    'booking' => __('Only upcoming bookings can be started.'),
                ]);
            }

            $booking->update(['status' => 'Ongoing']);
            $this->recordBookingAudit(
                $booking,
                'Start Booking',
                sprintf(
                    'Started the booking for %s with %s; booking #%d is now Ongoing.',
                    $booking->customer_name,
                    $this->describeCar($car),
                    $booking->id,
                ),
            );

            return false;
        });

        if ($carUnavailable) {
            return redirect()->route('bookings.show', $booking)->withErrors([
                'car_status' => __('Car is currently unavailable. Please resolve the car status first.'),
            ]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', __('Booking started successfully.'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, ['Upcoming', 'Ongoing', 'Overdue', 'Needs Attention'], true)) {
                throw ValidationException::withMessages([
                    'booking' => __('Only upcoming, ongoing, overdue, or needs-attention bookings can be cancelled.'),
                ]);
            }

            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($booking->car_id);

            $booking->update(['status' => 'Cancelled']);
            $car->update([
                'status' => 'Available',
                'unavailable_reason' => null,
            ]);

            $this->recordBookingAudit(
                $booking,
                'Cancel Booking',
                sprintf(
                    'Cancelled the booking for %s with %s; the car status was set to Available.',
                    $booking->customer_name,
                    $this->describeCar($car),
                ),
            );
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Booking cancelled successfully.'));
    }

    public function extend(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'new_end_datetime' => ['required', 'date'],
        ]);
        $newEnd = Carbon::parse($validated['new_end_datetime']);

        DB::transaction(function () use ($booking, $newEnd): void {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, ['Ongoing', 'Overdue'], true)) {
                throw ValidationException::withMessages([
                    'new_end_datetime' => __('Only ongoing or overdue bookings can be extended.'),
                ]);
            }

            $start = Carbon::parse($booking->start_datetime);
            $currentEnd = Carbon::parse($booking->end_datetime);

            if (! $newEnd->gt($currentEnd) || ! $newEnd->gt(now())) {
                throw ValidationException::withMessages([
                    'new_end_datetime' => __('The new end time must be after the current end time and in the future.'),
                ]);
            }

            $newDurationHours = ($newEnd->getTimestamp() - $start->getTimestamp()) / 3600;

            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($booking->car_id);

            $oldBaseRate = $booking->base_rate;
            $baseRate = $booking->base_rate;

            if ($booking->rate_type === 'Standard') {
                $baseRate = $this->calculateBaseRate(
                    $car,
                    $booking->destination_type,
                    $newDurationHours,
                    'new_end_datetime',
                );
            } elseif ($booking->rate_type === 'Bracketed') {
                $customRate = (float) $booking->custom_rate;
                $baseRate = $this->calculateBracketedRate(
                    $newDurationHours,
                    fn (string $bracket): float => $customRate,
                )['total'];
            }

            $hasConflict = Booking::query()
                ->where('car_id', $booking->car_id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                ->where('start_datetime', '>', now())
                ->where('start_datetime', '<', $newEnd->copy()->addHours(2))
                ->where('end_datetime', '>', $start->copy()->subHours(2))
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'new_end_datetime' => __('The extended booking conflicts with a future booking or its 2-hour turnaround period.'),
                ]);
            }

            $bookingUpdates = [
                'end_datetime' => $newEnd,
                'base_rate' => $baseRate,
            ];
            if ($booking->status === 'Overdue') {
                $bookingUpdates['status'] = 'Ongoing';
            }

            $booking->update($bookingUpdates);
            $this->recordBookingAudit(
                $booking,
                'Extend Booking',
                sprintf(
                    'Extended the booking for %s with %s. The return time changed from %s to %s, and the base rate changed from ₱%s to ₱%s.',
                    $booking->customer_name,
                    $this->describeCar($car),
                    $currentEnd->format('M j, Y g:i A'),
                    $newEnd->format('M j, Y g:i A'),
                    number_format((float) $oldBaseRate, 2, '.', ','),
                    number_format((float) $baseRate, 2, '.', ','),
                ),
            );
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Booking extended successfully.'));
    }

    public function finish(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'actual_return_datetime' => ['required', 'date'],
            'return_mileage' => ['nullable', 'integer', 'min:0'],
            'return_condition' => ['nullable', 'string', 'max:500'],
            'return_fuel_level' => ['nullable', Rule::in(['Full', '3/4', '1/2', '1/4', 'Empty'])],
            'return_cleanliness' => ['nullable', Rule::in(['Clean', 'Needs Wash', 'Dirty'])],
            'return_damage_notes' => ['nullable', 'string', 'max:1000'],
            'car_status' => ['required', Rule::in(['Available', 'Unavailable'])],
            'unavailable_reason' => [
                'nullable',
                'required_if:car_status,Unavailable',
                Rule::in(['Maintenance', 'Personal Use']),
            ],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, ['Ongoing', 'Overdue'], true)) {
                throw ValidationException::withMessages([
                    'booking' => __('Only ongoing or overdue bookings can be finished.'),
                ]);
            }

            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($booking->car_id);
            $actualReturn = Carbon::parse($validated['actual_return_datetime']);
            $bookingUpdates = [
                'actual_return_datetime' => $actualReturn,
                'status' => 'Finished',
                'return_mileage' => $validated['return_mileage'] ?? null,
                'return_condition' => $validated['return_condition'] ?? null,
                'return_fuel_level' => $validated['return_fuel_level'] ?? null,
                'return_cleanliness' => $validated['return_cleanliness'] ?? null,
                'return_damage_notes' => $validated['return_damage_notes'] ?? null,
            ];
            $scheduledEnd = Carbon::parse($booking->end_datetime);

            if ($actualReturn->gt($scheduledEnd)) {
                $lateSeconds = $actualReturn->getTimestamp() - $scheduledEnd->getTimestamp();
                $lateHours = (int) ceil($lateSeconds / 3600);
                $hourlyRate = $this->configuredRate($car, 'System', 'Late Fee', 'booking');

                $bookingUpdates['extra_charge_computed'] = round($hourlyRate * $lateHours, 2);
            }

            $booking->update($bookingUpdates);
            $car->update([
                'status' => $validated['car_status'],
                'unavailable_reason' => $validated['car_status'] === 'Unavailable'
                    ? $validated['unavailable_reason']
                    : null,
            ]);
            $this->recordBookingAudit(
                $booking,
                'Finish Booking',
                sprintf(
                    'Recorded the car return for %s with %s at %s. %s The car status was set to %s%s.',
                    $booking->customer_name,
                    $this->describeCar($car),
                    $actualReturn->format('M j, Y g:i A'),
                    (float) ($bookingUpdates['extra_charge_computed'] ?? 0) > 0
                        ? sprintf(
                            'A late fee of ₱%s was assessed.',
                            number_format((float) $bookingUpdates['extra_charge_computed'], 2, '.', ','),
                        )
                        : 'No late fee was assessed.',
                    $validated['car_status'],
                    $validated['car_status'] === 'Unavailable'
                        ? ' for '.$validated['unavailable_reason']
                        : '',
                ),
            );
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Car return recorded successfully.'));
    }

    public function waive(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'waived_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $waivedReason = $validated['waived_reason'] ?? null;

        DB::transaction(function () use ($booking, $waivedReason): void {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (
                ! in_array($booking->status, ['Overdue', 'Finished'], true)
                || $booking->extra_charge_computed === null
                || (float) $booking->extra_charge_computed <= 0
                || $booking->is_waived
            ) {
                throw ValidationException::withMessages([
                    'booking' => __('This booking does not have an active late fee to waive.'),
                ]);
            }

            $booking->update([
                'is_waived' => true,
                'waived_by' => Auth::id(),
                'waived_reason' => $waivedReason,
                'waived_at' => now(),
            ]);

            $this->recordBookingAudit(
                $booking,
                'Waive Late Fee',
                sprintf(
                    'Waived ₱%s late fee for booking #%d.',
                    number_format((float) $booking->extra_charge_computed, 2, '.', ','),
                    $booking->id,
                ).($waivedReason ? ' Reason: '.$waivedReason.'.' : ''),
            );
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('Late fee waived successfully.'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'car_id' => [
                'required',
                'integer',
                Rule::exists('cars', 'id')->where(fn (Builder $query) => $query
                    ->where('status', 'Available')
                    ->where('is_disabled', false)),
            ],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => $request->filled('customer_id')
                ? ['nullable']
                : ['required', 'string', 'max:255'],
            'customer_contact' => $request->filled('customer_id')
                ? ['nullable']
                : ['required', 'regex:/^09[0-9]{9}$/'],
            'destination' => ['nullable', 'required_if:destination_type,Other', 'string'],
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao', 'Other'])],
            'rate_type' => [
                'required',
                Rule::in($request->input('destination_type') === 'Other' ? ['Fixed', 'Bracketed'] : ['Standard']),
            ],
            'start_datetime' => ['required', 'date', 'after:now'],
            'start_mileage' => ['nullable', 'integer', 'min:0'],
            'end_datetime' => [
                'bail',
                'required',
                'date',
                'after:start_datetime',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $startDateTime = $request->input('start_datetime');
                    if (! is_string($startDateTime) || ! is_string($value)) {
                        return;
                    }

                    $startTimestamp = strtotime($startDateTime);
                    $endTimestamp = strtotime($value);
                    if (
                        $startTimestamp !== false
                        && $endTimestamp !== false
                        && $endTimestamp < $startTimestamp + (12 * 60 * 60)
                    ) {
                        $fail('The minimum rental duration is 12 hours.');
                    }
                },
            ],
            'rental_type' => ['required', Rule::in(['Self-Drive', 'With Driver'])],
            'driver_name' => ['nullable', 'required_if:rental_type,With Driver', 'string', 'max:255'],
            'custom_rate' => ['nullable', 'required_if:destination_type,Other', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'id_type' => ['nullable', Rule::in(['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other'])],
            'id_number' => ['nullable', 'string', 'max:100'],
            'id_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'agreement_signed' => ['nullable', 'boolean'],
            'destination_acknowledged' => ['nullable', 'boolean'],
        ]);
        $agreementSigned = $request->boolean('agreement_signed');
        $destinationAcknowledged = $request->boolean('destination_acknowledged');
        unset($validated['id_image']);
        $idImagePath = $request->hasFile('id_image')
            ? $request->file('id_image')->store('ids', 'public')
            : null;

        $start = Carbon::parse($validated['start_datetime']);
        $end = Carbon::parse($validated['end_datetime']);
        $totalHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

        DB::transaction(function () use ($validated, $start, $end, $totalHours, $idImagePath, $agreementSigned, $destinationAcknowledged): void {
            $car = Car::query()
                ->lockForUpdate()
                ->find($validated['car_id']);

            if (! $car || $car->is_disabled || $car->status !== 'Available') {
                throw ValidationException::withMessages([
                    'car_id' => __('The selected car is no longer available.'),
                ]);
            }

            $gracePeriodHours = $this->configuredRate($car, 'System', 'Grace Period', 'start_datetime');
            $gracePeriodSeconds = (int) round($gracePeriodHours * 3600);
            $hasConflict = Booking::query()
                ->where('car_id', $car->id)
                ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                ->where('start_datetime', '<', $end->copy()->addSeconds($gracePeriodSeconds))
                ->where('end_datetime', '>', $start->copy()->subSeconds($gracePeriodSeconds))
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'start_datetime' => __('This car is already booked during that time or within its configured turnaround period.'),
                ]);
            }

            $this->ensureNoUnavailabilityOverlap($car, $start, $end);
            $customer = $this->resolveBookingCustomer($validated, $idImagePath);

            if ($validated['destination_type'] === 'Other') {
                $customRate = $validated['custom_rate'];
                $rateType = $validated['rate_type'];
                $baseRate = $rateType === 'Fixed'
                    ? (float) $customRate
                    : $this->calculateBracketedRate(
                        $totalHours,
                        fn (string $bracket): float => (float) $customRate,
                    )['total'];
            } else {
                $baseRate = $this->calculateBaseRate($car, $validated['destination_type'], $totalHours);
                $customRate = null;
                $rateType = 'Standard';
            }

            $booking = Booking::create([
                ...$validated,
                'customer_id' => $customer->id,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'created_by' => Auth::id(),
                'base_rate' => $baseRate,
                'custom_rate' => $customRate,
                'rate_type' => $rateType,
                'status' => 'Upcoming',
                'destination' => $validated['destination_type'] === 'Other' ? $validated['destination'] : null,
                'id_image_path' => $validated['id_image_path'],
                'agreement_signed' => $agreementSigned,
                'destination_acknowledged' => $destinationAcknowledged,
                'signed_at' => $agreementSigned ? now() : null,
                'signed_by' => $agreementSigned ? Auth::id() : null,
            ]);

            $this->recordBookingAudit(
                $booking,
                'Created Booking',
                sprintf(
                    'Created a booking for %s with %s from %s to %s.',
                    $booking->customer_name,
                    $this->describeCar($car),
                    $start->format('M j, Y g:i A'),
                    $end->format('M j, Y g:i A'),
                ),
            );
        });

        return redirect()->route('bookings.index')->with('success', __('Booking created successfully.'));
    }

    private function ensureBookingIsEditable(Booking $booking): void
    {
        if (in_array($booking->status, self::UNEDITABLE_STATUSES, true)) {
            abort(403, __('Finished or cancelled bookings cannot be edited.'));
        }
    }

    private function resolveBookingCustomer(
        array &$validated,
        ?string $idImagePath,
        ?string $fallbackImagePath = null,
    ): Customer {
        $customerId = $validated['customer_id'] ?? null;

        if ($customerId) {
            $customer = Customer::query()
                ->lockForUpdate()
                ->findOrFail($customerId);

            if ($idImagePath !== null) {
                $customer->update(['id_image_path' => $idImagePath]);
            }
        } else {
            $customer = Customer::query()->create([
                'name' => $validated['customer_name'],
                'contact' => $validated['customer_contact'],
                'id_type' => $validated['id_type'] ?? null,
                'id_number' => $validated['id_number'] ?? null,
                'id_image_path' => $idImagePath ?? $fallbackImagePath,
                'notes' => null,
            ]);
        }

        $validated['customer_id'] = $customer->id;
        $validated['customer_name'] = $customer->name;
        $validated['customer_contact'] = $customer->contact;
        $validated['id_type'] = $customer->id_type;
        $validated['id_number'] = $customer->id_number;
        $validated['id_image_path'] = $customerId
            ? $customer->id_image_path
            : ($customer->id_image_path ?? $fallbackImagePath);

        return $customer;
    }

    private function customerBookingHistoryQuery(Customer $customer): EloquentBuilder
    {
        return Booking::query()
            ->where(function (EloquentBuilder $query) use ($customer): void {
                $query->where('customer_id', $customer->id)
                    ->orWhere(function (EloquentBuilder $query) use ($customer): void {
                        $query->whereNull('customer_id')
                            ->where('customer_name', $customer->name)
                            ->where('customer_contact', $customer->contact);
                    });
            });
    }

    private function customerLookupData(Customer $customer): array
    {
        $bookings = $this->customerBookingHistoryQuery($customer)
            ->with('payments')
            ->get();
        $outstandingBalanceCents = $bookings
            ->where('status', 'Finished')
            ->sum(function (Booking $booking): int {
                $amountPaidCents = (int) round((float) $booking->payments->sum('amount') * 100);

                return max(0, $this->totalChargeInCents($booking) - $amountPaidCents);
            });
        $lastBookingDate = $bookings->max('start_datetime');

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'contact' => $customer->contact,
            'id_type' => $customer->id_type,
            'id_number' => $customer->id_number,
            'booking_count' => $bookings->count(),
            'last_booking_date' => $lastBookingDate
                ? Carbon::parse($lastBookingDate)->toDateString()
                : null,
            'outstanding_balance' => round($outstandingBalanceCents / 100, 2),
            'id_image_url' => $customer->id_image_path
                ? asset('storage/'.$customer->id_image_path)
                : null,
        ];
    }

    private function ensureNoUnavailabilityOverlap(Car $car, Carbon $start, Carbon $end): void
    {
        $unavailability = $car->unavailabilities()
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->orderBy('start_date')
            ->first();

        if ($unavailability) {
            throw ValidationException::withMessages([
                'start_datetime' => __('This car is unavailable from :start_date to :end_date (:reason).', [
                    'start_date' => $unavailability->start_date->toDateString(),
                    'end_date' => $unavailability->end_date->toDateString(),
                    'reason' => $unavailability->reason,
                ]),
            ]);
        }
    }

    private function totalChargeInCents(Booking $booking): int
    {
        $baseRateCents = (int) round((float) $booking->base_rate * 100);
        $lateFeeCents = $booking->is_waived
            ? 0
            : (int) round((float) ($booking->extra_charge_computed ?? 0) * 100);

        return max(0, $baseRateCents + $lateFeeCents);
    }

    private function calculateBaseRate(
        Car $car,
        string $destinationType,
        float $totalHours,
        string $errorField = 'destination_type',
    ): float {
        return $this->calculateBracketedRate(
            $totalHours,
            fn (string $bracket): float => $this->configuredRate(
                $car,
                $destinationType,
                $bracket,
                $errorField,
            ),
        )['total'];
    }

    private function calculateBracketedRate(float $totalHours, callable $rateForBracket): array
    {
        $rates = [];
        $rate = function (string $bracket) use ($rateForBracket, &$rates): float {
            if (! array_key_exists($bracket, $rates)) {
                $rates[$bracket] = (float) $rateForBracket($bracket);
            }

            return $rates[$bracket];
        };
        $formatRate = static fn (float $amount): string => '₱'.number_format($amount, 2, '.', ',');

        if ($totalHours <= 12) {
            $under12Rate = $rate('Under 12 Hours');

            return [
                'total' => $under12Rate,
                'expression' => sprintf('1 × Under 12h bracket × %s', $formatRate($under12Rate)),
            ];
        }

        if ($totalHours <= 24) {
            $twelveTo24Rate = $rate('12-24 Hours');

            return [
                'total' => $twelveTo24Rate,
                'expression' => sprintf('1 × 12-24h bracket × %s', $formatRate($twelveTo24Rate)),
            ];
        }

        $fullCycles = (int) floor($totalHours / 24);
        $remainder = $totalHours - ($fullCycles * 24);
        $twelveTo24Rate = $rate('12-24 Hours');
        $total = $fullCycles * $twelveTo24Rate;
        $expression = sprintf('%d × 24h cycles × %s', $fullCycles, $formatRate($twelveTo24Rate));

        if ($remainder > 0) {
            $remainderBracket = $remainder <= 12 ? 'Under 12 Hours' : '12-24 Hours';
            $remainderRate = $rate($remainderBracket);
            $total += $remainderRate;
            $formattedHours = rtrim(rtrim(number_format($remainder, 2, '.', ''), '0'), '.');
            $expression .= sprintf(' + %sh × %s', $formattedHours, $formatRate($remainderRate));
        }

        return [
            'total' => $total,
            'expression' => $expression,
        ];
    }

    private function configuredRate(Car $car, string $destinationType, string $bracket, string $errorField): float
    {
        $rate = CarRate::query()
            ->where('car_id', $car->id)
            ->where('destination_type', $destinationType)
            ->where('duration_bracket', $bracket)
            ->value('amount');

        if ($rate === null && $destinationType === 'System') {
            $defaultAmount = match ($bracket) {
                'Grace Period' => 2,
                'Late Fee' => 100,
                default => null,
            };

            if ($defaultAmount !== null) {
                $rate = $car->rates()->firstOrCreate(
                    [
                        'destination_type' => $destinationType,
                        'duration_bracket' => $bracket,
                    ],
                    ['amount' => $defaultAmount],
                )->amount;
            }
        }

        if ($rate === null) {
            throw ValidationException::withMessages([
                $errorField => __('No rate configured for this car.'),
            ]);
        }

        return (float) $rate;
    }

    private function recordBookingAudit(Booking $booking, string $action, string $details): void
    {
        $this->recordAudit($action, 'bookings', $booking->id, $details);
    }

    private function recordAudit(string $action, string $targetTable, int $targetId, string $details): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'details' => $details,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function describeCar(Car $car): string
    {
        return sprintf('%s %s (Plate: %s)', $car->make, $car->model, $car->plate_number);
    }
}
