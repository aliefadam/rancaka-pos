<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ReportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_uses_selected_period_and_tenant_scope_for_both_reports(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Toko Mawar']);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $other = Tenant::factory()->create();
        $outsider = User::factory()->create(['tenant_id' => $other->id, 'role' => UserRole::Owner]);
        $this->sale($owner, 123456, '2026-10-15 10:00:00');
        $this->sale($owner, 50000, '2026-11-15 10:00:00');
        $this->sale($outsider, 900000, '2026-10-15 10:00:00');

        $renderer = Pdf::getFacadeRoot();
        foreach (['financial' => 'laporan-untung-rugi.pdf', 'sales' => 'laporan-penjualan.pdf'] as $type => $filename) {
            Pdf::shouldReceive('loadView')->once()->with('reports.'.$type, Mockery::on(function ($data) use ($type) {
                $this->assertSame('central', $data['props']['outletScope']['value']);
                $this->assertSame(1, $data['props']['summary']['transactionCount']);
                $this->assertSame(123456, $data['props']['summary'][$type === 'financial' ? 'revenueValue' : 'revenue']);
                $html = view('reports.'.$type, $data)->render();
                $this->assertStringContainsString('Toko Mawar', $html);
                $this->assertStringContainsString('Oktober 2026', $html);
                $this->assertStringContainsString('Rp 123.456', $html);
                $this->assertStringNotContainsString('Rp 50.000', $html);
                $this->assertStringNotContainsString('Rp 900.000', $html);

                return true;
            }))->andReturnUsing(fn ($view, $data) => $renderer->loadView($view, $data));

            $pdf = $this->actingAs($owner)->get(route("tenant.reports.{$type}.pdf", [
                'period' => 'monthly', 'month' => '2026-10', 'scope' => 'combined',
            ]));
            $pdf->assertOk()->assertHeader('content-type', 'application/pdf')->assertDownload($filename);
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
    }

    public function test_pdf_routes_apply_the_same_permissions_as_the_reports(): void
    {
        $tenant = Tenant::factory()->create();
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'permissions' => []]);
        $employee = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Employee, 'employee_role_id' => $role->id]);

        foreach (['financial' => 'financial-reports.view', 'sales' => 'transactions.view'] as $type => $permission) {
            $this->actingAs($employee)->get(route("tenant.reports.{$type}.pdf"))->assertForbidden();
            $role->update(['permissions' => [$permission]]);
            $this->actingAs($employee->fresh())->get(route("tenant.reports.{$type}.pdf"))
                ->assertOk()->assertHeader('content-type', 'application/pdf');
            $role->update(['permissions' => []]);
        }
    }

    private function sale(User $user, int $total, string $date): void
    {
        $transaction = Transaction::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'invoice_number' => 'TRX-'.uniqid(),
            'status' => TransactionStatus::Completed,
            'payment_method' => PaymentMethod::Cash,
            'subtotal' => $total,
            'total' => $total,
        ]);
        $transaction->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();
    }
}
