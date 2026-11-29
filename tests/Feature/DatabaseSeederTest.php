<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarRate;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_users_and_multi_day_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame('Redmond', $admin->name);
        $this->assertSame('Admin', $admin->role);
        $this->assertTrue(Hash::check('password123', $admin->password));
        $this->assertSame(3, User::count());
        $this->assertSame(3, Car::count());
        $this->assertSame(12, CarRate::count());

        foreach (['Upcoming', 'Ongoing', 'Overdue', 'Finished'] as $status) {
            $this->assertSame(5, Booking::where('status', $status)->count());
        }

        $this->assertSame(0, Booking::where('status', 'Needs Attention')->count());
        $this->assertSame(3, Car::where('status', 'Available')->count());

        $customerNames = ['John Smith', 'Maria Santos', 'David Cruz', 'Sarah Johnson', 'Michael Tan', 'Anna Reyes'];
        $this->assertSame(0, Booking::whereNotIn('customer_name', $customerNames)->count());
        $this->assertSame(0, Booking::whereNotNull('driver_name')->whereNotIn('driver_name', $customerNames)->count());
        $this->assertSame(
            2,
            Booking::where('status', 'Overdue')->whereNotNull('extra_charge_computed')->where('is_waived', false)->count(),
        );
        $this->assertSame(2, Booking::where('status', 'Finished')->where('is_waived', true)->count());
        foreach (Booking::orderBy('car_id')->orderBy('start_datetime')->get()->groupBy('car_id') as $carBookings) {
            for ($index = 1; $index < $carBookings->count(); $index++) {
                $previousEnd = Carbon::parse($carBookings[$index - 1]->end_datetime)->addHours(2);
                $nextStart = Carbon::parse($carBookings[$index]->start_datetime);

                $this->assertLessThanOrEqual($nextStart->getTimestamp(), $previousEnd->getTimestamp());
            }
        }

        foreach (['Upcoming', 'Ongoing'] as $status) {
            $multiDayCount = Booking::where('status', $status)
                ->get()
                ->filter(function ($booking): bool {
                    $durationDays = Carbon::parse($booking->start_datetime)
                        ->diffInHours(Carbon::parse($booking->end_datetime)) / 24;

                    return $durationDays >= 3 && $durationDays <= 5;
                })
                ->count();

            $this->assertGreaterThanOrEqual(2, $multiDayCount);
        }

        $this->assertSame(10, AuditLog::count());
    }
}
