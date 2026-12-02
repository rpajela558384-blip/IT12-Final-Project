<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_only_the_admin_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame('Redmond', $admin->name);
        $this->assertSame('Admin', $admin->role);
        $this->assertTrue(Hash::check('admin123', $admin->password));
        $this->assertSame(1, User::count());
        $this->assertSame(0, Car::count());
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('car_rates', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
