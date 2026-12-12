<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseInvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesInvoiceStatus;
use App\Enums\SalesOrderStatus;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesPayment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingPeriodService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MigrateArApOpeningSeeder extends Seeder
{
    private const CUTOFF_DATE = '2026-12-12';
    private const KAS_KECIL_OPENING = 3660000.00;

    public function run(): void
    {
        $dataDir = database_path('seeders/data');
        $this->command->info('=== MIGRASI AR, AP & JURNAL SALDO AWAL (CUT-OFF 12 DES 2026) ===');

        // Pastikan Master COA format X-XXXX-XX & periode akuntansi 2026 tersedia
        $this->call(MasterCoaSeeder::class);
        app(AccountingPeriodService::class)->generateYearPeriods(2026);

        DB::transaction(function () use ($dataDir) {
            $adminUser = User::where('role', 'admin')->first() ?? User::first();
            if (!$adminUser) {
                throw new \RuntimeException('User admin tidak ditemukan.');
            }

            $warehouse = Warehouse::where('code', 'GDG0001')->first() ?? Warehouse::first();
            if (!$warehouse) {
                throw new \RuntimeException('Warehouse tidak ditemukan. Jalankan MigrateFromSgfSeeder terlebih dahulu.');
            }

            $cashAccount = ChartOfAccount::where('is_cash_bank', true)
                ->whereDoesntHave('children')
                ->orderBy('code')
                ->first();

            $totalAr = $this->importArOpening($dataDir . '/ar_opening.csv', $adminUser, $cashAccount);
            $totalAp = $this->importApOpening($dataDir . '/ap_opening.csv', $adminUser, $warehouse, $cashAccount);
            $totalInventory = (float) StockMovement::where('type', 'opening_balance')
                ->where('reference_type', 'SgfMigration')
                ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total_val')
                ->value('total_val');

            $this->createOpeningBalanceJournal($adminUser, $totalInventory, $totalAr, $totalAp);
        });

        $this->command->info('=== MIGRASI AR, AP & SALDO AWAL SELESAI ===');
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

    private function validateDate(?string $val, string $field, int $line): string
    {
        $v = trim((string) $val);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            throw new \RuntimeException("Baris {$line}: {$field} '{$v}' harus berformat YYYY-MM-DD.");
        }
        return $v;
    }

    private function importArOpening(string $path, User $adminUser, ?ChartOfAccount $cashAccount): float
    {
        $rows = $this->readCsv($path);
        $customerByCode = [];
        foreach (Customer::all(['id', 'code']) as $c) {
            $codeKey = strtoupper(trim((string) $c->code));
            if ($codeKey === '') {
                continue;
            }
            if (isset($customerByCode[$codeKey])) {
                throw new \RuntimeException("Duplikat kode customer di DB: {$c->code}");
            }
            $customerByCode[$codeKey] = $c->id;
        }

        $totalSisa = 0.0;
        $seenInvoices = [];

        foreach ($rows as $row) {
            $line = $row['__line'];
            $invNo = trim($row['invoice_number'] ?? '');
            $custCodeKey = strtoupper(trim($row['customer_code'] ?? ''));
            $poNo = trim($row['po_number'] ?? '');
            $invDate = $this->validateDate($row['invoice_date'] ?? '', 'invoice_date', $line);
            $dueDate = $this->validateDate($row['due_date'] ?? '', 'due_date', $line);
            $total = $this->num($row['total_amount'] ?? '', 'total_amount', $line);
            $paid = $this->num($row['paid_amount'] ?? '0', 'paid_amount', $line);
            $sisa = $this->num($row['remaining_amount'] ?? '', 'remaining_amount', $line);

            if ($invNo === '' || isset($seenInvoices[$invNo])) {
                throw new \RuntimeException("ar_opening.csv baris {$line}: invoice_number '{$invNo}' kosong atau duplikat.");
            }
            $seenInvoices[$invNo] = true;

            if ($custCodeKey === '' || !isset($customerByCode[$custCodeKey])) {
                throw new \RuntimeException("ar_opening.csv baris {$line}: customer_code '{$row['customer_code']}' ({$row['customer_name']}) tidak ditemukan di DB.");
            }
            if (abs(($total - $paid) - $sisa) > 0.01) {
                throw new \RuntimeException("ar_opening.csv baris {$line}: total ({$total}) - paid ({$paid}) != sisa ({$sisa}).");
            }

            $status = ($paid >= $total)
                ? SalesInvoiceStatus::Paid
                : (($paid > 0) ? SalesInvoiceStatus::Partial : SalesInvoiceStatus::Unpaid);

            $soNumber = $poNo !== '' ? "SO-{$invNo} ({$poNo})" : "SO-{$invNo}";
            $so = SalesOrder::firstOrCreate(
                ['so_number' => $soNumber],
                [
                    'customer_id' => $customerByCode[$custCodeKey],
                    'channel' => 'offline',
                    'user_id' => $adminUser->id,
                    'status' => SalesOrderStatus::Confirmed,
                    'order_date' => $invDate,
                    'discount_amount' => 0,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $total,
                    'notes' => 'SO Cut-Off 12 Des 2026' . ($poNo !== '' ? " (PO: {$poNo})" : ''),
                ]
            );

            $invoice = SalesInvoice::firstOrCreate(
                ['invoice_number' => $invNo],
                [
                    'sales_order_id' => $so->id,
                    'amount' => $total,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $total,
                    'invoice_date' => $invDate,
                    'due_date' => $dueDate,
                    'status' => $status,
                    'notes' => 'Saldo Awal Piutang Cut-Off 12 Des 2026',
                ]
            );

            if ($paid > 0 && $invoice->payments()->count() === 0) {
                SalesPayment::create([
                    'payment_number' => SalesPayment::generatePaymentNumber('transfer', $invDate),
                    'sales_invoice_id' => $invoice->id,
                    'chart_of_account_id' => $cashAccount?->id,
                    'user_id' => $adminUser->id,
                    'amount' => $paid,
                    'status' => PaymentStatus::Posted,
                    'payment_date' => $invDate,
                    'payment_type' => 'bank',
                    'method' => 'transfer',
                    'reference_number' => 'HIST-REC-' . $invNo,
                    'notes' => 'Pembayaran historis sebelum Cut-Off 12 Des 2026',
                ]);
            }

            $totalSisa += $sisa;
        }

        $this->command->info('AR Opening diproses: ' . count($rows) . ' faktur (Total Sisa: Rp ' . number_format($totalSisa, 2) . ')');
        return $totalSisa;
    }

    private function importApOpening(string $path, User $adminUser, Warehouse $warehouse, ?ChartOfAccount $cashAccount): float
    {
        $rows = $this->readCsv($path);
        $supplierByCode = [];
        foreach (Supplier::all(['id', 'code']) as $s) {
            $codeKey = strtoupper(trim((string) $s->code));
            if ($codeKey === '') {
                continue;
            }
            if (isset($supplierByCode[$codeKey])) {
                throw new \RuntimeException("Duplikat kode supplier di DB: {$s->code}");
            }
            $supplierByCode[$codeKey] = $s->id;
        }

        $totalSisa = 0.0;
        $seenInvoices = [];

        foreach ($rows as $row) {
            $line = $row['__line'];
            $invNo = trim($row['invoice_number'] ?? '');
            $supCodeKey = strtoupper(trim($row['supplier_code'] ?? ''));
            $invDate = $this->validateDate($row['invoice_date'] ?? '', 'invoice_date', $line);
            $dueDate = $this->validateDate($row['due_date'] ?? '', 'due_date', $line);
            $total = $this->num($row['total_amount'] ?? '', 'total_amount', $line);
            $paid = $this->num($row['paid_amount'] ?? '0', 'paid_amount', $line);
            $sisa = $this->num($row['remaining_amount'] ?? '', 'remaining_amount', $line);

            if ($invNo === '' || isset($seenInvoices[$invNo])) {
                throw new \RuntimeException("ap_opening.csv baris {$line}: invoice_number '{$invNo}' kosong atau duplikat.");
            }
            $seenInvoices[$invNo] = true;

            if ($supCodeKey === '' || !isset($supplierByCode[$supCodeKey])) {
                throw new \RuntimeException("ap_opening.csv baris {$line}: supplier_code '{$row['supplier_code']}' ({$row['supplier_name']}) tidak ditemukan di DB.");
            }
            if (abs(($total - $paid) - $sisa) > 0.01) {
                throw new \RuntimeException("ap_opening.csv baris {$line}: total ({$total}) - paid ({$paid}) != sisa ({$sisa}).");
            }

            $status = ($paid >= $total)
                ? PurchaseInvoiceStatus::Paid
                : (($paid > 0) ? PurchaseInvoiceStatus::Partial : PurchaseInvoiceStatus::Unpaid);

            $po = PurchaseOrder::firstOrCreate(
                ['po_number' => 'PO-' . $invNo],
                [
                    'supplier_id' => $supplierByCode[$supCodeKey],
                    'warehouse_id' => $warehouse->id,
                    'user_id' => $adminUser->id,
                    'order_date' => $invDate,
                    'status' => PurchaseOrderStatus::Done,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'total_amount' => $total,
                    'notes' => 'PO Cut-Off 12 Des 2026 ' . $invNo,
                ]
            );

            $invoice = PurchaseInvoice::firstOrCreate(
                ['invoice_number' => $invNo],
                [
                    'purchase_order_id' => $po->id,
                    'supplier_invoice_number' => $invNo,
                    'amount' => $total,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $total,
                    'invoice_date' => $invDate,
                    'due_date' => $dueDate,
                    'status' => $status,
                    'notes' => 'Saldo Awal Hutang Cut-Off 12 Des 2026',
                ]
            );

            if ($paid > 0 && $invoice->payments()->count() === 0) {
                PurchasePayment::create([
                    'payment_number' => PurchasePayment::generatePaymentNumber('transfer', $invDate),
                    'purchase_invoice_id' => $invoice->id,
                    'chart_of_account_id' => $cashAccount?->id,
                    'user_id' => $adminUser->id,
                    'amount' => $paid,
                    'status' => PaymentStatus::Posted,
                    'payment_date' => $invDate,
                    'method' => 'transfer',
                    'payment_type' => 'bank',
                    'reference_number' => 'HIST-PAY-' . $invNo,
                    'notes' => 'Pembayaran historis sebelum Cut-Off 12 Des 2026',
                ]);
            }

            $totalSisa += $sisa;
        }

        $this->command->info('AP Opening diproses: ' . count($rows) . ' invoice (Total Sisa: Rp ' . number_format($totalSisa, 2) . ')');
        return $totalSisa;
    }

    private function createOpeningBalanceJournal(User $adminUser, float $totalInventory, float $totalAr, float $totalAp): void
    {
        $kasKecilAcc = ChartOfAccount::where('code', '1-1100-01-01')->first();
        $persediaanAcc = ChartOfAccount::where('code', '1-1400-01-01')->first();
        $piutangAcc = ChartOfAccount::where('code', '1-1200-01-01')->first();
        $hutangAcc = ChartOfAccount::where('code', '2-1100-01')->first();
        $modalAcc = ChartOfAccount::where('code', '3-1100')->first();

        if (!$kasKecilAcc || !$persediaanAcc || !$piutangAcc || !$hutangAcc || !$modalAcc) {
            throw new \RuntimeException('COA wajib (1-1100-01-01, 1-1400-01-01, 1-1200-01-01, 2-1100-01, 3-1100) belum lengkap di chart_of_accounts.');
        }

        // Hapus jurnal OpeningBalance migrasi sebelumnya agar idempoten
        $oldEntries = JournalEntry::where('reference_type', 'OpeningBalance')
            ->whereIn('entry_number', ['JU-07/12/2026-0001', 'JU-12/12/2026-0001'])
            ->get();
        foreach ($oldEntries as $old) {
            $old->lines()->delete();
            $old->delete();
        }

        $kasKecil = round(self::KAS_KECIL_OPENING, 2);
        $totalDebitAset = round($kasKecil + $totalInventory + $totalAr, 2);
        $totalAp = round($totalAp, 2);
        $selisihModal = round($totalDebitAset - $totalAp, 2);

        $journal = JournalEntry::create([
            'entry_number' => 'JU-12/12/2026-0001',
            'entry_date' => self::CUTOFF_DATE,
            'status' => 'posted',
            'reference_type' => 'OpeningBalance',
            'reference_id' => null,
            'description' => 'Saldo Awal Neraca Cut-Off 12 Desember 2026 (Kas Kecil, Persediaan, Piutang & Hutang Usaha)',
            'created_by' => $adminUser->id,
            'posted_by' => $adminUser->id,
            'posted_at' => now(),
        ]);

        if ($kasKecil > 0) {
            JournalLine::create([
                'journal_entry_id' => $journal->id,
                'chart_of_account_id' => $kasKecilAcc->id,
                'debit' => $kasKecil,
                'credit' => 0,
                'description' => 'Saldo Awal Kas Kecil (12 Des 2026)',
            ]);
        }

        if ($totalInventory > 0) {
            JournalLine::create([
                'journal_entry_id' => $journal->id,
                'chart_of_account_id' => $persediaanAcc->id,
                'debit' => round($totalInventory, 2),
                'credit' => 0,
                'description' => 'Saldo Awal Persediaan Barang Dagang (12 Des 2026)',
            ]);
        }

        JournalLine::create([
            'journal_entry_id' => $journal->id,
            'chart_of_account_id' => $piutangAcc->id,
            'debit' => round($totalAr, 2),
            'credit' => 0,
            'description' => 'Saldo Awal Piutang Usaha (12 Des 2026)',
        ]);

        JournalLine::create([
            'journal_entry_id' => $journal->id,
            'chart_of_account_id' => $hutangAcc->id,
            'debit' => 0,
            'credit' => $totalAp,
            'description' => 'Saldo Awal Hutang Usaha (12 Des 2026)',
        ]);

        JournalLine::create([
            'journal_entry_id' => $journal->id,
            'chart_of_account_id' => $modalAcc->id,
            'debit' => $selisihModal < 0 ? abs($selisihModal) : 0,
            'credit' => $selisihModal >= 0 ? $selisihModal : 0,
            'description' => 'Modal / Ekuitas Bersih Saldo Awal (12 Des 2026)',
        ]);

        // Rekonsiliasi Debit == Credit di dalam transaksi
        $sumDebit = (float) $journal->lines()->sum('debit');
        $sumCredit = (float) $journal->lines()->sum('credit');
        if (abs($sumDebit - $sumCredit) > 0.01) {
            throw new \RuntimeException("Jurnal Saldo Awal tidak balance: Debit ({$sumDebit}) != Credit ({$sumCredit}).");
        }

        $this->command->info("Jurnal {$journal->entry_number} dibuat (Debit = Credit = Rp " . number_format($sumDebit, 2) . ')');
    }
}
