<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$startDate, $endDate] = $this->validatedDateRange($request);

        return view('reports.index', $this->reportData($startDate, $endDate));
    }

    public function downloadPdf(Request $request): Response
    {
        [$startDate, $endDate] = $this->validatedDateRange($request);
        $data = $this->reportData($startDate, $endDate);
        $data['pieChartImage'] = $request->input('pie_chart_image');
        $data['barChartImage'] = $request->input('bar_chart_image');

        return PDF::loadView('reports.pdf', $data)
            ->download('NAIRUD_Operational_Report_'.now()->format('Y-m-d').'.pdf');
    }

    private function reportData(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = ($startDate ?? Carbon::now()->startOfMonth())->copy()->startOfDay();
        $endDate = ($endDate ?? Carbon::now()->endOfMonth())->copy()->endOfDay();
        $bookingsInRange = static fn () => Booking::query()
            ->whereBetween('start_datetime', [$startDate, $endDate]);

        $finishedBookings = $bookingsInRange()
            ->where('status', 'Finished')
            ->with('car:id,make,model,plate_number')
            ->withSum('payments as amount_paid', 'amount')
            ->withSum([
                'payments as collected_in_range' => fn ($query) => $query
                    ->whereBetween('paid_at', [$startDate, $endDate]),
            ], 'amount')
            ->get([
                'id',
                'car_id',
                'start_datetime',
                'end_datetime',
                'base_rate',
                'extra_charge_computed',
                'is_waived',
            ]);
        $bookingStatusBreakdown = $bookingsInRange()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get();

        $durationInHours = static fn (Booking $booking): float => (
            strtotime((string) $booking->end_datetime) - strtotime((string) $booking->start_datetime)
        ) / 3600;

        $totalBookings = $finishedBookings->count();
        $totalRevenue = round((float) $finishedBookings->sum(
            static fn (Booking $booking): float => (float) $booking->base_rate
                + ($booking->is_waived ? 0 : (float) ($booking->extra_charge_computed ?? 0)),
        ), 2);
        $totalCollectedCents = (int) round((float) Payment::query()
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount') * 100);
        $totalCollected = $totalCollectedCents / 100;
        $outstandingBalanceCents = (int) $finishedBookings->sum(static function (Booking $booking): int {
            $chargeCents = (int) round((float) $booking->base_rate * 100)
                + ($booking->is_waived
                    ? 0
                    : (int) round((float) ($booking->extra_charge_computed ?? 0) * 100));
            $amountPaidCents = (int) round((float) ($booking->amount_paid ?? 0) * 100);

            return max(0, $chargeCents - $amountPaidCents);
        });
        $outstandingBalance = $outstandingBalanceCents / 100;
        $averageTripValue = $totalBookings === 0
            ? null
            : round($totalRevenue / $totalBookings, 2);
        $averageDuration = $totalBookings === 0
            ? null
            : round((float) $finishedBookings->avg($durationInHours), 2);

        $carPerformance = $finishedBookings
            ->groupBy('car_id')
            ->map(static function ($bookings) use ($durationInHours): object {
                $totalTrips = $bookings->count();
                $totalRevenue = (float) $bookings->sum(
                    static fn (Booking $booking): float => (float) $booking->base_rate
                        + ($booking->is_waived ? 0 : (float) ($booking->extra_charge_computed ?? 0)),
                );
                $totalHoursRented = (float) $bookings->sum($durationInHours);
                $totalCollectedCents = (int) $bookings->sum(
                    static fn (Booking $booking): int => (int) round((float) ($booking->collected_in_range ?? 0) * 100),
                );
                $totalOutstandingCents = (int) $bookings->sum(static function (Booking $booking): int {
                    $chargeCents = (int) round((float) $booking->base_rate * 100)
                        + ($booking->is_waived
                            ? 0
                            : (int) round((float) ($booking->extra_charge_computed ?? 0) * 100));
                    $amountPaidCents = (int) round((float) ($booking->amount_paid ?? 0) * 100);

                    return max(0, $chargeCents - $amountPaidCents);
                });

                return (object) [
                    'car' => $bookings->first()->car,
                    'total_trips' => $totalTrips,
                    'total_revenue' => round($totalRevenue, 2),
                    'total_hours_rented' => round($totalHoursRented, 2),
                    'total_collected' => $totalCollectedCents / 100,
                    'total_outstanding' => $totalOutstandingCents / 100,
                    'total_bookings' => $totalTrips,
                    'total_booking_hours' => round($totalHoursRented, 2),
                ];
            })
            ->sortByDesc('total_trips')
            ->values();
        $bookingsByCar = $carPerformance;

        $mostBookedCar = data_get($bookingsByCar->first(), 'car');

        return compact(
            'mostBookedCar',
            'averageDuration',
            'totalBookings',
            'totalRevenue',
            'totalCollected',
            'outstandingBalance',
            'averageTripValue',
            'bookingsByCar',
            'carPerformance',
            'bookingStatusBreakdown',
            'startDate',
            'endDate',
        );
    }

    private function validatedDateRange(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $startDate = Carbon::parse($validated['start_date'] ?? Carbon::now()->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($validated['end_date'] ?? Carbon::now()->endOfMonth()->toDateString())->endOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => __('The end date must be on or after the start date.'),
            ]);
        }

        return [$startDate, $endDate];
    }
}
