<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_upcoming_booking_can_be_started_and_audited(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking($car, $user, 'Upcoming');

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Are you sure you want to start this booking?')
            ->assertSee('Are you sure you want to cancel this booking?');

        $this->actingAs($user)
            ->post(route('bookings.start', $booking))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Ongoing',
        ]);
        $this->assertAuditExists($user, $booking, 'Start Booking');
    }

    public function test_starting_a_booking_with_an_unavailable_car_needs_attention(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $car = $this->createCar([
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $booking = $this->createBooking($car, $user, 'Upcoming');

        $this->actingAs($user)
            ->post(route('bookings.start', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors([
                'car_status' => 'Car is currently unavailable. Please resolve the car status first.',
            ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Needs Attention',
        ]);
        $this->assertAuditExists($user, $booking, 'Start Booking Blocked');
    }

    public function test_booking_cannot_start_when_another_booking_is_using_the_same_car(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);

        foreach (['Ongoing', 'Overdue'] as $activeStatus) {
            $car = $this->createCar(['plate_number' => 'ACTIVE-'.$activeStatus]);
            $this->createBooking($car, $user, $activeStatus);
            $bookingToStart = $this->createBooking($car, $user, 'Upcoming');

            $this->actingAs($user)
                ->post(route('bookings.start', $bookingToStart))
                ->assertSessionHasErrors([
                    'booking' => 'Cannot start this booking because the car is currently in use by another booking.',
                ]);

            $this->assertDatabaseHas('bookings', [
                'id' => $bookingToStart->id,
                'status' => 'Upcoming',
            ]);
        }
    }

    public function test_start_checks_unavailable_car_even_for_an_ongoing_booking(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar([
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $booking = $this->createBooking($car, $user, 'Ongoing');

        $this->actingAs($user)
            ->post(route('bookings.start', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors('car_status');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Needs Attention',
        ]);
    }

    public function test_car_status_is_only_editable_from_the_return_form_on_booking_details(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $car = $this->createCar([
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $booking = $this->createBooking($car, $user, 'Ongoing');

        $this->actingAs($user);
        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Actions')
            ->assertSee('Car Status After Return')
            ->assertSee(route('bookings.finish', $booking))
            ->assertDontSee('Manual Car Status')
            ->assertDontSee('cars.status.update');
    }

    public function test_showing_a_booking_updates_its_status_from_current_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking(
            $car,
            $user,
            'Upcoming',
            '2026-11-29 08:00:00',
            '2026-11-29 14:00:00',
        );

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Ongoing');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Ongoing',
        ]);
    }

    public function test_booking_list_uses_status_specific_colors(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();

        foreach (['Upcoming', 'Ongoing', 'Overdue', 'Finished', 'Cancelled', 'Needs Attention'] as $status) {
            $this->createBooking($car, $user, $status);
        }

        $this->actingAs($user)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('class="text-blue-600 font-bold"', false)
            ->assertSee('class="text-green-600 font-bold"', false)
            ->assertSee('class="text-red-600 font-bold"', false)
            ->assertSee('class="text-slate-500 dark:text-slate-400"', false)
            ->assertSee('class="text-slate-500 dark:text-slate-400 line-through"', false)
            ->assertSee('class="text-orange-500 font-bold"', false);
    }

    public function test_booking_can_be_cancelled_and_car_is_made_available(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar([
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $booking = $this->createBooking($car, $user, 'Needs Attention');

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Cancel Booking')
            ->assertSee('Are you sure you want to cancel this booking?')
            ->assertDontSee('Start Booking');

        $this->post(route('bookings.cancel', $booking))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Cancelled',
        ]);
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'status' => 'Available',
            'unavailable_reason' => null,
        ]);
        $this->assertAuditExists($user, $booking, 'Cancel Booking');
    }

    public function test_upcoming_ongoing_overdue_and_needs_attention_bookings_can_be_cancelled(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create(['role' => 'Staff']);

        foreach (['Upcoming', 'Ongoing', 'Overdue', 'Needs Attention'] as $index => $status) {
            $car = $this->createCar(['plate_number' => 'CANCEL-'.$index]);
            $booking = $this->createBooking($car, $user, $status);

            $this->actingAs($user)
                ->get(route('bookings.show', $booking))
                ->assertOk()
                ->assertSee('Cancel Booking');

            $this->post(route('bookings.cancel', $booking))
                ->assertRedirect(route('bookings.show', $booking));

            $this->assertDatabaseHas('bookings', [
                'id' => $booking->id,
                'status' => 'Cancelled',
            ]);
        }
    }

    public function test_extending_overdue_booking_changes_rate_bracket_status_and_audit(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking(
            $car,
            $user,
            'Overdue',
            '2026-11-29 08:00:00',
            '2026-11-29 19:00:00',
        );
        $this->createRate($car, 'Under 12 Hours', 1800);
        $this->createRate($car, '12-24 Hours', 2400);

        $this->actingAs($user)
            ->post(route('bookings.extend', $booking), [
                'new_end_datetime' => '2026-11-29T21:00',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'end_datetime' => '2026-11-29 21:00:00',
            'base_rate' => 2400,
            'status' => 'Ongoing',
        ]);
        $this->assertAuditExists($user, $booking, 'Extend Booking');
    }

    public function test_extension_is_rejected_if_it_conflicts_with_a_future_booking(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking(
            $car,
            $user,
            'Ongoing',
            '2026-11-29 08:00:00',
            '2026-11-29 13:00:00',
        );
        $this->createBooking(
            $car,
            $user,
            'Upcoming',
            '2026-11-29 14:00:00',
            '2026-11-29 16:00:00',
        );

        $this->actingAs($user)
            ->post(route('bookings.extend', $booking), [
                'new_end_datetime' => '2026-11-29T15:00',
            ])
            ->assertSessionHasErrors('new_end_datetime');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'end_datetime' => '2026-11-29 13:00:00',
            'status' => 'Ongoing',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'target_id' => $booking->id,
            'action' => 'Extend Booking',
        ]);
    }

    public function test_extension_over_24_hours_uses_looped_rate_brackets(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $user = User::factory()->create();
        $car = $this->createCar();
        $booking = $this->createBooking(
            $car,
            $user,
            'Ongoing',
            '2026-11-29 08:00:00',
            '2026-11-29 13:00:00',
        );
        $this->createRate($car, 'Under 12 Hours', 1800);
        $this->createRate($car, '12-24 Hours', 2400);

        $this->actingAs($user)
            ->post(route('bookings.extend', $booking), [
                'new_end_datetime' => '2026-11-30T13:00',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'end_datetime' => '2026-11-30 13:00:00',
            'base_rate' => 4200,
        ]);
    }

    private function createCar(array $attributes = []): Car
    {
        return Car::create(array_merge([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'LIFECYCLE-001',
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
        string $start = '2026-11-30 08:00:00',
        string $end = '2026-11-30 10:00:00',
    ): Booking {
        return Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Lifecycle Customer',
            'customer_contact' => '555-1234',
            'destination_type' => 'Within Davao',
            'start_datetime' => $start,
            'end_datetime' => $end,
            'rental_type' => 'Self-Drive',
            'status' => $status,
            'base_rate' => 1500,
        ]);
    }

    private function createRate(Car $car, string $durationBracket, int $amount): void
    {
        DB::table('car_rates')->insert([
            'car_id' => $car->id,
            'destination_type' => 'Within Davao',
            'duration_bracket' => $durationBracket,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertAuditExists(User $user, Booking $booking, string $action): void
    {
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => $action,
            'target_table' => 'bookings',
            'target_id' => $booking->id,
        ]);
    }
}
