<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MigrateFromSgfSeeder extends Seeder
{
    public function run(): void
    {
        $dataDir = database_path('seeders/data');
        $this->command->info("=== MIGRASI MASTER & STOK DARI SGF ({$dataDir}) ===");

        DB::transaction(function () use ($dataDir) {
            $this->importWarehouses($dataDir . '/warehouses.csv');
            $this->importSuppliers($dataDir . '/suppliers.csv');
            $this->importCustomers($dataDir . '/customers.csv');
            $this->importProducts($dataDir . '/products.csv');
            $this->importChartOfAccounts($dataDir . '/chart_of_accounts.csv');
            $this->importOpeningStock($dataDir . '/stock_opening.csv');
        });

        $this->command->info('=== MIGRASI SELESAI ===');
    }

    private function readCsv(string $path): array
    {
        if (!File::exists($path)) {
            $this->command->warn("Lewati (file tidak ditemukan): {$path}");
            return [];
        }

        $rows = [];
        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle);
            if (!$header) {
                fclose($handle);
                return [];
            }

            $header = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);

            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) === count($header)) {
                    $rows[] = array_combine($header, $data);
                }
            }
            fclose($handle);
        }

        return $rows;
    }

    private function toBool($val, bool $default = true): bool
    {
        if ($val === null || $val === '') {
            return $default;
        }
        return in_array(strtolower(trim((string) $val)), ['1', 'true', 't', 'yes', 'y'], true);
    }

    private function importWarehouses(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            if (empty($row['code'])) {
                continue;
            }
            Warehouse::updateOrCreate(
                ['code' => trim($row['code'])],
                [
                    'name' => trim($row['name'] ?? $row['code']),
                    'address' => $row['address'] ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? true),
                ]
            );
        }
        $this->command->info('Warehouses diproses: ' . count($rows));
    }

    private function importSuppliers(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            if (empty($row['code'])) {
                continue;
            }
            Supplier::updateOrCreate(
                ['code' => trim($row['code'])],
                [
                    'name' => trim($row['name'] ?? $row['code']),
                    'contact_person' => $row['contact_person'] ?: null,
                    'phone' => $row['phone'] ?: null,
                    'address' => $row['address'] ?: null,
                    'email' => $row['email'] ?: null,
                    'payment_term' => $row['payment_term'] ?: 'CASH',
                    'npwp' => $row['npwp'] ?: null,
                    'ktp_number' => ($row['ktp_number'] ?? $row['ktp'] ?? null) ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? true),
                    'notes' => $row['notes'] ?: null,
                ]
            );
        }
        $this->command->info('Suppliers diproses: ' . count($rows));
    }

    private function importCustomers(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            if (empty($row['code'])) {
                continue;
            }
            Customer::updateOrCreate(
                ['code' => trim($row['code'])],
                [
                    'name' => trim($row['name'] ?? $row['code']),
                    'contact_person' => $row['contact_person'] ?: null,
                    'phone' => $row['phone'] ?: null,
                    'email' => $row['email'] ?: null,
                    'address' => $row['address'] ?: null,
                    'credit_limit' => (float) ($row['credit_limit'] ?: 0),
                    'payment_term' => $row['payment_term'] ?: 'CASH',
                    'npwp' => $row['npwp'] ?: null,
                    'nik' => $row['nik'] ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? true),
                    'notes' => $row['notes'] ?: null,
                ]
            );
        }
        $this->command->info('Customers diproses: ' . count($rows));
    }

    private function importProducts(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            if (empty($row['sku'])) {
                continue;
            }
            Product::updateOrCreate(
                ['sku' => trim($row['sku'])],
                [
                    'name' => trim($row['name'] ?? $row['sku']),
                    'unit' => trim($row['unit'] ?: 'pcs'),
                    'purchase_price' => (float) ($row['purchase_price'] ?: 0),
                    'sell_price' => (float) ($row['sell_price'] ?: 0),
                    'min_stock' => (int) ($row['min_stock'] ?: 0),
                    'is_active' => $this->toBool($row['is_active'] ?? true),
                    'notes' => $row['notes'] ?: null,
                ]
            );
        }
        $this->command->info('Products diproses: ' . count($rows));
    }

    private function importChartOfAccounts(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        // 1. Insert/update semua COA terlebih dahulu
        foreach ($rows as $row) {
            if (empty($row['code'])) {
                continue;
            }
            ChartOfAccount::updateOrCreate(
                ['code' => trim($row['code'])],
                [
                    'name' => trim($row['name'] ?? $row['code']),
                    'type' => trim($row['type'] ?: 'asset'),
                    'normal_balance' => trim($row['normal_balance'] ?: 'debit'),
                    'is_active' => $this->toBool($row['is_active'] ?? true),
                    'is_cash_bank' => $this->toBool($row['is_cash_bank'] ?? false, false),
                ]
            );
        }

        // 2. Hubungkan parent_id berdasarkan prefix kode terpanjang yang lebih pendek dari kode anak
        $allCoas = ChartOfAccount::orderByRaw('LENGTH(code) ASC')->get()->keyBy('code');
        foreach ($allCoas as $code => $coa) {
            $parentId = null;
            for ($len = strlen($code) - 1; $len >= 1; $len--) {
                $prefix = substr($code, 0, $len);
                if (isset($allCoas[$prefix])) {
                    $parentId = $allCoas[$prefix]->id;
                    break;
                }
            }
            if ($parentId !== null && $coa->parent_id !== $parentId) {
                $coa->update(['parent_id' => $parentId]);
            }
        }

        $this->command->info('Chart of Accounts diproses: ' . count($rows));
    }

    private function importOpeningStock(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        $adminUser = User::where('role', 'admin')->first() ?? User::first();
        if (!$adminUser) {
            $this->command->error('User admin tidak ditemukan untuk mencatat stock_movements.');
            return;
        }

        // Bersihkan opening_balance khusus hasil migrasi SGF menggunakan penanda reference_type eksplisit
        StockMovement::where('type', 'opening_balance')
            ->where('reference_type', 'SgfMigration')
            ->delete();

        $products = Product::pluck('id', 'sku');
        $warehouses = Warehouse::pluck('id', 'code');
        $inserted = 0;

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $sku = trim($row['sku'] ?? '');
            $whCode = trim($row['warehouse_code'] ?? '');
            $qty = (int) ($row['quantity'] ?? 0);

            if ($qty <= 0) {
                continue;
            }
            if (!isset($warehouses[$whCode])) {
                throw new \RuntimeException("Baris {$line}: warehouse_code '{$whCode}' tidak ditemukan di tabel warehouses.");
            }
            if (!isset($products[$sku])) {
                throw new \RuntimeException("Baris {$line}: SKU '{$sku}' tidak ditemukan di tabel products.");
            }

            StockMovement::create([
                'product_id' => $products[$sku],
                'warehouse_id' => $warehouses[$whCode],
                'type' => 'opening_balance',
                'quantity' => $qty,
                'unit_cost' => (float) ($row['unit_cost'] ?: 0),
                'reference_type' => 'SgfMigration',
                'reference_id' => null,
                'movement_date' => !empty($row['movement_date']) ? $row['movement_date'] : date('Y-m-d'),
                'expired_date' => !empty($row['expired_date']) ? $row['expired_date'] : null,
                'batch_number' => !empty($row['batch_number']) ? trim($row['batch_number']) : null,
                'notes' => $row['notes'] ?: 'Migrasi stok awal dari SGF',
                'user_id' => $adminUser->id,
            ]);
            $inserted++;
        }

        $this->command->info("Stock Opening Balance dimasukkan: {$inserted} baris");
    }
}
