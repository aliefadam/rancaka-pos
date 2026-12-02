<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockTransfer;
use App\Models\Tenant;
use App\Models\TenantBranchRelationship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StockTransferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_can_dispatch_and_branch_can_receive_mapped_product(): void
    {
        [$central, $centralOwner, $branch, $branchOwner, $source, $destination] = $this->networkProducts();

        $response = $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $branch->id,
            'note' => 'Restock akhir pekan',
            'items' => [['product_id' => $source->id, 'quantity' => 4]],
        ]);

        $transfer = StockTransfer::firstOrFail();
        $response->assertRedirect(route('tenant.stock-transfers.show', $transfer));
        $this->assertSame(6, (int) $source->fresh()->stock);
        $this->assertSame(1, $transfer->items()->count());
        $this->assertDatabaseHas('stock_movements', [
            'tenant_id' => $central->id, 'type' => StockMovementType::TransferOut->value, 'quantity' => -4,
        ]);

        $this->actingAs($branchOwner)->post(route('tenant.stock-transfers.receive', $transfer))->assertSessionHasNoErrors();
        $this->assertSame('received', $transfer->fresh()->status);
        $this->assertSame(5, (int) $destination->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'tenant_id' => $branch->id, 'type' => StockMovementType::TransferIn->value, 'quantity' => 4,
        ]);

        $this->actingAs($branchOwner)->post(route('tenant.stock-transfers.receive', $transfer))->assertSessionHasErrors('transfer');
        $this->assertSame(5, (int) $destination->fresh()->stock);
    }

    public function test_sender_can_cancel_in_transit_transfer_and_stock_is_returned(): void
    {
        [, $centralOwner, $branch, , $source] = $this->networkProducts();
        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $branch->id,
            'items' => [['product_id' => $source->id, 'quantity' => 3]],
        ]);
        $transfer = StockTransfer::firstOrFail();

        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.cancel', $transfer), ['reason' => 'Salah tujuan'])->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $transfer->fresh()->status);
        $this->assertSame(10, (int) $source->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['type' => StockMovementType::TransferReturn->value, 'quantity' => 3]);
    }

    public function test_recipient_can_reject_and_stock_returns_to_sender(): void
    {
        [, $centralOwner, $branch, $branchOwner, $source, $destination] = $this->networkProducts();
        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $branch->id,
            'items' => [['product_id' => $source->id, 'quantity' => 2]],
        ]);
        $transfer = StockTransfer::firstOrFail();

        $this->actingAs($branchOwner)->post(route('tenant.stock-transfers.reject', $transfer), ['reason' => 'Kemasan rusak'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $transfer->fresh()->status);
        $this->assertSame(10, (int) $source->fresh()->stock);
        $this->assertSame(1, (int) $destination->fresh()->stock);
    }

    public function test_transfer_rejects_insufficient_stock_unmapped_product_and_other_network(): void
    {
        [$central, $centralOwner, $branch, , $source] = $this->networkProducts();
        $other = Tenant::factory()->create(['tenant_type' => 'central', 'branch_network_code' => 'OTHER-NET']);

        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $branch->id,
            'items' => [['product_id' => $source->id, 'quantity' => 99]],
        ])->assertSessionHasErrors('items');
        $this->assertSame(10, (int) $source->fresh()->stock);

        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $other->id,
            'items' => [['product_id' => $source->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('destination_tenant_id');
        $this->assertDatabaseCount('stock_transfers', 0);
        $this->assertSame($central->id, $source->tenant_id);
    }

    public function test_non_participant_cannot_view_or_process_transfer(): void
    {
        [, $centralOwner, $branch, , $source] = $this->networkProducts();
        $this->actingAs($centralOwner)->post(route('tenant.stock-transfers.store'), [
            'destination_tenant_id' => $branch->id,
            'items' => [['product_id' => $source->id, 'quantity' => 1]],
        ]);
        $transfer = StockTransfer::firstOrFail();
        $outsiderTenant = Tenant::factory()->create();
        $outsider = User::factory()->create(['tenant_id' => $outsiderTenant->id, 'role' => UserRole::Owner]);

        $this->actingAs($outsider)->get(route('tenant.stock-transfers.show', $transfer))->assertForbidden();
        $this->actingAs($outsider)->post(route('tenant.stock-transfers.receive', $transfer))->assertForbidden();
    }

    public function test_direct_index_without_branches_shares_hidden_navigation_and_friendly_message(): void
    {
        $this->withoutVite();

        foreach (['standalone', 'central', 'branch'] as $type) {
            $tenant = Tenant::factory()->create(['tenant_type' => $type]);
            $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

            $this->actingAs($owner)->get(route('tenant.stock-transfers.index'))
                ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/StockTransfers/Index')
                ->where('auth.network.has_active_branches', false)
                ->where('branchMessage', 'Fitur ini untuk toko yang punya cabang.')
                ->has('destinations', 0));
        }
    }

    public function test_only_active_relationships_show_transfer_navigation_for_head_and_branch(): void
    {
        [$central, $owner, $branch, $branchOwner] = $this->networkProducts();
        $relationship = TenantBranchRelationship::firstOrFail();

        foreach (['pending_parent_approval', 'pending_admin_approval', 'approved_pending_billing', 'exit_requested', 'detached_pending', 'detached', 'rejected', 'active'] as $status) {
            $relationship->update(['status' => $status, 'billing_effective_at' => now()->addMonth()]);
            $this->assertSame($status, $relationship->fresh()->status);
            foreach ([$owner, $branchOwner] as $user) {
                $user->unsetRelation('tenant');
                $this->actingAs($user)->get(route('tenant.stock-transfers.index'))
                    ->assertOk()->assertInertia(fn (Assert $page) => $page
                    ->where('auth.network.has_active_branches', $status === 'active')
                    ->where('branchMessage', $status === 'active' ? null : 'Fitur ini untuk toko yang punya cabang.'));
            }
        }

        // A stale relationship must not expose the menu after a tenant becomes independent.
        $branch->update(['tenant_type' => 'standalone']);
        $this->actingAs($branchOwner->fresh())->get(route('tenant.stock-transfers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.network.has_active_branches', false));
    }

    public function test_transfer_index_keeps_employee_view_and_create_permissions_separate(): void
    {
        [$central] = $this->networkProducts();
        $role = Role::create(['tenant_id' => $central->id, 'name' => 'Petugas stok', 'permissions' => []]);
        $employee = User::factory()->create([
            'tenant_id' => $central->id, 'role' => UserRole::Employee, 'employee_role_id' => $role->id,
        ]);
        $this->actingAs($employee)->get(route('tenant.stock-transfers.index'))->assertForbidden();

        $role->update(['permissions' => ['stock-transfers.view']]);
        $this->actingAs($employee->fresh())->get(route('tenant.stock-transfers.index'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.network.has_active_branches', true)
            ->where('auth.permissions', ['stock-transfers.view']));
        $this->actingAs($employee->fresh())->post(route('tenant.stock-transfers.store'), [])->assertForbidden();
    }

    /** @return array{Tenant, User, Tenant, User, Product, Product} */
    private function networkProducts(): array
    {
        $central = Tenant::factory()->create(['tenant_type' => 'central', 'branch_network_code' => 'TRANSFER-NET']);
        $centralOwner = User::factory()->create(['tenant_id' => $central->id, 'role' => UserRole::Owner]);
        $branch = Tenant::factory()->create(['tenant_type' => 'branch']);
        $branchOwner = User::factory()->create(['tenant_id' => $branch->id, 'role' => UserRole::Owner]);
        TenantBranchRelationship::create([
            'parent_tenant_id' => $central->id, 'branch_tenant_id' => $branch->id,
            'network_code_used' => $central->branch_network_code, 'status' => 'active',
            'requested_at' => now()->subMonth(), 'parent_approved_at' => now()->subMonth(),
            'admin_approved_at' => now()->subMonth(), 'billing_effective_at' => now()->subDay(),
        ]);
        $centralCategory = Category::factory()->create(['tenant_id' => $central->id]);
        $branchCategory = Category::factory()->create(['tenant_id' => $branch->id, 'source_category_id' => $centralCategory->id]);
        $source = Product::factory()->create(['tenant_id' => $central->id, 'category_id' => $centralCategory->id, 'name' => 'Kopi Botol', 'stock' => 10, 'cost' => 5000]);
        $destination = Product::factory()->create(['tenant_id' => $branch->id, 'category_id' => $branchCategory->id, 'source_product_id' => $source->id, 'name' => 'Kopi Botol', 'stock' => 1, 'cost' => 4000]);

        return [$central, $centralOwner, $branch, $branchOwner, $source, $destination];
    }
}
