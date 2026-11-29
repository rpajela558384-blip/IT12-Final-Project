<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_audit_logs_newest_first_with_users_loaded_and_ten_per_page(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        foreach (range(1, 11) as $number) {
            AuditLog::create([
                'user_id' => $admin->id,
                'action' => 'Action '.$number,
                'target_table' => 'cars',
                'target_id' => $number,
                'details' => 'Details '.$number,
                'created_at' => now()->addSeconds($number),
                'updated_at' => now()->addSeconds($number),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Action 11')
            ->assertSee($admin->name)
            ->assertSee('Cars #11')
            ->assertSee('Details 11')
            ->assertSee('page=2', false)
            ->assertViewHas('auditLogs', fn ($logs): bool => $logs->count() === 10
                && $logs->first()->action === 'Action 11'
                && $logs->last()->action === 'Action 2'
                && $logs->hasMorePages()
                && $logs->first()->relationLoaded('user'));
    }

    public function test_staff_cannot_view_audit_logs(): void
    {
        $staff = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($staff)
            ->get(route('audit-logs.index'))
            ->assertForbidden();
    }
}
