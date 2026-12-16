<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarUnavailability;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        Booking::updateStatuses();

        $validated = $request->validate([
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'car_id' => ['nullable', 'integer', 'exists:cars,id'],
        ]);
        $selectedCarId = $validated['car_id'] ?? null;
        $cars = Car::query()
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        $today = now();
        $startOfMonth = Carbon::create(
            (int) ($validated['year'] ?? $today->year),
            (int) ($validated['month'] ?? $today->month),
            1,
        )->startOfDay();
        $daysInMonth = $startOfMonth->daysInMonth;
        $startDayOfWeek = $startOfMonth->dayOfWeek;
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $bookingsQuery = Booking::with('car')
            ->whereNotIn('status', ['Finished', 'Cancelled'])
            ->where('start_datetime', '<=', $endOfMonth)
            ->where('end_datetime', '>=', $startOfMonth);
        $unavailabilitiesQuery = CarUnavailability::with('car')
            ->whereDate('start_date', '<=', $endOfMonth->toDateString())
            ->whereDate('end_date', '>=', $startOfMonth->toDateString());

        if ($selectedCarId !== null) {
            $bookingsQuery->where('car_id', $selectedCarId);
            $unavailabilitiesQuery->where('car_id', $selectedCarId);
        }

        $bookings = $bookingsQuery->get();
        $unavailabilities = $unavailabilitiesQuery->get();

        $bookingsByDay = array_fill(1, $daysInMonth, []);
        foreach ($bookings as $booking) {
            $firstBookingDay = Carbon::parse($booking->start_datetime)->startOfDay();
            $lastBookingDay = Carbon::parse($booking->end_datetime)->startOfDay();

            if ($firstBookingDay->lt($startOfMonth)) {
                $firstBookingDay = $startOfMonth->copy();
            }

            if ($lastBookingDay->gt($endOfMonth)) {
                $lastBookingDay = $endOfMonth->copy();
            }

            for ($day = $firstBookingDay->day; $day <= $lastBookingDay->day; $day++) {
                $bookingsByDay[$day][] = $booking;
            }
        }

        $previousMonth = $startOfMonth->copy()->subMonth();
        $nextMonth = $startOfMonth->copy()->addMonth();
        $monthLabel = $startOfMonth->format('F Y');

        return view('calendar.index', compact(
            'bookingsByDay',
            'cars',
            'daysInMonth',
            'monthLabel',
            'nextMonth',
            'previousMonth',
            'selectedCarId',
            'startDayOfWeek',
            'startOfMonth',
            'today',
            'unavailabilities',
        ));
    }
}
