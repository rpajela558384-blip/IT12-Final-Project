<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_shows_only_available_cars_and_booking_fields(): void
    {
        $user = User::factory()->create();
        $availableCar = $this->createCar();
        $this->createCar([
            'plate_number' => 'UNAVAILABLE-1',
            'status' => 'Unavailable',
        ]);
        $this->createCar([
            'plate_number' => 'DISABLED-1',
            'is_disabled' => true,
        ]);

        $response = $this->actingAs($user)->get(route('bookings.create'));

        $response->assertOk()
            ->assertSee($availableCar->make.' '.$availableCar->model)
            ->assertDontSee('UNAVAILABLE-1')
            ->assertDontSee('DISABLED-1')
            ->assertSee('Customer Name')
            ->assertSee('Contact')
            ->assertSee('Destination')
            ->assertSee('Destination Type')
            ->assertSee('Start Date and Time')
            ->assertSee('End Date and Time')
            ->assertSee('Booking Type')
            ->assertSee('Driver Name')
            ->assertSee('name="custom_rate"', false)
            ->assertSee('Submit')
            ->assertSee('bg-indigo-600');
    }

    public function test_booking_is_created_with_upcoming_status_and_configured_base_rate(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 2200);
        $start = now()->addDay()->setTime(8, 0);

        $response = $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $car,
            $start,
            $start->copy()->addHours(4),
        ));

        $response->assertRedirect(route('bookings.index'));
        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'created_by' => $user->id,
            'base_rate' => 2200,
            'status' => 'Upcoming',
            'custom_rate' => null,
        ]);
        $booking = Booking::where('car_id', $car->id)->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Created Booking',
            'target_table' => 'bookings',
            'target_id' => $booking->id,
            'details' => sprintf(
                'Created a booking for New Customer with Toyota Corolla (Plate: BOOKING-1) from %s to %s.',
                $start->format('M j, Y g:i A'),
                $start->copy()->addHours(4)->format('M j, Y g:i A'),
            ),
        ]);

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('New Customer')
            ->assertSee($car->plate_number)
            ->assertSee('Add New Booking')
            ->assertSee(route('bookings.create'))
            ->assertSee('View')
            ->assertSee(route('bookings.show', $booking->id))
            ->assertSee($start->format('M j, Y g:i A'))
            ->assertSee('bg-indigo-600');
    }

    public function test_booking_details_show_rates_and_booking_information(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $start = now()->addDay()->setTime(8, 0);
        $booking = $this->createBooking($car, $user, $start, $start->copy()->addHours(4), [
            'destination' => 'Davao City',
            'destination_type' => 'Custom',
            'rental_type' => 'With Driver',
            'driver_name' => 'Taylor Driver',
            'base_rate' => 0,
            'custom_rate' => 2750,
        ]);

        $this->actingAs($user)
            ->get(route('bookings.show', $booking->id))
            ->assertOk()
            ->assertSee('Existing Customer')
            ->assertSee('Toyota Corolla (BOOKING-1)')
            ->assertSee('Davao City')
            ->assertSee($start->format('M j, Y g:i A'))
            ->assertSee('Start')
            ->assertSee('End')
            ->assertSee('With Driver')
            ->assertSee('Taylor Driver')
            ->assertSee('Upcoming')
            ->assertSee('PHP 0.00')
            ->assertSee('PHP 2,750.00')
            ->assertSee('Start Booking')
            ->assertSee('Cancel Booking')
            ->assertSee('Total Charge');
    }

    public function test_booking_search_and_status_filter_are_client_side(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $this->createBooking($car, $user, now()->addDay(), now()->addDays(1), [
            'customer_name' => 'Jordan Upcoming',
            'status' => 'Upcoming',
        ]);
        $this->createBooking($car, $user, now()->addDays(2), now()->addDays(3), [
            'customer_name' => 'Jordan Finished',
            'status' => 'Finished',
        ]);
        $this->createBooking($car, $user, now()->addDays(2), now()->addDays(3), [
            'customer_name' => 'Taylor Finished',
            'status' => 'Finished',
        ]);

        $this->actingAs($user)
            ->get(route('bookings.index', ['search' => 'Jordan', 'status' => 'Finished']))
            ->assertOk()
            ->assertSee('Jordan Finished')
            ->assertSee('Jordan Upcoming')
            ->assertSee('Taylor Finished')
            ->assertSee('value="Jordan"', false)
            ->assertSee('value="Finished" selected', false)
            ->assertSee('id="search-input"', false)
            ->assertSee('id="status-filter"', false)
            ->assertSee('<option value="Needs Attention"', false)
            ->assertSee("document.querySelector('#search-input')", false)
            ->assertSee("statusFilter.addEventListener('change'", false);
    }

    public function test_booking_list_uses_the_requested_status_priority(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $statuses = ['Cancelled', 'Upcoming', 'Overdue', 'Finished', 'Needs Attention', 'Ongoing'];

        foreach ($statuses as $index => $status) {
            $start = now()->addDays($index + 1);
            $this->createBooking($car, $user, $start, $start->copy()->addHour(), [
                'status' => $status,
            ]);
        }

        $this->actingAs($user)
            ->get(route('bookings.index'))
            ->assertViewHas('bookings', fn ($bookings): bool => $bookings->pluck('status')->all() === [
                'Needs Attention',
                'Overdue',
                'Ongoing',
                'Upcoming',
                'Finished',
                'Cancelled',
            ]);
    }

    public function test_booking_list_paginates_all_rows_on_the_client_after_filtering(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();

        foreach (range(1, 11) as $number) {
            $start = now()->addDays($number);
            $this->createBooking($car, $user, $start, $start->copy()->addHour(), [
                'customer_name' => 'Paged Customer '.$number,
            ]);
        }

        $this->actingAs($user)
            ->get(route('bookings.index', ['status' => 'Finished']))
            ->assertOk()
            ->assertSee('id="booking-page-next"', false)
            ->assertSee('const rowsPerPage = 10;', false)
            ->assertSee('Paged Customer 11')
            ->assertSee('statusFilter.addEventListener(\'change\'', false)
            ->assertViewHas('bookings', fn ($bookings): bool => $bookings->count() === 11);

        $this->assertSame(11, substr_count(
            $this->get(route('bookings.index'))->getContent(),
            'data-search-row data-status=',
        ));
    }

    public function test_booking_is_rejected_if_it_overlaps_or_is_within_two_hours_of_an_active_booking(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1500);
        $existingStart = now()->addDay()->setTime(8, 0);
        $existingEnd = $existingStart->copy()->addHours(4);
        $this->createBooking($car, $user, $existingStart, $existingEnd);

        $response = $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $car,
            $existingStart->copy()->addHours(2),
            $existingStart->copy()->addHours(3),
        ));

        $response->assertSessionHasErrors('start_datetime');
        $this->assertDatabaseCount('bookings', 1);

        $response = $this->post(route('bookings.store'), $this->bookingData(
            $car,
            $existingStart->copy()->subHours(2),
            $existingStart->copy()->subHour(),
        ));

        $response->assertSessionHasErrors('start_datetime');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_booking_is_allowed_when_exactly_two_hours_separate_reservations(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1500);
        $existingStart = now()->addDay()->setTime(8, 0);
        $existingEnd = $existingStart->copy()->addHours(2);
        $this->createBooking($car, $user, $existingStart, $existingEnd);

        $newStart = $existingEnd->copy()->addHours(2);
        $response = $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $car,
            $newStart,
            $newStart->copy()->addHour(),
        ));

        $response->assertRedirect(route('bookings.index'));
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_finished_booking_does_not_apply_grace_period_when_car_is_available(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1500);
        $existingStart = now()->addDay()->setTime(8, 0);
        $existingEnd = $existingStart->copy()->addHours(4);
        $this->createBooking($car, $user, $existingStart, $existingEnd, [
            'status' => 'Finished',
            'actual_return_datetime' => $existingStart->copy()->addHour(),
        ]);

        $newStart = $existingStart->copy()->addHour()->addMinutes(15);
        $this->actingAs($user)
            ->post(route('bookings.store'), $this->bookingData(
                $car,
                $newStart,
                $newStart->copy()->addHour(),
            ))
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_rate_engine_selects_duration_brackets_and_uses_custom_rates(): void
    {
        $user = User::factory()->create();
        $start = now()->addDay()->setTime(8, 0);
        $underTwelveCar = $this->createCar(['plate_number' => 'RATE-12']);
        $overTwelveCar = $this->createCar(['plate_number' => 'RATE-13']);
        $twentyFourHourCar = $this->createCar(['plate_number' => 'RATE-24']);

        $this->createRate($underTwelveCar, 'Within Davao', 'Under 12 Hours', 1800);
        $this->createRate($overTwelveCar, 'Within Davao', '12-24 Hours', 2400);
        $this->createRate($twentyFourHourCar, 'Within Davao', '12-24 Hours', 3000);

        foreach ([
            [$underTwelveCar, $start, $start->copy()->addHours(12), 1800],
            [$overTwelveCar, $start, $start->copy()->addHours(12)->addMinute(), 2400],
            [$twentyFourHourCar, $start, $start->copy()->addHours(24), 3000],
        ] as [$car, $bookingStart, $bookingEnd, $rate]) {
            $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($car, $bookingStart, $bookingEnd))
                ->assertRedirect(route('bookings.index'));

            $this->assertDatabaseHas('bookings', [
                'car_id' => $car->id,
                'base_rate' => $rate,
                'custom_rate' => null,
            ]);
        }

        $customCar = $this->createCar(['plate_number' => 'RATE-CUSTOM']);
        $customData = $this->bookingData(
            $customCar,
            $start->copy()->addDays(2),
            $start->copy()->addDays(2)->addHours(2),
        );
        $customData['destination_type'] = 'Custom';
        $customData['custom_rate'] = '2750.00';

        $this->post(route('bookings.store'), $customData)
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'car_id' => $customCar->id,
            'base_rate' => 0,
            'custom_rate' => 2750,
        ]);
    }

    public function test_rate_engine_rejects_missing_rates_but_accepts_long_durations(): void
    {
        $user = User::factory()->create();
        $car = $this->createCar();
        $start = now()->addDay()->setTime(8, 0);

        $response = $this->actingAs($user)->post(route('bookings.store'), $this->bookingData(
            $car,
            $start,
            $start->copy()->addHours(4),
        ));

        $response->assertSessionHasErrors('destination_type');
        $this->assertSame(
            'No rate configured for this car.',
            session('errors')->getBag('default')->first('destination_type'),
        );

        $this->createRate($car, 'Within Davao', '12-24 Hours', 2500);

        $this->post(route('bookings.store'), $this->bookingData(
            $car,
            $start,
            $start->copy()->addHours(25),
        ))->assertSessionHasErrors('destination_type');

        $this->assertDatabaseCount('bookings', 0);

        $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1500);

        $this->post(route('bookings.store'), $this->bookingData(
            $car,
            $start,
            $start->copy()->addHours(25),
        ))->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'base_rate' => 4000,
        ]);
    }

    public function test_long_bookings_loop_day_and_remainder_rates(): void
    {
        $user = User::factory()->create();

        foreach ([
            25 => 4200,
            36 => 4200,
            40 => 4800,
            48 => 4800,
            49 => 6600,
        ] as $durationHours => $expectedRate) {
            $car = $this->createCar(['plate_number' => 'LONG-'.$durationHours]);
            $this->createRate($car, 'Within Davao', 'Under 12 Hours', 1800);
            $this->createRate($car, 'Within Davao', '12-24 Hours', 2400);
            $start = now()->addDays($durationHours)->setTime(8, 0);

            $this->actingAs($user)
                ->post(route('bookings.store'), $this->bookingData(
                    $car,
                    $start,
                    $start->copy()->addHours($durationHours),
                ))
                ->assertRedirect(route('bookings.index'));

            $this->assertDatabaseHas('bookings', [
                'car_id' => $car->id,
                'base_rate' => $expectedRate,
            ]);
        }
    }

    private function createCar(array $attributes = []): Car
    {
        return Car::create(array_merge([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'BOOKING-1',
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ], $attributes));
    }

    private function createBooking(Car $car, User $user, Carbon $start, Carbon $end, array $attributes = []): Booking
    {
        return Booking::create(array_merge([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => 'Existing Customer',
            'customer_contact' => '555-1234',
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

    private function bookingData(Car $car, Carbon $start, Carbon $end): array
    {
        return [
            'car_id' => $car->id,
            'customer_name' => 'New Customer',
            'customer_contact' => '555-5678',
            'destination' => 'Davao City',
            'destination_type' => 'Within Davao',
            'start_datetime' => $start->format('Y-m-d\TH:i'),
            'end_datetime' => $end->format('Y-m-d\TH:i'),
            'rental_type' => 'Self-Drive',
        ];
    }
}
