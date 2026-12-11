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

    private function readCsv(string $path, bool $required = true): array
    {
        if (!File::exists($path)) {
            if ($required) {
                throw new \RuntimeException("File CSV wajib tidak ditemukan: {$path}");
            }
            $this->command->warn("Lewati (file opsional tidak ditemukan): {$path}");
            return [];
        }

        $rows = [];
        if (($handle = fopen($path, 'r')) === false) {
            throw new \RuntimeException("Gagal membuka file CSV: {$path}");
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            throw new \RuntimeException("Header CSV kosong atau rusak: {$path}");
        }

        $header = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);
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
            throw new \RuntimeException("Baris {$line}: {$field} '{$v}' bukan angka valid (harus format 1234.56 tanpa pemisah ribuan)");
        }
        return (float) $v;
    }

    private function validateDate(?string $val, string $field, int $line, bool $nullable = false): ?string
    {
        $v = trim((string) $val);
        if ($v === '') {
            if ($nullable) {
                return null;
            }
            throw new \RuntimeException("Baris {$line}: {$field} tidak boleh kosong.");
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            throw new \RuntimeException("Baris {$line}: {$field} '{$v}' harus berformat YYYY-MM-DD.");
        }
        return $v;
    }

    private function toBool($val, string $field, int $line, bool $default = true): bool
    {
        if ($val === null || trim((string) $val) === '') {
            return $default;
        }
        $normalized = strtolower(trim((string) $val));
        if (in_array($normalized, ['1', 'true', 't', 'yes', 'y', 'ya', 'aktif'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'f', 'no', 'n', 'tidak', 'nonaktif'], true)) {
            return false;
        }
        throw new \RuntimeException("Baris {$line}: {$field} '{$val}' bukan nilai boolean yang dikenal.");
    }

    private function importWarehouses(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            $line = $row['__line'];
            $code = trim($row['code'] ?? '');
            if ($code === '') {
                throw new \RuntimeException("warehouses.csv baris {$line}: code tidak boleh kosong.");
            }
            Warehouse::updateOrCreate(
                ['code' => $code],
                [
                    'name' => trim($row['name'] ?? $code),
                    'address' => trim((string) ($row['address'] ?? '')) ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? null, 'is_active', $line),
                ]
            );
        }
        $this->command->info('Warehouses diproses: ' . count($rows));
    }

    private function importSuppliers(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            $line = $row['__line'];
            $code = trim($row['code'] ?? '');
            if ($code === '') {
                throw new \RuntimeException("suppliers.csv baris {$line}: code tidak boleh kosong.");
            }
            Supplier::updateOrCreate(
                ['code' => $code],
                [
                    'name' => trim($row['name'] ?? $code),
                    'contact_person' => trim((string) ($row['contact_person'] ?? '')) ?: null,
                    'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
                    'address' => trim((string) ($row['address'] ?? '')) ?: null,
                    'email' => trim((string) ($row['email'] ?? '')) ?: null,
                    'payment_term' => trim((string) ($row['payment_term'] ?? '')) ?: 'CASH',
                    'npwp' => trim((string) ($row['npwp'] ?? '')) ?: null,
                    'ktp_number' => trim((string) ($row['ktp_number'] ?? $row['ktp'] ?? '')) ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? null, 'is_active', $line),
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                ]
            );
        }
        $this->command->info('Suppliers diproses: ' . count($rows));
    }

    private function importCustomers(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            $line = $row['__line'];
            $code = trim($row['code'] ?? '');
            if ($code === '') {
                throw new \RuntimeException("customers.csv baris {$line}: code tidak boleh kosong.");
            }
            Customer::updateOrCreate(
                ['code' => $code],
                [
                    'name' => trim($row['name'] ?? $code),
                    'contact_person' => trim((string) ($row['contact_person'] ?? '')) ?: null,
                    'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
                    'email' => trim((string) ($row['email'] ?? '')) ?: null,
                    'address' => trim((string) ($row['address'] ?? '')) ?: null,
                    'credit_limit' => $this->num($row['credit_limit'] ?? '0', 'credit_limit', $line),
                    'payment_term' => trim((string) ($row['payment_term'] ?? '')) ?: 'CASH',
                    'npwp' => trim((string) ($row['npwp'] ?? '')) ?: null,
                    'nik' => trim((string) ($row['nik'] ?? '')) ?: null,
                    'is_active' => $this->toBool($row['is_active'] ?? null, 'is_active', $line),
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                ]
            );
        }
        $this->command->info('Customers diproses: ' . count($rows));
    }

    private function importProducts(string $path): void
    {
        $rows = $this->readCsv($path);
        foreach ($rows as $row) {
            $line = $row['__line'];
            $sku = trim($row['sku'] ?? '');
            if ($sku === '') {
                throw new \RuntimeException("products.csv baris {$line}: sku tidak boleh kosong.");
            }
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => trim($row['name'] ?? $sku),
                    'unit' => trim($row['unit'] ?? '') ?: 'pcs',
                    'purchase_price' => $this->num($row['purchase_price'] ?? '0', 'purchase_price', $line),
                    'sell_price' => $this->num($row['sell_price'] ?? '0', 'sell_price', $line),
                    'min_stock' => (int) $this->num($row['min_stock'] ?? '0', 'min_stock', $line),
                    'is_active' => $this->toBool($row['is_active'] ?? null, 'is_active', $line),
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                ]
            );
        }
        $this->command->info('Products diproses: ' . count($rows));
    }

    private function importChartOfAccounts(string $path): void
    {
        $rows = $this->readCsv($path);
        $validTypes = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        $validNormals = ['debit', 'credit'];

        // 1. Insert/update semua COA terlebih dahulu
        foreach ($rows as $row) {
            $line = $row['__line'];
            $code = trim($row['code'] ?? '');
            $type = strtolower(trim($row['type'] ?? ''));
            $normal = strtolower(trim($row['normal_balance'] ?? ''));

            if ($code === '') {
                throw new \RuntimeException("chart_of_accounts.csv baris {$line}: code tidak boleh kosong.");
            }
            if (!in_array($type, $validTypes, true)) {
                throw new \RuntimeException("chart_of_accounts.csv baris {$line}: type '{$type}' tidak valid.");
            }
            if (!in_array($normal, $validNormals, true)) {
                throw new \RuntimeException("chart_of_accounts.csv baris {$line}: normal_balance '{$normal}' tidak valid.");
            }

            ChartOfAccount::updateOrCreate(
                ['code' => $code],
                [
                    'name' => trim($row['name'] ?? $code),
                    'type' => $type,
                    'normal_balance' => $normal,
                    'is_active' => $this->toBool($row['is_active'] ?? null, 'is_active', $line),
                    'is_cash_bank' => $this->toBool($row['is_cash_bank'] ?? null, 'is_cash_bank', $line, false),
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

        $adminUser = User::where('role', 'admin')->first() ?? User::first();
        if (!$adminUser) {
            throw new \RuntimeException('User admin tidak ditemukan untuk mencatat stock_movements.');
        }

        // Bersihkan opening_balance khusus hasil migrasi SGF menggunakan penanda tipe & reference_type eksplisit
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
                'notes' => trim((string) ($row['notes'] ?? '')) ?: 'Migrasi stok awal dari SGF',
                'user_id' => $adminUser->id,
            ]);

            $csvQtyTotal += $qty;
            $csvValueTotal += ($qty * $unitCost);
            $inserted++;
        }

        // Rekonsiliasi total qty & value di dalam transaksi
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

        $this->command->info("Stock Opening Balance dimasukkan: {$inserted} baris (Total Qty: {$dbQty}, Nilai: " . number_format($dbValue, 2) . ')');
    }
}
