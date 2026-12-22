<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Catatan ini hanya dibuat sistem saat transaksi dibatalkan; koreksi manual diawali "Penambahan:" atau "Pengurangan:".
    private const VOID_NOTE = 'Pembatalan transaksi %(Kasir: %; Alasan: %';

    public function up(): void
    {
        // Samakan dengan kapasitas kolom stock_before dan stock_after, supaya stok awal yang besar dapat dicatat.
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('quantity', 14, 2)->change();
        });

        DB::table('stock_movements')
            ->where('type', 'adjustment')
            ->where('note', 'like', self::VOID_NOTE)
            ->update(['type' => 'sale_void']);
    }

    public function down(): void
    {
        DB::table('stock_movements')->where('type', 'sale_void')->update(['type' => 'adjustment']);
        DB::table('stock_movements')->where('type', 'opening')->delete();

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('quantity', 10, 2)->change();
        });
    }
};
