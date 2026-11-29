<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_statuses_moves_bookings_through_time_based_states(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));

        $user = User::factory()->create();
        $car = Car::create([
            'make' => 'Toyota',
            'model' => 'Vios',
            'plate_number' => 'STATUS-001',
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ]);

        $upcomingInProgress = $this->createBooking($car, $user, 'Upcoming', '11:00:00', '13:00:00');
        $upcomingExpired = $this->createBooking($car, $user, 'Upcoming', '09:00:00', '11:00:00');
        $upcomingEndsNow = $this->createBooking($car, $user, 'Upcoming', '11:00:00', '12:00:00');
        $upcomingStartsNow = $this->createBooking($car, $user, 'Upcoming', '12:00:00', '13:00:00');
        $upcomingFuture = $this->createBooking($car, $user, 'Upcoming', '13:00:00', '14:00:00');
        $ongoingExpired = $this->createBooking($car, $user, 'Ongoing', '09:00:00', '11:00:00');
        $ongoingEndsNow = $this->createBooking($car, $user, 'Ongoing', '11:00:00', '12:00:00');
        $ongoingInProgress = $this->createBooking($car, $user, 'Ongoing', '11:00:00', '13:00:00');
        $finished = $this->createBooking($car, $user, 'Finished', '09:00:00', '11:00:00');

        Booking::updateStatuses();

        $this->assertSame('Ongoing', $upcomingInProgress->fresh()->status);
        $this->assertSame('Overdue', $upcomingExpired->fresh()->status);
        $this->assertSame('Upcoming', $upcomingEndsNow->fresh()->status);
        $this->assertSame('Upcoming', $upcomingStartsNow->fresh()->status);
        $this->assertSame('Upcoming', $upcomingFuture->fresh()->status);
        $this->assertSame('Overdue', $ongoingExpired->fresh()->status);
        $this->assertSame('Ongoing', $ongoingEndsNow->fresh()->status);
        $this->assertSame('Ongoing', $ongoingInProgress->fresh()->status);
        $this->assertSame('Finished', $finished->fresh()->status);
    }

    private function createBooking(Car $car, User $user, string $status, string $startTime, string $endTime): Booking
    {
        return Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Status Test',
            'customer_contact' => '555-0100',
            'destination_type' => 'Within Davao',
            'start_datetime' => '2026-11-29 '.$startTime,
            'end_datetime' => '2026-11-29 '.$endTime,
            'rental_type' => 'Self-Drive',
            'status' => $status,
            'base_rate' => 1500,
        ]);
    }
}
