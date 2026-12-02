<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpenseDetailsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rollback_fills_null_details_and_preserves_audit_columns_and_foreign_keys(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
        ]);
        $expense = Expense::create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'expense_date' => today(),
            'category' => 'Operasional',
            'amount' => 50000,
            'deleted_by' => $owner->id,
            'delete_reason' => 'Catatan audit',
        ]);
        // Sertakan baris yang sudah dihapus agar rollback juga melindungi data audit.
        DB::table('expenses')->where('id', $expense->id)->update(['deleted_at' => now()]);
        $columnsBefore = DB::select('PRAGMA table_info(expenses)');
        $foreignKeysBefore = collect(DB::select('PRAGMA foreign_key_list(expenses)'))
            ->map(fn ($key) => [$key->from, $key->table, $key->to, $key->on_delete])
            ->sort()->values()->all();
        $migration = require database_path('migrations/2026_12_02_000000_make_expense_details_optional.php');

        try {
            $migration->down();

            $row = DB::table('expenses')->find($expense->id);
            $this->assertSame('', $row->description);
            $this->assertSame('', $row->receipt_path);
            $this->assertSame($owner->id, $row->deleted_by);
            $this->assertSame('Catatan audit', $row->delete_reason);
            $this->assertNotNull($row->deleted_at);
            $columns = collect(DB::select('PRAGMA table_info(expenses)'))->keyBy('name');
            $this->assertSame(1, $columns['description']->notnull);
            $this->assertSame(1, $columns['receipt_path']->notnull);
            $this->assertSame($foreignKeysBefore, collect(DB::select('PRAGMA foreign_key_list(expenses)'))
                ->map(fn ($key) => [$key->from, $key->table, $key->to, $key->on_delete])
                ->sort()->values()->all());

            $migration->up();

            $this->assertEquals($columnsBefore, DB::select('PRAGMA table_info(expenses)'));
            $this->assertSame($foreignKeysBefore, collect(DB::select('PRAGMA foreign_key_list(expenses)'))
                ->map(fn ($key) => [$key->from, $key->table, $key->to, $key->on_delete])
                ->sort()->values()->all());
            $this->assertSame([], DB::select('PRAGMA foreign_key_check(expenses)'));
        } finally {
            $migration->up();
        }
    }
}
