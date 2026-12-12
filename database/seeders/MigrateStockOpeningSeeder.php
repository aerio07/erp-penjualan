<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MigrateStockOpeningSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/stock_opening.csv');
        $this->command->info("=== MIGRASI STOK AWAL BATCH DARI SGF ({$path}) ===");

        DB::transaction(function () use ($path) {
            $rows = $this->readCsv($path);

            $adminUser = User::where('role', 'admin')->first() ?? User::first();
            if (!$adminUser) {
                throw new \RuntimeException('User admin tidak ditemukan untuk mencatat stock_movements.');
            }

            StockMovement::where('type', 'opening_balance')
                ->where('reference_type', 'SgfMigration')
                ->delete();

            $products = Product::pluck('id', 'sku');
            $warehouses = Warehouse::pluck('id', 'code');
            $inserted = 0;
            $csvQtyTotal = 0.0;
            $csvValueTotal = 0.0;

            foreach ($rows as $row) {
                $line = $row['__line'];
                $sku = trim($row['sku'] ?? '');
                $whCode = trim($row['warehouse_code'] ?? '');
                $qtyFloat = $this->num($row['quantity'] ?? '', 'quantity', $line);

                if ($qtyFloat <= 0 || floor($qtyFloat) !== $qtyFloat) {
                    throw new \RuntimeException("stock_opening.csv baris {$line}: quantity '{$qtyFloat}' harus bilangan bulat > 0.");
                }
                $qty = (int) $qtyFloat;

                $unitCost = $this->num($row['unit_cost'] ?? '0', 'unit_cost', $line);
                $movementDate = $this->validateDate($row['movement_date'] ?? '', 'movement_date', $line, false);
                $expiredDate = $this->validateDate($row['expired_date'] ?? '', 'expired_date', $line, true);

                if (!isset($warehouses[$whCode])) {
                    throw new \RuntimeException("stock_opening.csv baris {$line}: warehouse_code '{$whCode}' tidak ditemukan di tabel warehouses.");
                }
                if (!isset($products[$sku])) {
                    throw new \RuntimeException("stock_opening.csv baris {$line}: SKU '{$sku}' tidak ditemukan di tabel products.");
                }

                StockMovement::create([
                    'product_id' => $products[$sku],
                    'warehouse_id' => $warehouses[$whCode],
                    'type' => 'opening_balance',
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'reference_type' => 'SgfMigration',
                    'reference_id' => null,
                    'movement_date' => $movementDate,
                    'expired_date' => $expiredDate,
                    'batch_number' => trim((string) ($row['batch_number'] ?? '')) ?: null,
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: 'Saldo Awal Stok Batch Cut-Off 12 Des 2026',
                    'user_id' => $adminUser->id,
                ]);

                $csvQtyTotal += $qty;
                $csvValueTotal += ($qty * $unitCost);
                $inserted++;
            }

            $dbQty = (float) StockMovement::where('type', 'opening_balance')
                ->where('reference_type', 'SgfMigration')
                ->sum('quantity');

            if ($dbQty !== $csvQtyTotal) {
                throw new \RuntimeException("Rekonsiliasi gagal: Total qty CSV ({$csvQtyTotal}) != DB ({$dbQty}).");
            }

            $dbValue = (float) StockMovement::where('type', 'opening_balance')
                ->where('reference_type', 'SgfMigration')
                ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total_val')
                ->value('total_val');

            if (abs($dbValue - $csvValueTotal) > 1.0) {
                throw new \RuntimeException("Rekonsiliasi gagal: Total nilai CSV ({$csvValueTotal}) != DB ({$dbValue}).");
            }

            $this->command->info("Stock Opening Balance dimasukkan: {$inserted} baris (Total Qty: {$dbQty}, Nilai: Rp " . number_format($dbValue, 2) . ')');
        });

        $this->command->info('=== MIGRASI STOK AWAL SELESAI ===');
    }

    private function readCsv(string $path): array
    {
        if (!File::exists($path)) {
            throw new \RuntimeException("File CSV wajib tidak ditemukan: {$path}");
        }
        if (($handle = fopen($path, 'r')) === false) {
            throw new \RuntimeException("Gagal membuka file CSV: {$path}");
        }

        // Lewati UTF-8 BOM di awal file sebelum fgetcsv agar tanda kutip kolom pertama tetap terbaca sebagai enclosure
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            throw new \RuntimeException("Header CSV kosong: {$path}");
        }
        $header = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h), " \t\n\r\0\x0B\""), $header);

        $rows = [];
        $lineNo = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $lineNo++;
            if ($data === [null] || (count($data) === 1 && trim((string) $data[0]) === '')) {
                continue;
            }
            if (count($data) !== count($header)) {
                fclose($handle);
                throw new \RuntimeException("{$path} baris {$lineNo}: jumlah kolom " . count($data) . ' != ' . count($header));
            }
            $rows[] = ['__line' => $lineNo] + array_combine($header, $data);
        }
        fclose($handle);

        return $rows;
    }

    private function num(?string $val, string $field, int $line): float
    {
        $v = trim((string) $val);
        if ($v === '') {
            return 0.0;
        }
        if (!preg_match('/^-?\d+(\.\d+)?$/', $v)) {
            throw new \RuntimeException("Baris {$line}: {$field} '{$v}' bukan angka valid.");
        }
        return (float) $v;
    }

    private function validateDate(?string $val, string $field, int $line, bool $allowNull = false): ?string
    {
        $v = trim((string) $val);
        if ($v === '') {
            if ($allowNull) {
                return null;
            }
            throw new \RuntimeException("Baris {$line}: {$field} tidak boleh kosong.");
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            throw new \RuntimeException("Baris {$line}: {$field} '{$v}' harus berformat YYYY-MM-DD.");
        }
        return $v;
    }
}
