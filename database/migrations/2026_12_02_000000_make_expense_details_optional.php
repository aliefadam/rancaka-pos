<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
            $table->string('receipt_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('expenses')->whereNull('description')->update(['description' => '']);
        // Setelah rollback, baris tanpa foto memiliki receipt_path kosong.
        DB::table('expenses')->whereNull('receipt_path')->update(['receipt_path' => '']);

        Schema::table('expenses', function (Blueprint $table) {
            $table->text('description')->nullable(false)->change();
            $table->string('receipt_path')->nullable(false)->change();
        });
    }
};
