<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', $this->reportData());
    }

    public function downloadPdf(): Response
    {
        return PDF::loadView('reports.pdf', $this->reportData())
            ->download('rental-report.pdf');
    }

    private function reportData(): array
    {
        $finishedBookings = Booking::query()
            ->where('status', 'Finished')
            ->with('car:id,make,model,plate_number')
            ->get(['id', 'car_id', 'start_datetime', 'end_datetime']);

        $durationInHours = static fn (Booking $booking): float => (
            strtotime((string) $booking->end_datetime) - strtotime((string) $booking->start_datetime)
        ) / 3600;

        $totalRentals = $finishedBookings->count();
        $averageDuration = $totalRentals === 0
            ? null
            : round((float) $finishedBookings->avg($durationInHours), 2);

        $rentalsByCar = $finishedBookings
            ->groupBy('car_id')
            ->map(static function ($bookings) use ($durationInHours): object {
                return (object) [
                    'car' => $bookings->first()->car,
                    'total_rentals' => $bookings->count(),
                    'total_hours_rented' => round((float) $bookings->sum($durationInHours), 2),
                ];
            })
            ->sortByDesc('total_rentals')
            ->values();

        $mostRentedCar = data_get($rentalsByCar->first(), 'car');

        return compact(
            'mostRentedCar',
            'averageDuration',
            'totalRentals',
            'rentalsByCar',
        );
    }
}
