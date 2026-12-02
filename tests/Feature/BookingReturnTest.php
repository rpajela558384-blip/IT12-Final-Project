<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_late_return_finishes_booking_calculates_fee_and_updates_car_status(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking($car, $user, 'Ongoing', '2026-11-29 08:00:00', '2026-11-29 11:00:00');

        $response = $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk();

        $response->assertSee('Edit Booking')
            ->assertSee('Cancel Booking')
            ->assertSee('Actions')
            ->assertSee('Finish / Return Car')
            ->assertSee('Extend Booking')
            ->assertSee('Are you sure you want to cancel this booking?')
            ->assertSee('Are you sure you want to extend this booking?')
            ->assertSee('Are you sure you want to finish and return this car?')
            ->assertSee(route('bookings.finish', $booking))
            ->assertSee("x-show=\"carStatus === 'Unavailable'\"", false)
            ->assertSee("x-bind:disabled=\"carStatus !== 'Unavailable'\"", false);

        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'Cancel Booking'), strpos($html, 'Edit Booking'));
        $this->assertLessThan(strpos($html, 'Actions'), strpos($html, 'Cancel Booking'));
        $this->assertLessThan(strpos($html, 'Finish / Return Car'), strpos($html, 'Extend Booking'));

        $this->post(route('bookings.finish', $booking), [
            'car_status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ])->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'actual_return_datetime' => '2026-11-29 12:00:00',
            'status' => 'Finished',
            'extra_charge_computed' => 100,
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Finish Booking',
            'target_table' => 'bookings',
            'target_id' => $booking->id,
            'details' => 'Recorded the car return for Return Customer with Toyota Corolla (Plate: RETURN-001) at Nov 29, 2026 12:00 PM. A late fee of ₱100.00 was assessed. The car status was set to Unavailable for Maintenance.',
        ]);

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Late Fee')
            ->assertSee('PHP 100.00')
            ->assertSee('Total Charge')
            ->assertSee('PHP 1,300.00')
            ->assertSee('Waive Fee')
            ->assertSee('Are you sure you want to waive this fee?');
    }

    public function test_waiving_a_late_fee_records_the_user_and_audit_log(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking($car, $user, 'Finished', '2026-11-29 08:00:00', '2026-11-29 10:00:00', [
            'actual_return_datetime' => '2026-11-29 12:00:00',
            'extra_charge_computed' => 1200,
        ]);

        $this->actingAs($user)
            ->post(route('bookings.waive', $booking))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'is_waived' => true,
            'waived_by' => $user->id,
            'extra_charge_computed' => 1200,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Waive Late Fee',
            'target_table' => 'bookings',
            'target_id' => $booking->id,
            'details' => 'Waived ₱1,200.00 late fee for booking #'.$booking->id.'.',
        ]);

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Total Charge')
            ->assertDontSee('PHP 2,400.00');
    }

    public function test_on_time_return_does_not_add_a_late_fee_and_available_car_has_no_reason(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar(['unavailable_reason' => 'Maintenance']);
        $booking = $this->createBooking($car, $user, 'Ongoing', '2026-11-29 10:00:00', '2026-11-29 13:00:00');

        $this->actingAs($user)
            ->post(route('bookings.finish', $booking), ['car_status' => 'Available'])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'actual_return_datetime' => '2026-11-29 12:00:00',
            'status' => 'Finished',
            'extra_charge_computed' => null,
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'status' => 'Available',
            'unavailable_reason' => null,
        ]);
    }

    public function test_partial_late_hour_is_rounded_up_to_one_hour(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking($car, $user, 'Overdue', '2026-11-29 08:00:00', '2026-11-29 11:30:00');

        $this->actingAs($user)
            ->post(route('bookings.finish', $booking), ['car_status' => 'Available'])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'extra_charge_computed' => 100,
        ]);
    }

    public function test_12_to_24_hour_booking_uses_the_24_hour_rate_divisor(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 13:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking($car, $user, 'Overdue', '2026-11-28 12:00:00', '2026-11-29 12:00:00', [
            'base_rate' => 2400,
        ]);

        $this->actingAs($user)
            ->post(route('bookings.finish', $booking), ['car_status' => 'Available'])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'extra_charge_computed' => 100,
        ]);
    }

    private function createCar(array $attributes = []): Car
    {
        return Car::create(array_merge([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'RETURN-001',
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ], $attributes));
    }

    private function createBooking(
        Car $car,
        User $user,
        string $status,
        string $start,
        string $end,
        array $attributes = [],
    ): Booking {
        return Booking::create(array_merge([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Return Customer',
            'customer_contact' => '555-1234',
            'destination_type' => 'Within Davao',
            'start_datetime' => $start,
            'end_datetime' => $end,
            'rental_type' => 'Self-Drive',
            'status' => $status,
            'base_rate' => 1200,
        ], $attributes));
    }
}
