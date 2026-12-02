<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Tenant\Reports\FinancialReportController;
use App\Http\Controllers\Tenant\Reports\SalesReportController;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportOutletScopeService;
use App\Services\ReportPeriodService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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
            $this->assertLessThan(200000, strlen($pdf->getContent()), "Ukuran PDF {$type} melewati 200 KB");
        }
    }

    public function test_daily_pdf_is_small_and_lists_only_hours_with_activity(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Toko Harian']);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $this->sale($owner, 75000, '2026-10-15 10:00:00');

        foreach (['financial', 'sales'] as $type) {
            $request = Request::create('/', 'GET', ['period' => 'daily', 'date' => '2026-10-15']);
            $request->setUserResolver(fn () => $owner);
            $controller = $type === 'financial'
                ? app(FinancialReportController::class)
                : app(SalesReportController::class);
            $props = $controller->reportData($request, app(ReportOutletScopeService::class), app(ReportPeriodService::class));
            $this->assertCount(24, $props['chart']);
            $data = ['store' => $tenant->name, 'props' => $props];
            $html = view('reports.'.$type, $data)->render();
            $this->assertStringContainsString('10:00', $html);
            $this->assertStringNotContainsString('09:00', $html);
            $this->assertStringContainsString('Rp 75.000', $html);
            $emptyProps = $props;
            $emptyProps['chart'] = collect($props['chart'])->map(fn ($row) => array_merge((array) $row, ['transactions' => 0, 'expenses' => 0]))->all();
            $this->assertStringContainsString('Belum ada transaksi pada periode ini.', view('reports.'.$type, ['store' => $tenant->name, 'props' => $emptyProps])->render());
            $before = Pdf::loadView('reports.'.$type, $data)->setOption('isFontSubsettingEnabled', false)->output();
            $after = $this->actingAs($owner)->get(route("tenant.reports.{$type}.pdf", $request->query()));
            $after->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertLessThan(200000, strlen($after->getContent()));
            $this->assertLessThan(strlen($before), strlen($after->getContent()));
            fwrite(STDERR, "PDF {$type}: ".strlen($before).' -> '.strlen($after->getContent())." byte\n");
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
