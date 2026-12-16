<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->when($search !== '', function (EloquentBuilder $query) use ($search): void {
                $query->where(function (EloquentBuilder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('contact', 'like', '%'.$search.'%')
                        ->orWhere('id_number', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $customers->getCollection()->each(function (Customer $customer): void {
            $customer->setAttribute('bookings_count', $this->customerBookingsQuery($customer)->count());
        });

        return view('customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->validatedCustomerData($request));
        $this->recordAudit(
            'Created Customer',
            $customer->id,
            sprintf('Created customer %s (Customer #%d).', $customer->name, $customer->id),
        );

        return redirect()->route('customers.show', $customer)
            ->with('success', __('Customer created successfully.'));
    }

    public function show(Customer $customer): View
    {
        $bookings = $this->customerBookingsQuery($customer)
            ->with(['car', 'payments'])
            ->orderByDesc('start_datetime')
            ->get();

        foreach ($bookings as $booking) {
            $charge = (float) ($booking->custom_rate ?? $booking->base_rate);
            if (! $booking->is_waived) {
                $charge += (float) ($booking->extra_charge_computed ?? 0);
            }

            $amountPaid = $booking->payments->sum(
                fn ($payment): float => (float) $payment->amount,
            );
            $booking->setAttribute(
                'outstanding_balance',
                round(max(0, $charge - $amountPaid), 2),
            );
        }

        $totalBookings = $bookings->count();
        $outstandingBalance = $bookings->sum('outstanding_balance');

        return view('customers.show', compact(
            'customer',
            'bookings',
            'totalBookings',
            'outstandingBalance',
        ));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validatedCustomerData($request));
        $this->recordAudit(
            'Updated Customer',
            $customer->id,
            sprintf('Updated customer %s (Customer #%d).', $customer->name, $customer->id),
        );

        return redirect()->route('customers.show', $customer)
            ->with('success', __('Customer updated successfully.'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        return redirect()->route('customers.index')
            ->with('success', __('Customer deletion is disabled; the customer record was kept.'));
    }

    private function validatedCustomerData(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['required', 'regex:/^09[0-9]{9}$/'],
            'id_type' => [
                'nullable',
                Rule::in(['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other']),
            ],
            'id_number' => ['nullable', 'string', 'max:255'],
            'id_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ]);

        unset($validated['id_image']);

        if ($request->hasFile('id_image')) {
            $validated['id_image_path'] = $request->file('id_image')->store('ids', 'public');
        }

        return $validated;
    }

    private function customerBookingsQuery(Customer $customer): EloquentBuilder
    {
        return Booking::query()->where(function (EloquentBuilder $query) use ($customer): void {
            $query->where('customer_id', $customer->id)
                ->orWhere(function (EloquentBuilder $query) use ($customer): void {
                    $query->whereNull('customer_id')
                        ->where('customer_name', $customer->name)
                        ->where('customer_contact', $customer->contact);
                });
        });
    }

    private function recordAudit(string $action, int $customerId, string $details): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => 'customers',
            'target_id' => $customerId,
            'details' => $details,
        ]);
    }
}
