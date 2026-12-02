<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user_with_the_default_password(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Add New User')
            ->assertSee('Username')
            ->assertSee('Reset Password')
            ->assertDontSee('Deactivate');

        $response = $this->post(route('users.store'), [
            'name' => 'Casey Staff',
            'username' => 'casey',
            'role' => 'Staff',
        ]);

        $response->assertRedirect(route('users.index'));
        $user = User::where('username', 'casey')->firstOrFail();
        $this->assertSame('Casey Staff', $user->name);
        $this->assertSame('Staff', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_admin_can_update_user_name_username_and_role(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['username' => 'old-name', 'role' => 'Staff']);

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'name' => 'Updated Name',
                'username' => 'updated-name',
                'role' => 'Admin',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'username' => 'updated-name',
            'role' => 'Admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_deactivate_another_user_without_deleting_the_record(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['username' => 'to-disable']);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_reactivate_an_inactive_user(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create([
            'username' => 'reactivate-user',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Activate')
            ->assertDontSee('Deactivate');

        $this->patch(route('users.activate', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertSessionHasErrors([
                'user' => 'You cannot deactivate your own account',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_change_their_own_role_even_when_another_admin_exists(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'role' => 'Staff',
            ])
            ->assertSessionHasErrors([
                'role' => 'You cannot change your own role.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'Admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['username' => 'password-reset-user']);

        $this->actingAs($admin)
            ->patch(route('users.reset-password', $user))
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password123', $user->refresh()->password));
    }

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($staff)
            ->get(route('users.index'))
            ->assertForbidden();
    }
}
