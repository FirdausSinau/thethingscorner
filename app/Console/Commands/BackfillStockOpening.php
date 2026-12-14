<?php

namespace App\Console\Commands;

use App\Models\Product\ProductVariant;
use App\Services\StockService;
use Illuminate\Console\Command;

class BackfillStockOpening extends Command
{
    protected $signature = 'stock:backfill-opening {--dry-run : Tampilkan varian tanpa menulis ke ledger}';

    protected $description = 'Catat saldo awal untuk varian yang belum punya riwayat stok';

    public function handle(StockService $stock): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $created = 0;
        $skipped = 0;

        ProductVariant::query()
            ->whereDoesntHave('stockMovements')
            ->orderBy('id')
            ->chunkById(100, function ($variants) use ($stock, $dryRun, &$created, &$skipped): void {
                foreach ($variants as $variant) {
                    if ($dryRun) {
                        $this->line("DRY {$variant->sku}: stock={$variant->stock}, reserved={$variant->stock_reserved}");
                        $created++;

                        continue;
                    }

                    $movement = $stock->recordOpeningBalance($variant);
                    $movement ? $created++ : $skipped++;
                }
            });

        if ($dryRun) {
            $this->info("{$created} varian akan dibuatkan saldo awal. Tidak ada data yang ditulis.");
        } else {
            $this->info("{$created} saldo awal dibuat, {$skipped} dilewati.");
        }

        $this->line('Varian yang sudah punya riwayat stok tidak diubah.');

        return self::SUCCESS;
    }
}
