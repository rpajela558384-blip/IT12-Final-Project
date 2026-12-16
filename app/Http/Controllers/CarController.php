<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarRate;
use App\Models\CarUnavailability;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array(Auth::user()->role, ['Admin', 'Staff'], true), 403);

        $carsQuery = Car::query();

        $status = $request->query('status');
        if (in_array($status, ['Available', 'Unavailable'], true)) {
            $carsQuery->where('status', $status);
        }

        $sortId = strtolower((string) $request->query('sort_id', ''));
        if (in_array($sortId, ['asc', 'desc'], true)) {
            $carsQuery->orderBy('id', $sortId);
        } else {
            $carsQuery
                ->orderBy('is_disabled')
                ->orderByRaw("CASE status WHEN 'Available' THEN 0 WHEN 'Unavailable' THEN 1 ELSE 2 END")
                ->orderBy('make')
                ->orderBy('model');
        }

        $cars = $carsQuery->paginate(10)
            ->withQueryString();

        return view('cars.index', compact('cars'));
    }

    public function updateStatus(Request $request, Car $car): RedirectResponse
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['Admin', 'Staff'], true), 403);
        abort_if($car->is_disabled, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Available', 'Unavailable'])],
            'unavailable_reason' => [
                'nullable',
                'required_if:status,Unavailable',
                Rule::in(['Maintenance', 'Personal Use']),
            ],
        ]);

        if ($validated['status'] === 'Available') {
            $validated['unavailable_reason'] = null;
        }

        DB::transaction(function () use ($car, $validated): void {
            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($car->id);
            abort_if($car->is_disabled, 404);

            if (
                $validated['status'] === 'Unavailable'
                && Booking::query()
                    ->where('car_id', $car->id)
                    ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => __('A car with an active booking cannot be marked unavailable.'),
                ]);
            }

            $oldStatus = $car->status;
            $oldReason = $car->unavailable_reason;
            $car->update($validated);

            $this->recordAudit(
                'Updated Car Status',
                'cars',
                $car->id,
                sprintf(
                    'Updated %s status from %s to %s%s.',
                    $this->describeCar($car),
                    $oldStatus,
                    $car->status,
                    $oldReason !== $car->unavailable_reason
                        ? sprintf(' (reason changed from %s to %s)', $oldReason ?? 'none', $car->unavailable_reason ?? 'none')
                        : '',
                ),
            );
        });

        return redirect()->route('cars.index')->with('success', __('Car status updated successfully.'));
    }

    public function rates(Car $car): View
    {
        abort_if($car->is_disabled, 404);

        $rates = $car->rates()
            ->whereIn('destination_type', ['Within Davao', 'Outside Davao'])
            ->orderBy('destination_type')
            ->orderBy('duration_bracket')
            ->get();

        return view('cars.rates', compact('car', 'rates'));
    }

    public function storeRate(Request $request, Car $car): RedirectResponse
    {
        abort_if($car->is_disabled, 404);

        $validated = $request->validate([
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao'])],
            'duration_bracket' => [
                'required',
                Rule::in(['Under 12 Hours', '12-24 Hours']),
                Rule::unique('car_rates', 'duration_bracket')->where(
                    fn (Builder $query) => $query
                        ->where('car_id', $car->id)
                        ->where('destination_type', $request->input('destination_type')),
                ),
            ],
            'amount' => ['required', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ]);

        DB::transaction(function () use ($car, $validated): void {
            $rate = $car->rates()->create($validated);
            $this->recordAudit(
                'Created Car Rate',
                'car_rates',
                $rate->id,
                sprintf(
                    'Added a ₱%s rate for %s on %s.',
                    number_format((float) $rate->amount, 2, '.', ','),
                    $this->describeRateScope($rate->destination_type, $rate->duration_bracket),
                    $this->describeCar($car),
                ),
            );
        });

        return redirect()->route('cars.rates', $car)->with('success', __('Rate added successfully.'));
    }

    public function updateRate(Request $request, Car $car, CarRate $rate): RedirectResponse
    {
        abort_if($car->is_disabled || (int) $rate->car_id !== (int) $car->id, 404);

        $validated = $request->validate([
            'destination_type' => ['required', Rule::in(['Within Davao', 'Outside Davao'])],
            'duration_bracket' => [
                'required',
                Rule::in(['Under 12 Hours', '12-24 Hours']),
                Rule::unique('car_rates', 'duration_bracket')
                    ->where(fn (Builder $query) => $query
                        ->where('car_id', $car->id)
                        ->where('destination_type', $request->input('destination_type')))
                    ->ignore($rate->id),
            ],
            'amount' => ['required', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ]);

        DB::transaction(function () use ($car, $rate, $validated): void {
            $oldDestinationType = $rate->destination_type;
            $oldDurationBracket = $rate->duration_bracket;
            $oldAmount = $rate->amount;
            $rate->update($validated);
            $this->recordAudit(
                'Updated Car Rate',
                'car_rates',
                $rate->id,
                sprintf(
                    'Updated the rate for %s from ₱%s for %s to ₱%s for %s.',
                    $this->describeCar($car),
                    number_format((float) $oldAmount, 2, '.', ','),
                    $this->describeRateScope($oldDestinationType, $oldDurationBracket),
                    number_format((float) $rate->amount, 2, '.', ','),
                    $this->describeRateScope($rate->destination_type, $rate->duration_bracket),
                ),
            );
        });

        return redirect()->route('cars.rates', $car)->with('success', __('Rate updated successfully.'));
    }

    public function create(): View
    {
        return view('cars.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'make' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:255', 'unique:cars,plate_number'],
            'transmission' => ['required', 'in:Automatic,Manual'],
            'seats' => ['required', 'integer', 'min:1', 'max:18'],
            'fuel_type' => ['required', 'in:Gasoline,Diesel,Hybrid,Electric'],
            'year' => ['nullable', 'integer', 'between:1990,2030'],
            'color' => ['nullable', 'string', 'max:50'],
            'insurance_expiry' => ['nullable', 'date'],
            'registration_expiry' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($validated): void {
            $car = Car::create([
                ...$validated,
                'status' => 'Available',
                'is_disabled' => false,
            ]);
            $car->rates()->createMany([
                [
                    'destination_type' => 'System',
                    'duration_bracket' => 'Grace Period',
                    'amount' => 2,
                ],
                [
                    'destination_type' => 'System',
                    'duration_bracket' => 'Late Fee',
                    'amount' => 100,
                ],
            ]);

            $this->recordAudit(
                'Created Car',
                'cars',
                $car->id,
                sprintf('Created car %s.', $this->describeCar($car)),
            );
        });

        return redirect()->route('cars.index')->with('success', __('Car added successfully.'));
    }

    public function edit(Car $car): View
    {
        abort_unless(in_array(Auth::user()->role, ['Admin', 'Staff'], true), 403);
        abort_if($car->is_disabled, 404);

        $lateFeePerHour = $car->rates()
            ->where('destination_type', 'System')
            ->where('duration_bracket', 'Late Fee')
            ->value('amount') ?? 100;
        $gracePeriodHours = $car->rates()
            ->where('destination_type', 'System')
            ->where('duration_bracket', 'Grace Period')
            ->value('amount') ?? 2;
        $unavailabilities = $car->unavailabilities()
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->get();

        return view('cars.edit', compact('car', 'lateFeePerHour', 'gracePeriodHours', 'unavailabilities'));
    }

    public function storeUnavailability(Request $request, Car $car): RedirectResponse
    {
        abort_if($car->is_disabled, 404);

        $validated = $request->validate([
            'reason' => ['required', Rule::in(['Maintenance', 'Personal Use'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($car, $validated): void {
            $lockedCar = Car::query()
                ->lockForUpdate()
                ->findOrFail($car->id);
            abort_if($lockedCar->is_disabled, 404);

            $hasOverlap = $lockedCar->unavailabilities()
                ->whereDate('start_date', '<=', $validated['end_date'])
                ->whereDate('end_date', '>=', $validated['start_date'])
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'start_date' => __('This unavailability window overlaps an existing window.'),
                ]);
            }

            $unavailability = $lockedCar->unavailabilities()->create($validated);
            $this->recordAudit(
                'Added Car Unavailability',
                'car_unavailabilities',
                $unavailability->id,
                sprintf(
                    'Added a %s unavailability window for %s from %s to %s.',
                    $unavailability->reason,
                    $this->describeCar($lockedCar),
                    \Carbon\Carbon::parse($unavailability->start_date)->format('M j, Y'),
                    \Carbon\Carbon::parse($unavailability->end_date)->format('M j, Y'),
                ),
            );
        });

        return back()->with('success', __('Car unavailability window added successfully.'));
    }

    public function destroyUnavailability(Car $car, CarUnavailability $unavailability): RedirectResponse
    {
        abort_if($car->is_disabled || (int) $unavailability->car_id !== (int) $car->id, 404);

        DB::transaction(function () use ($car, $unavailability): void {
            $unavailability->delete();

            $this->recordAudit(
                'Deleted Car Unavailability',
                'car_unavailabilities',
                $unavailability->id,
                sprintf(
                    'Deleted a %s unavailability window for %s from %s to %s.',
                    $unavailability->reason,
                    $this->describeCar($car),
                    \Carbon\Carbon::parse($unavailability->start_date)->format('M j, Y'),
                    \Carbon\Carbon::parse($unavailability->end_date)->format('M j, Y'),
                ),
            );
        });

        return back()->with('success', __('Car unavailability window deleted successfully.'));
    }

    public function update(Request $request, Car $car): RedirectResponse
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['Admin', 'Staff'], true), 403);
        abort_if($car->is_disabled, 404);

        $isStaff = Auth::user()->role === 'Staff';
        $validated = $request->validate($isStaff ? [
            'status' => ['required', Rule::in(['Available', 'Unavailable'])],
            'unavailable_reason' => [
                'nullable',
                'required_if:status,Unavailable',
                Rule::in(['Maintenance', 'Personal Use']),
            ],
        ] : [
            'make' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:255', 'unique:cars,plate_number,'.$car->id],
            'transmission' => ['required', 'in:Automatic,Manual'],
            'seats' => ['required', 'integer', 'min:1'],
            'fuel_type' => ['required', 'in:Gasoline,Diesel,Hybrid,Electric'],
            'year' => ['nullable', 'integer', 'between:1990,2030'],
            'color' => ['nullable', 'string', 'max:50'],
            'insurance_expiry' => ['nullable', 'date'],
            'registration_expiry' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['Available', 'Unavailable'])],
            'unavailable_reason' => [
                'nullable',
                'required_if:status,Unavailable',
                Rule::in(['Maintenance', 'Personal Use']),
            ],
            'late_fee_per_hour' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'grace_period_hours' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        if ($validated['status'] === 'Available') {
            $validated['unavailable_reason'] = null;
        }

        $rateValues = [];
        if (! $isStaff) {
            $rateValues = array_filter([
                'Late Fee' => $validated['late_fee_per_hour'] ?? null,
                'Grace Period' => $validated['grace_period_hours'] ?? null,
            ], static fn ($value): bool => $value !== null);
            unset($validated['late_fee_per_hour'], $validated['grace_period_hours']);
        }

        DB::transaction(function () use ($car, $validated, $rateValues): void {
            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($car->id);
            abort_if($car->is_disabled, 404);

            if (
                $validated['status'] === 'Unavailable'
                && Booking::query()
                    ->where('car_id', $car->id)
                    ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => __('A car with an active booking cannot be marked unavailable.'),
                ]);
            }

            $changes = [];
            $fieldLabels = [
                'make' => 'make',
                'model' => 'model',
                'plate_number' => 'plate number',
                'transmission' => 'transmission',
                'seats' => 'number of seats',
                'fuel_type' => 'fuel type',
                'year' => 'year',
                'color' => 'color',
                'insurance_expiry' => 'insurance expiry',
                'registration_expiry' => 'registration expiry',
                'status' => 'status',
                'unavailable_reason' => 'unavailability reason',
            ];
            foreach ($validated as $field => $newValue) {
                $oldValue = $car->getAttribute($field);
                if (in_array($field, ['insurance_expiry', 'registration_expiry'], true)) {
                    $oldValue = $oldValue === null ? null : $oldValue->format('Y-m-d');
                    $newValue = $newValue === null
                        ? null
                        : \Carbon\Carbon::parse($newValue)->format('Y-m-d');
                }
                $oldValue = $oldValue === null ? 'none' : (string) $oldValue;
                $displayValue = $newValue === null ? 'none' : (string) $newValue;

                if ($oldValue !== $displayValue) {
                    $changes[] = sprintf(
                        'the %s changed from "%s" to "%s"',
                        $fieldLabels[$field],
                        $oldValue,
                        $displayValue,
                    );
                }
            }

            $car->update($validated);
            foreach ($rateValues as $durationBracket => $amount) {
                $oldAmount = $car->rates()
                    ->where('destination_type', 'System')
                    ->where('duration_bracket', $durationBracket)
                    ->value('amount');

                if ($oldAmount === null || (float) $oldAmount !== (float) $amount) {
                    $label = $durationBracket === 'Late Fee' ? 'late fee per hour' : 'grace period';
                    $changes[] = sprintf(
                        'the %s changed from "%s" to "%s"',
                        $label,
                        $oldAmount ?? 'none',
                        $amount,
                    );
                }

                $car->rates()->updateOrCreate(
                    [
                        'destination_type' => 'System',
                        'duration_bracket' => $durationBracket,
                    ],
                    ['amount' => $amount],
                );
            }

            $details = $changes === []
                ? sprintf('Updated %s with no field changes.', $this->describeCar($car))
                : sprintf(
                    'Updated %s. %s.',
                    $this->describeCar($car),
                    ucfirst(implode('; ', $changes)),
                );

            $this->recordAudit('Updated Car', 'cars', $car->id, $details);
        });

        return redirect()->route('cars.index')->with('success', __('Car updated successfully.'));
    }

    public function destroy(Car $car): RedirectResponse
    {
        DB::transaction(function () use ($car): void {
            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($car->id);

            if (Booking::query()
                ->where('car_id', $car->id)
                ->whereIn('status', ['Upcoming', 'Ongoing', 'Overdue'])
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'car' => __('A car with active bookings cannot be disabled.'),
                ]);
            }

            $car->update(['is_disabled' => true]);
            $this->recordAudit(
                'Disabled Car',
                'cars',
                $car->id,
                sprintf('Disabled car %s.', $this->describeCar($car)),
            );
        });

        return redirect()->route('cars.index')->with('success', __('Car disabled successfully.'));
    }

    public function enable(Car $car): RedirectResponse
    {
        DB::transaction(function () use ($car): void {
            $car = Car::query()
                ->lockForUpdate()
                ->findOrFail($car->id);
            $car->update(['is_disabled' => false]);
            $this->recordAudit(
                'Enabled Car',
                'cars',
                $car->id,
                sprintf('Enabled car %s.', $this->describeCar($car)),
            );
        });

        return redirect()->route('cars.index')->with('success', __('Car enabled successfully.'));
    }

    private function recordAudit(string $action, string $targetTable, int $targetId, string $details): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'details' => $details,
        ]);
    }

    private function describeCar(Car $car): string
    {
        return sprintf('%s %s (Plate: %s)', $car->make, $car->model, $car->plate_number);
    }

    private function describeRateScope(string $destinationType, string $durationBracket): string
    {
        $duration = match ($durationBracket) {
            'Under 12 Hours' => 'bookings under 12 hours',
            '12-24 Hours' => 'bookings lasting 12 to 24 hours',
            default => $durationBracket,
        };

        return sprintf('%s %s', $destinationType, $duration);
    }
}
