<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_list_only_links_to_details_while_details_link_to_edit_page(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $car = $this->createCar('EDIT-A');
        $booking = $this->createBooking($car, $user, now()->addDays(3), now()->addDays(3)->addHours(4));

        $this->actingAs($user)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee(route('bookings.edit', $booking))
            ->assertSee(route('bookings.show', $booking));

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee(route('bookings.edit', $booking))
            ->assertSee('Edit Booking');

        $this->get(route('bookings.edit', $booking))
            ->assertOk()
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="start_datetime"', false)
            ->assertSee('name="end_datetime"', false)
            ->assertSee('name="previous_car_status"', false)
            ->assertSee('dark:bg-amber-950/40', false)
            ->assertSee('dark:text-amber-100', false)
            ->assertSee('name="destination_type"', false)
            ->assertSee('Save Booking');
    }

    public function test_finished_and_cancelled_bookings_cannot_be_edited(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $start = now()->addDays(3);
        $end = $start->copy()->addHours(4);

        foreach (['Finished', 'Cancelled'] as $status) {
            $car = $this->createCar('LOCKED-'.$status);
            $booking = $this->createBooking($car, $user, $start, $end, ['status' => $status]);

            $this->actingAs($user)
                ->get(route('bookings.show', $booking))
                ->assertOk()
                ->assertDontSee(route('bookings.edit', $booking))
                ->assertDontSee('Edit Booking');

            $this->get(route('bookings.edit', $booking))->assertForbidden();
            $this->put(
                route('bookings.update', $booking),
                $this->updateData($car, $start, $end, ['customer_name' => 'Unauthorized Change']),
            )->assertForbidden();

            $this->assertDatabaseHas('bookings', [
                'id' => $booking->id,
                'status' => $status,
                'customer_name' => 'Original Customer',
            ]);
        }
    }

    public function test_user_can_reassign_a_booking_and_update_the_previous_car_status(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $oldCar = $this->createCar('EDIT-OLD');
        $newCar = $this->createCar('EDIT-NEW', 'Honda', 'Civic');
        $start = now()->addDays(4)->setTime(8, 0);
        $end = $start->copy()->addHours(4);
        $booking = $this->createBooking($oldCar, $user, $start, $end);
        $this->createRate($newCar, 'Outside Davao', 'Under 12 Hours', 2500);

        $this->actingAs($user)
            ->put(route('bookings.update', $booking), $this->updateData($newCar, $start, $end, [
                'customer_name' => 'Updated Customer',
                'customer_contact' => '555-9876',
                'destination' => 'Tagum',
                'destination_type' => 'Outside Davao',
                'rental_type' => 'With Driver',
                'driver_name' => 'Taylor Driver',
                'previous_car_status' => 'Unavailable',
                'previous_car_unavailable_reason' => 'Maintenance',
            ]))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'car_id' => $newCar->id,
            'customer_name' => 'Updated Customer',
            'destination' => 'Tagum',
            'destination_type' => 'Outside Davao',
            'rental_type' => 'With Driver',
            'driver_name' => 'Taylor Driver',
            'base_rate' => 2500,
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $oldCar->id,
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $newCar->id,
            'status' => 'Available',
        ]);
        $auditDetails = DB::table('audit_logs')
            ->where('target_table', 'bookings')
            ->where('target_id', $booking->id)
            ->value('details');
        $this->assertStringContainsString('car changed from Toyota Corolla (Plate: EDIT-OLD) to Honda Civic (Plate: EDIT-NEW)', $auditDetails);
    }

    public function test_car_reassignment_requires_the_previous_car_status(): void
    {
        $user = User::factory()->create();
        $oldCar = $this->createCar('STATUS-OLD');
        $newCar = $this->createCar('STATUS-NEW');
        $start = now()->addDays(5);
        $booking = $this->createBooking($oldCar, $user, $start, $start->copy()->addHours(3));

        $this->actingAs($user)
            ->put(route('bookings.update', $booking), $this->updateData(
                $newCar,
                $start,
                $start->copy()->addHours(3),
            ))
            ->assertSessionHasErrors('previous_car_status');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'car_id' => $oldCar->id,
        ]);
    }

    public function test_booking_update_rechecks_the_two_hour_conflict_window(): void
    {
        $user = User::factory()->create();
        $oldCar = $this->createCar('CONFLICT-OLD');
        $newCar = $this->createCar('CONFLICT-NEW');
        $start = now()->addDays(6)->setTime(8, 0);
        $end = $start->copy()->addHours(4);
        $booking = $this->createBooking($oldCar, $user, $start, $end);
        $this->createBooking($newCar, $user, $end->copy()->addHour(), $end->copy()->addHours(3), [
            'status' => 'Upcoming',
        ]);

        $this->actingAs($user)
            ->put(route('bookings.update', $booking), $this->updateData($newCar, $start, $end, [
                'previous_car_status' => 'Available',
            ]))
            ->assertSessionHasErrors('start_datetime');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'car_id' => $oldCar->id,
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $oldCar->id,
            'status' => 'Available',
        ]);
    }

    public function test_duration_changes_recalculate_the_configured_rate(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar('DURATION-CAR');
        $start = now()->addDays(7)->setTime(8, 0);
        $booking = $this->createBooking($car, $user, $start, $start->copy()->addHours(4));
        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1500);
        $this->createRate($car, 'Within Davao', '12-24 Hours', 2700);

        $this->actingAs($user)
            ->put(route('bookings.update', $booking), $this->updateData(
                $car,
                $start,
                $start->copy()->addHours(13),
            ))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'base_rate' => 2700,
        ]);
    }

    private function createCar(string $plateNumber, string $make = 'Toyota', string $model = 'Corolla'): Car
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

    private function createBooking(Car $car, User $user, Carbon $start, Carbon $end, array $attributes = []): Booking
    {
        return Booking::create(array_merge([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Original Customer',
            'customer_contact' => '555-1234',
            'destination' => 'Davao City',
            'destination_type' => 'Within Davao',
            'start_datetime' => $start,
            'end_datetime' => $end,
            'rental_type' => 'Self-Drive',
            'status' => 'Upcoming',
            'base_rate' => 1500,
        ], $attributes));
    }

    private function createRate(Car $car, string $destinationType, string $durationBracket, int $amount): void
    {
        DB::table('car_rates')->insert([
            'car_id' => $car->id,
            'destination_type' => $destinationType,
            'duration_bracket' => $durationBracket,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function updateData(Car $car, Carbon $start, Carbon $end, array $attributes = []): array
    {
        return array_merge([
            'car_id' => $car->id,
            'customer_name' => 'Original Customer',
            'customer_contact' => '555-1234',
            'destination' => 'Davao City',
            'destination_type' => 'Within Davao',
            'start_datetime' => $start->format('Y-m-d\TH:i'),
            'end_datetime' => $end->format('Y-m-d\TH:i'),
            'rental_type' => 'Self-Drive',
            'driver_name' => '',
            'custom_rate' => '',
        ], $attributes);
    }
}
