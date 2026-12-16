<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Car;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        Booking::where('status', 'Upcoming')
            ->where('start_datetime', '<=', now())
            ->update(['status' => 'Ongoing']);

        Booking::whereIn('status', ['Upcoming', 'Ongoing'])
            ->where('end_datetime', '<=', now())
            ->update(['status' => 'Overdue']);

        $totalCars = Car::count();
        $activeBookings = Booking::whereIn('status', ['Ongoing', 'Overdue'])->count();
        $upcomingBookings = Booking::where('status', 'Upcoming')->count();
        $alerts = Booking::with('car')
            ->whereIn('status', ['Overdue', 'Needs Attention'])
            ->orderBy('start_datetime')
            ->orderBy('id')
            ->paginate(5);
        $activeCars = Car::query()
            ->where('is_disabled', false)
            ->orderBy('make')
            ->orderBy('model')
            ->get();
        $rentedCarIds = Booking::query()
            ->whereIn('status', ['Ongoing', 'Overdue'])
            ->distinct()
            ->pluck('car_id');
        $recentActivity = AuditLog::query()
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
        $today = now()->startOfDay();
        $expiryWindowEnd = $today->copy()->addDays(30)->endOfDay();
        $expiryDateRange = [$today->toDateString(), $expiryWindowEnd->toDateString()];
        $expiringCars = Car::query()
            ->where(function ($query) use ($expiryDateRange): void {
                $query->whereBetween('insurance_expiry', $expiryDateRange)
                    ->orWhereBetween('registration_expiry', $expiryDateRange);
            })
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('dashboard', compact(
            'totalCars',
            'activeBookings',
            'upcomingBookings',
            'alerts',
            'activeCars',
            'rentedCarIds',
            'recentActivity',
            'today',
            'expiryWindowEnd',
            'expiringCars',
        ));
    }
}
