<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_car_and_booking_counts(): void
    {
        $user = User::factory()->create();
        $now = now();
        $carIds = [];

        foreach (range(1, 2) as $number) {
            $carIds[] = DB::table('cars')->insertGetId([
                'make' => 'Make '.$number,
                'model' => 'Model '.$number,
                'plate_number' => 'PLATE-'.$number,
                'seats' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $bookings = [
            [
                'status' => 'Ongoing',
                'customer_name' => 'Ended Ongoing Customer',
                'start_datetime' => $now->copy()->subHours(2),
                'end_datetime' => $now->copy()->subHour(),
            ],
            [
                'status' => 'Upcoming',
                'customer_name' => 'In Progress Customer',
                'start_datetime' => $now->copy()->subHour(),
                'end_datetime' => $now->copy()->addHour(),
            ],
            [
                'status' => 'Upcoming',
                'customer_name' => 'Expired Upcoming Customer',
                'start_datetime' => $now->copy()->subDays(2),
                'end_datetime' => $now->copy()->subDay(),
            ],
            [
                'status' => 'Upcoming',
                'customer_name' => 'Future Customer',
                'start_datetime' => $now->copy()->addDay(),
                'end_datetime' => $now->copy()->addDays(2),
            ],
            [
                'status' => 'Needs Attention',
                'customer_name' => 'Needs Attention Customer',
                'start_datetime' => $now->copy()->addDay(),
                'end_datetime' => $now->copy()->addDays(2),
            ],
            [
                'status' => 'Finished',
                'customer_name' => 'Finished Customer',
                'start_datetime' => $now->copy()->subDays(2),
                'end_datetime' => $now->copy()->subDay(),
            ],
        ];

        foreach ($bookings as $booking) {
            DB::table('bookings')->insert([
                'car_id' => $carIds[0],
                'created_by' => $user->id,
                'customer_name' => $booking['customer_name'],
                'customer_contact' => '555-0100',
                'destination_type' => 'Within Davao',
                'start_datetime' => $booking['start_datetime'],
                'end_datetime' => $booking['end_datetime'],
                'rental_type' => 'Self-Drive',
                'status' => $booking['status'],
                'base_rate' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('totalCars', 2)
            ->assertViewHas('activeBookings', 3)
            ->assertViewHas('upcomingBookings', 1)
            ->assertViewHas('alerts', fn ($alerts) => $alerts->count() === 3 && $alerts->total() === 3)
            ->assertSee('Needs Attention / Overdue Alerts')
            ->assertSee('Fleet Status')
            ->assertSee('Recent Activity')
            ->assertSee('Ended Ongoing Customer')
            ->assertSee('Expired Upcoming Customer')
            ->assertSee('Needs Attention Customer')
            ->assertSeeInOrder([
                'Upcoming Bookings',
                'Needs Attention / Overdue Alerts',
                'Fleet Status',
                'Recent Activity',
            ])
            ->assertDontSee('No alerts at this time.')
            ->assertDontSee('Manage Cars');

        $alertBookingId = DB::table('bookings')
            ->where('customer_name', 'Needs Attention Customer')
            ->value('id');
        $response->assertSee(route('bookings.show', $alertBookingId));
    }

    public function test_admin_dashboard_shows_quick_actions_without_manage_cars_button(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('New Booking')
            ->assertSee(route('bookings.create'))
            ->assertSee('Add Vehicle')
            ->assertSee(route('cars.create'))
            ->assertDontSee('Manage Cars')
            ->assertSee(route('bookings.index', ['status' => 'Ongoing']))
            ->assertSee(route('bookings.index', ['status' => 'Upcoming']));
    }

    public function test_dashboard_lists_enabled_fleet_with_derived_status_and_five_latest_logs(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);
        $now = now();
        $carIds = [];

        foreach ([
            ['PLATE-AVAILABLE', 'Available', false],
            ['PLATE-RENTED', 'Available', false],
            ['PLATE-UNAVAILABLE', 'Unavailable', false],
            ['PLATE-DISABLED', 'Available', true],
        ] as [$plate, $status, $isDisabled]) {
            $carIds[$plate] = DB::table('cars')->insertGetId([
                'make' => 'Fleet',
                'model' => $plate,
                'plate_number' => $plate,
                'seats' => 5,
                'status' => $status,
                'is_disabled' => $isDisabled,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('bookings')->insert([
            'car_id' => $carIds['PLATE-RENTED'],
            'created_by' => $user->id,
            'customer_name' => 'Current Customer',
            'customer_contact' => '555-0100',
            'destination_type' => 'Within Davao',
            'start_datetime' => $now->copy()->subHour(),
            'end_datetime' => $now->copy()->addHour(),
            'rental_type' => 'Self-Drive',
            'status' => 'Ongoing',
            'base_rate' => 100,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (range(1, 6) as $number) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'Updated Booking',
                'target_table' => 'bookings',
                'target_id' => $number,
                'details' => 'Activity '.$number,
                'created_at' => $now->copy()->addMinutes($number),
                'updated_at' => $now->copy()->addMinutes($number),
            ]);
        }

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('activeCars', fn ($cars) => $cars->count() === 3
                && ! $cars->contains(fn ($car) => $car->plate_number === 'PLATE-DISABLED'))
            ->assertViewHas('rentedCarIds', fn ($rentedIds) => $rentedIds->contains($carIds['PLATE-RENTED']))
            ->assertViewHas('recentActivity', fn ($logs) => $logs->count() === 5
                && $logs->first()->details === 'Activity 6'
                && $logs->first()->relationLoaded('user'))
            ->assertSee('PLATE-AVAILABLE')
            ->assertSee('PLATE-RENTED')
            ->assertSee('PLATE-UNAVAILABLE')
            ->assertDontSee('PLATE-DISABLED')
            ->assertSee('Available')
            ->assertSee('Rented')
            ->assertSee('Unavailable')
            ->assertSee('Activity 6')
            ->assertDontSee('Activity 1')
            ->assertDontSee('Add Vehicle');
    }

    public function test_dashboard_paginates_alerts_five_per_page(): void
    {
        $user = User::factory()->create();
        $now = now();
        $carId = DB::table('cars')->insertGetId([
            'make' => 'Toyota',
            'model' => 'Vios',
            'plate_number' => 'ALERT-PAGE',
            'seats' => 5,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (range(1, 7) as $number) {
            DB::table('bookings')->insert([
                'car_id' => $carId,
                'created_by' => $user->id,
                'customer_name' => 'Alert Customer '.$number,
                'customer_contact' => '555-0100',
                'destination_type' => 'Within Davao',
                'start_datetime' => $now->copy()->addDays($number),
                'end_datetime' => $now->copy()->addDays($number + 1),
                'rental_type' => 'Self-Drive',
                'status' => 'Needs Attention',
                'base_rate' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('alerts', fn ($alerts) => $alerts->count() === 5 && $alerts->total() === 7)
            ->assertSee('Alert Customer 1')
            ->assertSee('Alert Customer 5')
            ->assertDontSee('Alert Customer 6')
            ->assertSee('?page=2', false);

        $this->actingAs($user)
            ->get('/dashboard?page=2')
            ->assertOk()
            ->assertViewHas('alerts', fn ($alerts) => $alerts->count() === 2 && $alerts->total() === 7)
            ->assertSee('Alert Customer 6')
            ->assertSee('Alert Customer 7')
            ->assertDontSee('Alert Customer 1');
    }
}
