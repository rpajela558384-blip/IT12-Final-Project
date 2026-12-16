<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingRateClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_fixed_and_bracketed_rates_are_saved_as_total_charges(): void
    {
        $user = User::factory()->create();
        $start = now()->addDays(2)->setTime(8, 0);

        $standardCar = $this->createCar('RATE-STANDARD');
        $this->createRate($standardCar, 'Within Davao', 'Under 12 Hours', 1800);
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $standardCar,
            $start,
            $start->copy()->addHours(12),
            ['destination_type' => 'Within Davao', 'rate_type' => 'Standard'],
        ))->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'car_id' => $standardCar->id,
            'destination_type' => 'Within Davao',
            'rate_type' => 'Standard',
            'base_rate' => 1800,
            'custom_rate' => null,
            'destination' => null,
        ]);

        $fixedCar = $this->createCar('RATE-FIXED');
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $fixedCar,
            $start->copy()->addDays(3),
            $start->copy()->addDays(4),
            [
                'destination_type' => 'Other',
                'destination' => 'Mati City',
                'rate_type' => 'Fixed',
                'custom_rate' => '2500.00',
            ],
        ))->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'car_id' => $fixedCar->id,
            'destination_type' => 'Other',
            'destination' => 'Mati City',
            'rate_type' => 'Fixed',
            'base_rate' => 2500,
            'custom_rate' => 2500,
        ]);

        $bracketedCar = $this->createCar('RATE-BRACKETED');
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $bracketedCar,
            $start->copy()->addDays(5),
            $start->copy()->addDays(6)->addHour(),
            [
                'destination_type' => 'Other',
                'destination' => 'Tagum City',
                'rate_type' => 'Bracketed',
                'custom_rate' => '1000.00',
            ],
        ))->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'car_id' => $bracketedCar->id,
            'destination_type' => 'Other',
            'destination' => 'Tagum City',
            'rate_type' => 'Bracketed',
            'base_rate' => 3000,
            'custom_rate' => 1000,
        ]);
    }

    public function test_booking_details_and_reports_use_total_for_bracketed_rates(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar('RATE-REPORT');
        $start = Carbon::now()->startOfMonth()->addDays(2);
        $booking = Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Rate Report Customer',
            'customer_contact' => '09123456789',
            'destination' => 'Mati City',
            'destination_type' => 'Other',
            'rate_type' => 'Bracketed',
            'start_datetime' => $start,
            'end_datetime' => $start->copy()->addHours(25),
            'rental_type' => 'Self-Drive',
            'status' => 'Finished',
            'base_rate' => 3000,
            'custom_rate' => 1000,
        ]);

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Destination Type')
            ->assertSee('Rate Type')
            ->assertSee('Other')
            ->assertSee('Bracketed')
            ->assertSee('Mati City')
            ->assertSee('PHP 3,000.00');

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('totalRevenue', 3000.0);
    }

    public function test_updating_to_bracketed_rate_recalculates_the_total(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $car = $this->createCar('RATE-UPDATE');
        $start = now()->addDays(3)->setTime(8, 0);
        $booking = Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Rate Customer',
            'customer_contact' => '09123456789',
            'destination_type' => 'Within Davao',
            'rate_type' => 'Standard',
            'start_datetime' => $start,
            'end_datetime' => $start->copy()->addHours(12),
            'rental_type' => 'Self-Drive',
            'status' => 'Upcoming',
            'base_rate' => 1800,
        ]);

        $this->actingAs($user)
            ->put(route('bookings.update', $booking), [
                'car_id' => $car->id,
                'customer_name' => 'Rate Customer',
                'customer_contact' => '09123456789',
                'destination_type' => 'Other',
                'destination' => 'Mati City',
                'rate_type' => 'Bracketed',
                'custom_rate' => '1000.00',
                'start_datetime' => $start->format('Y-m-d\TH:i'),
                'end_datetime' => $start->copy()->addHours(25)->format('Y-m-d\TH:i'),
                'rental_type' => 'Self-Drive',
                'id_type' => 'Driver License',
                'id_number' => 'DL-12345',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'destination_type' => 'Other',
            'destination' => 'Mati City',
            'rate_type' => 'Bracketed',
            'custom_rate' => 1000,
            'base_rate' => 3000,
        ]);
    }

    public function test_extending_a_bracketed_booking_recalculates_its_total(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar('RATE-EXTEND');
        $start = now()->subHour();
        $booking = Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Rate Customer',
            'customer_contact' => '09123456789',
            'destination_type' => 'Other',
            'destination' => 'Mati City',
            'rate_type' => 'Bracketed',
            'start_datetime' => $start,
            'end_datetime' => $start->copy()->addHours(20),
            'rental_type' => 'Self-Drive',
            'status' => 'Ongoing',
            'base_rate' => 2000,
            'custom_rate' => 1000,
        ]);

        $this->actingAs($user)
            ->post(route('bookings.extend', $booking), [
                'new_end_datetime' => $start->copy()->addHours(25)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'base_rate' => 3000,
            'custom_rate' => 1000,
        ]);
    }

    private function createCar(string $plateNumber): Car
    {
        return Car::create([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => $plateNumber,
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ]);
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

    private function bookingData(Car $car, Carbon $start, Carbon $end, array $overrides = []): array
    {
        return array_merge([
            'car_id' => $car->id,
            'customer_name' => 'Rate Customer',
            'customer_contact' => '09123456789',
            'destination_type' => 'Within Davao',
            'rate_type' => 'Standard',
            'start_datetime' => $start->format('Y-m-d\TH:i'),
            'end_datetime' => $end->format('Y-m-d\TH:i'),
            'rental_type' => 'Self-Drive',
            'id_type' => 'Driver License',
            'id_number' => 'DL-12345',
        ], $overrides);
    }
}
