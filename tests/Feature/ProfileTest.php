<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('Name')
            ->assertSee('Username')
            ->assertDontSee('Email');
    }

    public function test_profile_page_displays_accessibility_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Accessibility & Appearance')
            ->assertSee('font-size-preset')
            ->assertSee('Small')
            ->assertSee('Medium (Default)')
            ->assertSee('Large')
            ->assertSee('Extra Large')
            ->assertSee('Dark Mode');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'username' => 'updated-username',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('updated-username', $user->username);
    }

    public function test_profile_page_does_not_offer_account_deactivation(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertDontSee('Deactivate Account')
            ->assertDontSee('Delete Account');

        $this->actingAs($user)
            ->delete('/profile')
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => true,
        ]);
    }

}
