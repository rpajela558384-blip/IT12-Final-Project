<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarRate;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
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

    public function create(): View
    {
        $cars = Car::query()
            ->where('status', 'Available')
            ->where('is_disabled', false)
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('bookings.create', compact('cars'));
    }

    public function edit(Booking $booking): View
    {
        $this->ensureBookingIsEditable($booking);
        $booking->load('car');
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

        return view('bookings.edit', compact('booking', 'cars'));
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['required', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao', 'Custom'])],
            'rate_type' => ['nullable', 'required_if:destination_type,Custom', Rule::in(['Fixed', 'Bracketed'])],
            'custom_rate' => ['nullable', 'required_if:destination_type,Custom', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'rental_type' => ['required', Rule::in(['Self-Drive', 'With Driver'])],
            'driver_name' => ['nullable', 'required_if:rental_type,With Driver', 'string', 'max:255'],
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
        $validated['destination'] = $validated['destination'] ?? null;
        $validated['custom_rate'] = $validated['custom_rate'] ?? null;
        $validated['rate_type'] = $validated['destination_type'] === 'Custom' ? $validated['rate_type'] : null;
        $validated['driver_name'] = $validated['driver_name'] ?? null;

        $start = Carbon::parse($validated['start_datetime']);
        $end = Carbon::parse($validated['end_datetime']);
        $totalHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

        DB::transaction(function () use ($booking, $validated, $start, $end, $totalHours): void {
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

            $rateInputsChanged = $carChanged
                || $validated['destination'] !== $booking->destination
                || $validated['destination_type'] !== $booking->destination_type
                || ! $start->equalTo(Carbon::parse($booking->start_datetime))
                || ! $end->equalTo(Carbon::parse($booking->end_datetime));

            if ($validated['destination_type'] === 'Custom') {
                $customRate = $validated['custom_rate'];
                $rateType = $validated['rate_type'];
                $baseRate = 0;
            } else {
                $baseRate = $rateInputsChanged
                    ? $this->calculateBaseRate(
                        $newCar,
                        $validated['destination_type'],
                        $totalHours,
                    )
                    : $booking->base_rate;
                $customRate = null;
                $rateType = null;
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

            $booking->update([
                'car_id' => $newCar->id,
                'customer_name' => $validated['customer_name'],
                'customer_contact' => $validated['customer_contact'],
                'destination' => $validated['destination'],
                'destination_type' => $validated['destination_type'],
                'rate_type' => $rateType,
                'custom_rate' => $customRate,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'rental_type' => $validated['rental_type'],
                'driver_name' => $validated['rental_type'] === 'With Driver'
                    ? $validated['driver_name']
                    : null,
                'base_rate' => $baseRate,
            ]);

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
                $changes[] = $rateType === null
                    ? 'the custom rate was removed'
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
        $booking->load('car', 'creator');

        return view('bookings.show', compact('booking'));
    }

    public function downloadPdf(Booking $booking)
    {
        $booking->load('car');

        $totalPrice = (float) ($booking->custom_rate ?? $booking->base_rate)
            + (! $booking->is_waived ? (float) ($booking->extra_charge_computed ?? 0) : 0);

        return Pdf::loadView('bookings.pdf', compact('booking', 'totalPrice'))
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

            if ($booking->destination_type !== 'Custom') {
                $baseRate = $this->calculateBaseRate(
                    $car,
                    $booking->destination_type,
                    $newDurationHours,
                    'new_end_datetime',
                );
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
        DB::transaction(function () use ($booking): void {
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
            ]);

            $this->recordBookingAudit(
                $booking,
                'Waive Late Fee',
                sprintf(
                    'Waived ₱%s late fee for booking #%d.',
                    number_format((float) $booking->extra_charge_computed, 2, '.', ','),
                    $booking->id,
                ),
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['required', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao', 'Custom'])],
            'rate_type' => ['nullable', 'required_if:destination_type,Custom', Rule::in(['Fixed', 'Bracketed'])],
            'start_datetime' => ['required', 'date', 'after:now'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'rental_type' => ['required', Rule::in(['Self-Drive', 'With Driver'])],
            'driver_name' => ['nullable', 'required_if:rental_type,With Driver', 'string', 'max:255'],
            'custom_rate' => ['nullable', 'required_if:destination_type,Custom', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ]);

        $start = Carbon::parse($validated['start_datetime']);
        $end = Carbon::parse($validated['end_datetime']);
        $totalHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

        DB::transaction(function () use ($validated, $start, $end, $totalHours): void {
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

            if ($validated['destination_type'] === 'Custom') {
                $customRate = $validated['custom_rate'];
                $rateType = $validated['rate_type'];
                $baseRate = $rateType === 'Fixed'
                    ? 0
                    : (float) $customRate * ceil($totalHours / 12);
            } else {
                $baseRate = $this->calculateBaseRate($car, $validated['destination_type'], $totalHours);
                $customRate = null;
                $rateType = null;
            }

            $booking = Booking::create([
                ...$validated,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'created_by' => Auth::id(),
                'base_rate' => $baseRate,
                'custom_rate' => $customRate,
                'rate_type' => $rateType,
                'status' => 'Upcoming',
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

    private function calculateBaseRate(
        Car $car,
        string $destinationType,
        float $totalHours,
        string $errorField = 'destination_type',
    ): float {
        if ($totalHours <= 24) {
            $bracket = $totalHours <= 12 ? 'Under 12 Hours' : '12-24 Hours';

            return $this->configuredRate($car, $destinationType, $bracket, $errorField);
        }

        $fullDayBlocks = (int) floor($totalHours / 24);
        $remainingHours = fmod($totalHours, 24);
        $dayRate = $this->configuredRate($car, $destinationType, '12-24 Hours', $errorField);
        $baseRate = $fullDayBlocks * $dayRate;

        if ($remainingHours > 0) {
            $remainderBracket = $remainingHours <= 12 ? 'Under 12 Hours' : '12-24 Hours';
            $baseRate += $this->configuredRate($car, $destinationType, $remainderBracket, $errorField);
        }

        return $baseRate;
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
        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => 'bookings',
            'target_id' => $booking->id,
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
