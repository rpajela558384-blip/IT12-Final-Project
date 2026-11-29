<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_navigation_includes_admin_links(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Calendar')
            ->assertSee(route('calendar.index'))
            ->assertSee('Bookings')
            ->assertSee(route('bookings.index'))
            ->assertSee('Users')
            ->assertSee(route('users.index'))
            ->assertSee('Reports')
            ->assertSee(route('reports.index'))
            ->assertSee('Audit Logs');

        self::assertSame(1, preg_match('/<a\b[^>]*>\s*Cars\s*<\/a>/', $response->getContent()));
    }

    public function test_non_admin_navigation_hides_admin_links(): void
    {
        $staff = User::factory()->create(['role' => 'Staff']);

        $response = $this->actingAs($staff)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Calendar')
            ->assertSee(route('calendar.index'))
            ->assertSee('Bookings')
            ->assertSee(route('bookings.index'))
            ->assertDontSee('Users')
            ->assertSee('Reports')
            ->assertSee(route('reports.index'));

        self::assertSame(0, preg_match('/<a\b[^>]*>\s*Cars\s*<\/a>/', $response->getContent()));
        self::assertSame(0, preg_match('/<a\b[^>]*>\s*Audit Logs\s*<\/a>/', $response->getContent()));
    }
}
