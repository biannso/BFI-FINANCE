<?php

namespace Tests\Feature;

use App\Models\NeedRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportStaffDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_dashboard_displays_need_entry_and_own_requests(): void
    {
        $support = $this->account('support_staff', 'Bandung');
        $response = $this->actingAs($support)->get('/dashboard/support');

        $response->assertOk()->assertSee('Catat Kebutuhan ATK');
    }

    public function test_support_staff_and_operational_staff_permissions_remain_separate(): void
    {
        $support = $this->account('support_staff', 'Bandung');
        $operational = $this->account('operational_staff', 'Bandung');

        $this->actingAs($support)->get('/support/inspections')->assertForbidden();
        $this->actingAs($operational)->post('/kebutuhan-atk', [])->assertForbidden();
    }

    public function test_support_can_reinspect_a_request_marked_for_revision(): void
    {
        $support = $this->account('operational_staff', 'Bandung');
        $requester = $this->account('support_staff', 'Bandung');
        $needRequest = $this->needRequest($requester, ['inspection_status' => 'needs_revision', 'inspection_note' => 'Jumlah perlu dikonfirmasi.']);

        $this->actingAs($support)
            ->get('/support/inspections/'.$needRequest->id)
            ->assertOk()
            ->assertSee('Perlu revisi')
            ->assertSee('Sesuai, Teruskan ke Manager');

        $this->post('/support/inspections/'.$needRequest->id, [
            'inspection_status' => 'checked',
            'inspection_note' => 'Jumlah dan alasan sudah sesuai.',
        ])->assertRedirect('/support/inspections/'.$needRequest->id);

        $this->assertDatabaseHas('need_requests', [
            'id' => $needRequest->id,
            'inspection_status' => 'checked',
            'inspection_note' => 'Jumlah dan alasan sudah sesuai.',
            'inspected_by' => $support->id,
        ]);
    }

    public function test_support_workspace_pages_render_without_blade_errors(): void
    {
        $support = $this->account('operational_staff', 'Bandung');

        $this->actingAs($support);

        foreach ([
            '/dashboard/operational',
            '/support/items',
            '/support/items/create',
            '/support/inspections',
            '/support/procurement',
            '/operational/receipts',
            '/operational/stock',
            '/operational/assets',
            '/support/vendors',
            '/operational/direct-purchases',
            '/operational/reports',
            '/operational/activity',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    private function account(string $role, string $branch): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'company_name' => $branch,
            'username' => $role.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function needRequest(User $user, array $overrides = []): NeedRequest
    {
        return NeedRequest::create(array_merge([
            'user_id' => $user->id,
            'department' => 'Finance',
            'required_on' => now()->addWeek()->toDateString(),
            'reason' => 'Kebutuhan ATK untuk operasional.',
            'status' => 'submitted',
            'inspection_status' => 'pending',
        ], $overrides));
    }
}
