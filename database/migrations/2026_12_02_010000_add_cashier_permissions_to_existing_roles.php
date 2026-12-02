<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSIONS = ['pos.view', 'pos.create', 'credit-sales.view', 'credit-sales.pay'];

    public function up(): void
    {
        DB::table('roles')->select(['id', 'permissions'])->orderBy('id')->chunkById(100, function ($roles): void {
            foreach ($roles as $role) {
                $permissions = json_decode($role->permissions ?: '[]', true) ?: [];
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values(array_unique([...$permissions, ...self::PERMISSIONS]))),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('roles')->select(['id', 'permissions'])->orderBy('id')->chunkById(100, function ($roles): void {
            foreach ($roles as $role) {
                $permissions = json_decode($role->permissions ?: '[]', true) ?: [];
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values(array_diff($permissions, self::PERMISSIONS))),
                ]);
            }
        });
    }
};
