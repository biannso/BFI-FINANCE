<?php

namespace Tests\Feature;

use App\Models\AtkItem;
use App\Models\NeedRequest;
use App\Models\NeedRequestItem;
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

    public function test_support_staff_can_request_catalog_items_with_zero_stock(): void
    {
        $support = $this->account('support_staff', 'Bandung');
        $item = AtkItem::create([
            'code' => 'ATK-ZERO-001',
            'name' => 'Map Arsip Khusus',
            'category' => 'Perlengkapan Arsip',
            'unit' => 'Buah',
            'stock' => 0,
            'minimum_stock' => 5,
            'status' => 'active',
            'created_by' => $support->id,
        ]);

        $this->actingAs($support)
            ->get('/kebutuhan-atk')
            ->assertOk()
            ->assertSee('Cari dan pilih barang')
            ->assertSee('Map Arsip Khusus')
            ->assertSee('items[0][atk_item_id]');

        $response = $this->post('/kebutuhan-atk', [
            'department' => 'Finance',
            'required_on' => now()->addWeek()->toDateString(),
            'reason' => 'Kebutuhan perlengkapan arsip untuk operasional.',
            'items' => [[
                'atk_item_id' => $item->id,
                'quantity' => 2,
                'note' => 'Untuk pengarsipan dokumen',
            ]],
        ]);

        $needRequest = NeedRequest::query()->where('user_id', $support->id)->firstOrFail();

        $response->assertRedirect('/kebutuhan-atk/'.$needRequest->id);
        $this->assertDatabaseHas('need_request_items', [
            'need_request_id' => $needRequest->id,
            'atk_item_id' => $item->id,
            'item_name' => 'Map Arsip Khusus',
            'unit' => 'Buah',
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('atk_items', [
            'id' => $item->id,
            'stock' => 0,
        ]);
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
            ->assertSee('Tolak Pengajuan')
            ->assertSee('Setujui dan Kurangi Stok');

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

    public function test_operational_staff_only_sees_reject_action_when_requested_item_stock_is_empty(): void
    {
        $operational = $this->account('operational_staff', 'Bandung');
        $requester = $this->account('support_staff', 'Bandung');
        $item = AtkItem::create([
            'code' => 'ATK-EMPTY-001',
            'name' => 'Map Arsip Kosong',
            'category' => 'Perlengkapan Arsip',
            'unit' => 'Buah',
            'stock' => 0,
            'minimum_stock' => 5,
            'status' => 'active',
            'created_by' => $operational->id,
        ]);
        $needRequest = $this->needRequest($requester);
        NeedRequestItem::create([
            'need_request_id' => $needRequest->id,
            'atk_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => $item->unit,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($operational)->get('/support/inspections/'.$needRequest->id);

        $response->assertOk()
            ->assertSee('0 Buah')
            ->assertSee('Tolak Pengajuan')
            ->assertDontSee('Sesuai, Teruskan ke Manager')
            ->assertDontSee('Perlu Revisi');
    }

    public function test_operational_staff_cannot_approve_a_request_when_item_stock_is_empty(): void
    {
        $operational = $this->account('operational_staff', 'Bandung');
        $requester = $this->account('support_staff', 'Bandung');
        $item = AtkItem::create([
            'code' => 'ATK-EMPTY-002',
            'name' => 'Map Arsip Kosong',
            'category' => 'Perlengkapan Arsip',
            'unit' => 'Buah',
            'stock' => 0,
            'minimum_stock' => 5,
            'status' => 'active',
            'created_by' => $operational->id,
        ]);
        $needRequest = $this->needRequest($requester);
        NeedRequestItem::create([
            'need_request_id' => $needRequest->id,
            'atk_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => $item->unit,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($operational)->post('/support/inspections/'.$needRequest->id, [
            'inspection_status' => 'checked',
            'inspection_note' => 'Kebutuhan sudah diperiksa sesuai prosedur.',
        ]);

        $response->assertSessionHasErrors([
            'inspection_status' => 'Stok tidak mencukupi untuk: Map Arsip Kosong. Pengajuan hanya dapat ditolak sampai stok tersedia.',
        ]);
        $this->assertDatabaseHas('need_requests', [
            'id' => $needRequest->id,
            'inspection_status' => 'pending',
            'inspected_by' => null,
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'need_request_inspected',
            'entity_id' => $needRequest->id,
        ]);
    }

    public function test_operational_staff_approves_available_need_and_deducts_stock_immediately(): void
    {
        $operational = $this->account('operational_staff', 'Bandung');
        $requester = $this->account('support_staff', 'Bandung');
        $item = AtkItem::create(['code' => 'ATK-AVAILABLE-01', 'name' => 'Kertas Tersedia', 'category' => 'Kertas', 'unit' => 'Rim', 'stock' => 8, 'minimum_stock' => 2, 'status' => 'active', 'created_by' => $operational->id]);
        $needRequest = $this->needRequest($requester);
        NeedRequestItem::create(['need_request_id' => $needRequest->id, 'atk_item_id' => $item->id, 'item_name' => $item->name, 'unit' => $item->unit, 'quantity' => 3]);

        $this->actingAs($operational)->post('/support/inspections/'.$needRequest->id, ['inspection_status' => 'checked', 'inspection_note' => 'Stok tersedia dan kebutuhan sesuai.'])->assertRedirect('/support/inspections/'.$needRequest->id);

        $this->assertDatabaseHas('need_requests', ['id' => $needRequest->id, 'status' => 'approved', 'inspection_status' => 'checked']);
        $this->assertDatabaseHas('atk_items', ['id' => $item->id, 'stock' => 5]);
        $this->assertDatabaseHas('stock_mutations', ['atk_item_id' => $item->id, 'quantity_change' => -3, 'stock_before' => 8, 'stock_after' => 5]);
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
