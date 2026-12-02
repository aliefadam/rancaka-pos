<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFormCategoryCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_category_for_immediate_product_form_selection(): void
    {
        $employee = $this->employeeWithPermissions(['products.create', 'categories.create']);

        $this->actingAs($employee)
            ->from(route('tenant.products.index'))
            ->postJson(route('tenant.categories.store'), [
                'name' => 'Minuman Dingin',
                'icon' => 'fi-rr-tags',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertExactJson([
                'id' => 1,
                'name' => 'Minuman Dingin',
            ]);

        $this->assertDatabaseHas('categories', [
            'tenant_id' => $employee->tenant_id,
            'name' => 'Minuman Dingin',
        ]);
    }

    public function test_employee_without_category_create_permission_cannot_create_from_product_form(): void
    {
        $employee = $this->employeeWithPermissions(['products.create']);

        $this->actingAs($employee)
            ->postJson(route('tenant.categories.store'), [
                'name' => 'Tidak Diizinkan',
                'icon' => 'fi-rr-tags',
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('categories', ['name' => 'Tidak Diizinkan']);
    }

    public function test_inline_creation_returns_validation_errors_without_leaving_form(): void
    {
        $employee = $this->employeeWithPermissions(['categories.create']);

        $this->actingAs($employee)
            ->postJson(route('tenant.categories.store'), ['name' => '', 'icon' => 'fi-rr-tags'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_regular_category_creation_keeps_its_redirect(): void
    {
        $employee = $this->employeeWithPermissions(['categories.create']);

        $this->actingAs($employee)
            ->post(route('tenant.categories.store'), ['name' => 'Makanan', 'icon' => 'fi-rr-tags'])
            ->assertRedirect(route('tenant.categories.index'))
            ->assertSessionHasNoErrors();
    }

    /** @param array<int, string> $permissions */
    private function employeeWithPermissions(array $permissions): User
    {
        $tenant = Tenant::factory()->create();
        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pegawai',
            'permissions' => $permissions,
        ]);

        return User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Employee,
            'employee_role_id' => $role->id,
        ]);
    }
}
