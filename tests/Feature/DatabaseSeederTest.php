<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_or_updates_the_admin_user(): void
    {
        config(['app.admin_password' => 'seed-test-password']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame('Redmond', $admin->name);
        $this->assertSame('Admin', $admin->role);
        $this->assertTrue(Hash::check('seed-test-password', $admin->password));

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('username', 'admin')->count());
    }
}
