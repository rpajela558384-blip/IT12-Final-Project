<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_displays_selected_month_bookings_and_model_colors(): void
    {
        $user = User::factory()->create();
        $vios = $this->createCar('Vios', 'CAL-VIOS');
        $avanza = $this->createCar('Avanza', 'CAL-AVANZA');
        $navara = $this->createCar('Navara', 'CAL-NAVARA');
        $outsideMonth = $this->createCar('Vios', 'CAL-JUNE');

        $this->createBooking($vios, $user, '2026-05-10 09:00:00', 'John Doe');
        $this->createBooking($avanza, $user, '2026-05-11 09:00:00', 'Jane Doe');
        $this->createBooking($navara, $user, '2026-05-12 09:00:00', 'Sam Doe');
        $this->createBooking($outsideMonth, $user, '2026-06-02 09:00:00', 'June Customer');
        $multiDayBooking = $this->createBooking(
            $vios,
            $user,
            '2026-04-30 22:00:00',
            'Multi-day Customer',
            '2026-05-02 01:30:00',
        );
        $finishedBooking = $this->createBooking($vios, $user, '2026-05-14 09:00:00', 'Finished Customer');
        $finishedBooking->update(['status' => 'Finished']);
        $cancelledBooking = $this->createBooking($avanza, $user, '2026-05-15 09:00:00', 'Cancelled Customer');
        $cancelledBooking->update(['status' => 'Cancelled']);

        $response = $this->actingAs($user)->get(route('calendar.index', ['month' => 5, 'year' => 2026]));

        $response->assertOk()
            ->assertSee('May 2026')
            ->assertSee('Fri')
            ->assertSee('&lt;', false)
            ->assertSee('&gt;', false)
            ->assertSee('Vios - John Doe')
            ->assertSee('Avanza - Jane Doe')
            ->assertSee('Navara - Sam Doe')
            ->assertSee('Vios - Multi-day Customer')
            ->assertDontSee('June Customer')
            ->assertSee('bg-blue-100', false)
            ->assertSee('bg-green-100', false)
            ->assertSee('bg-orange-100', false)
            ->assertDontSee('Finished Customer')
            ->assertDontSee('Cancelled Customer')
            ->assertSee('Customer: John Doe | Car: Toyota Vios | Time: May 10, 2026 9:00 AM - May 10, 2026 11:00 AM', false)
            ->assertSee(route('calendar.index', ['month' => 4, 'year' => 2026]))
            ->assertSee(route('calendar.index', ['month' => 6, 'year' => 2026]))
            ->assertSee(route('bookings.show', Booking::where('customer_name', 'John Doe')->value('id')))
            ->assertViewHas('daysInMonth', 31)
            ->assertViewHas('startDayOfWeek', 5)
            ->assertViewHas('bookingsByDay', function (array $bookingsByDay) use ($multiDayBooking): bool {
                $bookingIdsForDay = fn (int $day): array => array_map(
                    static fn (Booking $booking): int => $booking->id,
                    $bookingsByDay[$day],
                );

                return in_array($multiDayBooking->id, $bookingIdsForDay(1), true)
                    && in_array($multiDayBooking->id, $bookingIdsForDay(2), true)
                    && ! in_array($multiDayBooking->id, $bookingIdsForDay(3), true);
            });
    }

    public function test_calendar_rejects_an_invalid_month(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('calendar.index', ['month' => 13, 'year' => 2026]))
            ->assertSessionHasErrors('month');
    }

    private function createCar(string $model, string $plateNumber): Car
    {
        return Car::create([
            'make' => 'Toyota',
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
        string $start,
        string $customerName,
        ?string $end = null,
        string $status = 'Upcoming',
    ): Booking {
        $startDate = Carbon::parse($start);

        return Booking::create([
            'car_id' => $car->id,
            'created_by' => $user->id,
            'customer_name' => $customerName,
            'customer_contact' => '555-1234',
            'destination_type' => 'Within Davao',
            'start_datetime' => $startDate,
            'end_datetime' => $end !== null ? Carbon::parse($end) : $startDate->copy()->addHours(2),
            'rental_type' => 'Self-Drive',
            'status' => $status,
            'base_rate' => 1500,
        ]);
    }
}
