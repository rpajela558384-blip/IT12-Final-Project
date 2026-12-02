<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_summarizes_only_finished_bookings(): void
    {
        $user = User::factory()->create();
        $mostBookedCar = $this->createCar('Toyota', 'Corolla', 'REPORT-001');
        $otherCar = $this->createCar('Honda', 'Civic', 'REPORT-002');

        $this->createBooking($mostBookedCar, $user, 'Finished', '2026-11-27 08:00:00', '2026-11-27 10:00:00');
        $this->createBooking($mostBookedCar, $user, 'Finished', '2026-11-28 08:00:00', '2026-11-28 12:00:00');
        $this->createBooking($otherCar, $user, 'Finished', '2026-11-29 08:00:00', '2026-11-29 11:00:00');
        $this->createBooking($otherCar, $user, 'Upcoming', '2026-11-30 08:00:00', '2026-11-30 18:00:00');

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Toyota Corolla')
            ->assertSee('3.00 hours')
            ->assertSee('Total Bookings')
            ->assertSee('Bookings per Car')
            ->assertSee('6.00')
            ->assertSee('Export to PDF')
            ->assertSee(route('reports.pdf'))
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js')
            ->assertSee('id="bookings-per-car-chart"', false)
            ->assertViewHas('mostBookedCar', fn ($car): bool => $car?->is($mostBookedCar) ?? false)
            ->assertViewHas('averageDuration', 3.0)
            ->assertViewHas('totalBookings', 3)
            ->assertViewHas('bookingsByCar', fn ($bookings): bool => $bookings->count() === 2
                && $bookings->first()->total_bookings === 2
                && $bookings->first()->total_booking_hours === 6.0);
    }

    public function test_report_handles_no_finished_bookings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('N/A')
            ->assertSee('No finished bookings found.')
            ->assertViewHas('averageDuration', null)
            ->assertViewHas('totalBookings', 0)
            ->assertViewHas('bookingsByCar', fn ($bookings): bool => $bookings->isEmpty());
    }

    public function test_report_requires_authentication(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));

        $this->get(route('reports.pdf'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_download_pdf_report(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar('Toyota', 'Corolla', 'REPORT-PDF');
        $this->createBooking($car, $user, 'Finished', '2026-11-29 08:00:00', '2026-11-29 10:00:00');

        $response = $this->actingAs($user)->get(route('reports.pdf'));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    private function createCar(string $make, string $model, string $plateNumber): Car
    {
        return Car::create([
            'make' => $make,
            'model' => $model,
            'plate_number' => $plateNumber,
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ]);
    }

    private function createBooking(
        Car $car,
        User $user,
        string $status,
        string $start,
        string $end,
    ): Booking {
        return Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Report Customer',
            'customer_contact' => '555-1234',
            'destination_type' => 'Within Davao',
            'start_datetime' => Carbon::parse($start),
            'end_datetime' => Carbon::parse($end),
            'rental_type' => 'Self-Drive',
            'status' => $status,
            'base_rate' => 1500,
        ]);
    }
}
