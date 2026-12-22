<?php

namespace App\Console\Commands;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillOpeningStock extends Command
{
    protected $signature = 'stock:backfill-opening {--apply : Simpan catatan stok awal. Tanpa opsi ini hanya ditampilkan}';

    protected $description = 'Tambahkan catatan stok awal untuk barang lama yang riwayat mutasinya belum cocok dengan stok saat ini';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $owners = User::query()->where('role', UserRole::Owner)->orderByDesc('id')->pluck('id', 'tenant_id');
        $rows = [];

        foreach ([Product::class, RawMaterial::class] as $model) {
            $model::query()->select('id')->chunkById(200, function ($chunk) use ($model, $apply, $owners, &$rows): void {
                foreach ($chunk as $item) {
                    DB::transaction(function () use ($model, $item, $apply, $owners, &$rows): void {
                        $stockable = $model::query()->lockForUpdate()->find($item->id);
                        if (! $stockable || $stockable->stockMovements()->where('type', StockMovementType::Opening)->exists()) {
                            return;
                        }

                        $opening = round((float) $stockable->stock - (float) $stockable->stockMovements()->sum('quantity'), 2);
                        if ($opening === 0.0) {
                            return;
                        }

                        $owner = $owners->get($stockable->tenant_id);
                        $status = match (true) {
                            $opening < 0 => 'Dilewati: jumlah mutasi melebihi stok, perlu dicek manual',
                            $owner === null => 'Dilewati: toko belum punya pemilik',
                            $apply => 'Dicatat',
                            default => 'Akan dicatat',
                        };
                        $rows[] = [$stockable->tenant_id, $stockable->name, $opening, $status];

                        if ($apply && $opening > 0 && $owner !== null) {
                            $this->record($stockable, $opening, $owner);
                        }
                    });
                }
            });
        }

        $this->table(['Toko', 'Barang', 'Stok awal', 'Status'], $rows);
        if (! $apply && $rows) {
            $this->info('Belum ada yang disimpan. Jalankan lagi dengan --apply untuk menyimpan.');
        }

        return self::SUCCESS;
    }

    private function record(Product|RawMaterial $stockable, float $opening, int $ownerId): void
    {
        $firstMovementAt = $stockable->stockMovements()->min('created_at');
        $createdAt = collect([$stockable->created_at?->toDateTimeString(), $firstMovementAt])->filter()->min() ?? now();

        $movement = new StockMovement([
            'tenant_id' => $stockable->tenant_id,
            'stockable_type' => $stockable->getMorphClass(),
            'stockable_id' => $stockable->id,
            'type' => StockMovementType::Opening,
            'quantity' => $opening,
            'note' => 'Stok awal (dihitung dari stok saat ini dan riwayat mutasi)',
            'user_id' => $ownerId,
            'stock_before' => 0,
            'stock_after' => $opening,
        ]);
        $movement->created_at = $createdAt;
        $movement->updated_at = now();
        $movement->save();
    }
}
