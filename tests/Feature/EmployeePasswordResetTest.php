<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeePasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_random_temporary_password_for_employee(): void
    {
        [$owner, $employee] = $this->users();
        $oldPassword = $employee->password;

        $response = $this->actingAs($owner)->postJson(route('tenant.employees.reset-password', $employee));

        $response->assertOk()->assertJsonStructure(['password', 'username', 'store_name']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $employee->refresh();
        $this->assertTrue($employee->must_change_password);
        $this->assertNotSame($oldPassword, $employee->password);
        $this->assertTrue(Hash::check($response->json('password'), $employee->password));
    }

    public function test_non_owner_cannot_reset_employee_password(): void
    {
        [, $employee] = $this->users();

        $this->actingAs($employee)
            ->postJson(route('tenant.employees.reset-password', $employee))
            ->assertForbidden();
    }

    public function test_owner_cannot_reset_employee_from_another_tenant(): void
    {
        [$owner] = $this->users();
        [, $otherEmployee] = $this->users();

        $this->actingAs($owner)
            ->postJson(route('tenant.employees.reset-password', $otherEmployee))
            ->assertForbidden();
    }

    public function test_reset_action_rejects_owner_target(): void
    {
        [$owner] = $this->users();

        $this->actingAs($owner)
            ->postJson(route('tenant.employees.reset-password', $owner))
            ->assertForbidden();
    }

    public function test_manual_password_change_requires_change_and_empty_password_preserves_current_password(): void
    {
        [$owner, $employee] = $this->users();
        $data = [
            'name' => $employee->name,
            'username' => $employee->username,
            'employee_role_id' => null,
        ];

        $this->actingAs($owner)->put(route('tenant.employees.update', $employee), $data + ['password' => 'password-baru']);
        $employee->refresh();
        $changedPassword = $employee->password;
        $this->assertTrue($employee->must_change_password);
        $this->assertTrue(Hash::check('password-baru', $changedPassword));

        $employee->forceFill(['must_change_password' => false])->save();
        $this->actingAs($owner)->put(route('tenant.employees.update', $employee), $data + ['password' => '']);
        $employee->refresh();
        $this->assertSame($changedPassword, $employee->password);
        $this->assertFalse($employee->must_change_password);
    }

    private function users(): array
    {
        $tenant = Tenant::factory()->create();

        return [
            User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]),
            User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Employee]),
        ];
    }
}
