<?php

namespace App\Support;

/**
 * Penurunan permission dari nama route.
 *
 * Format permission: "{modul}.{aksi}", misalnya "sales.invoices.create".
 * Aksi standar: view, create, edit, delete, print. Selain itu aksi khusus
 * (post, approve, cancel, close, reopen, unpost, ...) memakai nama action route-nya.
 *
 * Dengan cara ini route baru otomatis punya permission tanpa perlu didaftarkan manual;
 * jalankan `php artisan permissions:sync` agar muncul di matriks Role & Hak Akses.
 */
class PermissionRegistry
{
    public const STANDARD = ['view', 'create', 'edit', 'delete', 'print'];

    private const VIEW   = ['index', 'show', 'items-json', 'invoices'];
    private const CREATE = ['create', 'store'];
    private const EDIT   = ['edit', 'update', 'toggle-status'];
    private const DELETE = ['destroy'];
    private const PRINT  = ['pdf', 'excel', 'print'];

    /** Route pdf.* yang berdiri sendiri → modul dokumennya */
    private const PDF_MODULES = [
        'purchase-request'  => 'purchase.requests',
        'purchase-order'    => 'purchase.orders',
        'purchase-invoice'  => 'purchase.invoices',
        'purchase-payment'  => 'purchase.payments',
        'delivery'          => 'sales.deliveries',
        'sales-order'       => 'sales.orders',
        'sales-invoice'     => 'sales.invoices',
        'sales-payment'     => 'sales.payments',
        'cash-bank-expense' => 'accounting.cash-bank-expenses',
        'cash-bank-receipt' => 'accounting.cash-bank-receipts',
    ];

    /** Route dengan pola khusus */
    private const OVERRIDES = [
        'accounting.unpost.store'              => 'accounting.unpost.unpost',
        'purchase.goods-receipts.post'         => 'purchase.goods-receipts.submit',
        'sales.invoices.tax-invoice.update'    => 'sales.invoices.edit',
        'inventory.stock-summary.pdf'          => 'inventory.stock-summary.view',
        'inventory.stock-summary.excel'        => 'inventory.stock-summary.view',
        'inventory.stock-card.pdf'             => 'inventory.stock-card.view',
        'inventory.stock-card.excel'           => 'inventory.stock-card.view',
        'purchase.reports.pr.pdf'              => 'purchase.reports.pr.view',
        'purchase.reports.pr.excel'            => 'purchase.reports.pr.view',
        'purchase.reports.po.pdf'              => 'purchase.reports.po.view',
        'purchase.reports.po.excel'            => 'purchase.reports.po.view',
        'purchase.reports.fulfillment.pdf'     => 'purchase.reports.fulfillment.view',
        'purchase.reports.fulfillment.excel'   => 'purchase.reports.fulfillment.view',
        'purchase.reports.pb.pdf'              => 'purchase.reports.pb.view',
        'purchase.reports.pb.excel'            => 'purchase.reports.pb.view',
        'purchase.reports.pi.pdf'              => 'purchase.reports.pi.view',
        'purchase.reports.pi.excel'            => 'purchase.reports.pi.view',
        'sales.reports.so.pdf'                 => 'sales.reports.so.view',
        'sales.reports.so.excel'               => 'sales.reports.so.view',
        'sales.reports.sj.pdf'                 => 'sales.reports.sj.view',
        'sales.reports.sj.excel'               => 'sales.reports.sj.view',
        'sales.reports.si.pdf'                 => 'sales.reports.si.view',
        'sales.reports.si.excel'               => 'sales.reports.si.view',
        'sales.reports.omset.pdf'              => 'sales.reports.omset.view',
        'sales.reports.omset.excel'            => 'sales.reports.omset.view',
        'sales.reports.recap-by-product.pdf'   => 'sales.reports.recap-by-product.view',
        'sales.reports.recap-by-product.excel' => 'sales.reports.recap-by-product.view',
    ];

    public static function forRoute(?string $routeName): ?string
    {
        if (!$routeName) {
            return null;
        }
        if (isset(self::OVERRIDES[$routeName])) {
            return self::OVERRIDES[$routeName];
        }

        $p = explode('.', $routeName);

        if ($p[0] === 'pdf' && isset($p[1])) {
            return isset(self::PDF_MODULES[$p[1]]) ? self::PDF_MODULES[$p[1]] . '.print' : null;
        }

        $last = end($p);
        $module = implode('.', array_slice($p, 0, -1));

        // Modul satu tingkat, mis. approvals.index / approvals.approve
        if (count($p) === 2) {
            return in_array($last, self::VIEW, true) ? "{$p[0]}.view" : (
                $p[0] === 'approvals' ? "approvals.{$last}" : "{$routeName}.view"
            );
        }

        if (in_array($last, self::PRINT, true)) {
            return "{$module}.print";
        }
        if (in_array($last, self::VIEW, true)) {
            return "{$module}.view";
        }
        if (in_array($last, self::CREATE, true)) {
            return "{$module}.create";
        }
        if (in_array($last, self::EDIT, true)) {
            return "{$module}.edit";
        }
        if (in_array($last, self::DELETE, true)) {
            return "{$module}.delete";
        }

        // Halaman laporan tanpa action, mis. accounting.reports.ledger
        if ($p[1] === 'reports') {
            return "{$routeName}.view";
        }

        // Aksi khusus: post, approve, cancel, close, reopen, ...
        return "{$module}.{$last}";
    }

    /** "sales.invoices.create" → ["sales.invoices", "create"] */
    public static function split(string $permission): array
    {
        $pos = strrpos($permission, '.');
        return [substr($permission, 0, $pos), substr($permission, $pos + 1)];
    }

    public const GROUP_LABELS = [
        'master'     => 'Master Data',
        'purchase'   => 'Pembelian',
        'inventory'  => 'Inventory',
        'sales'      => 'Penjualan',
        'accounting' => 'Akuntansi',
        'approvals'  => 'Approval',
    ];

    public const MODULE_LABELS = [
        'master.products'          => 'Produk',
        'master.categories'        => 'Kategori Produk',
        'master.warehouses'        => 'Gudang',
        'master.suppliers'         => 'Supplier',
        'master.customers'         => 'Customer',
        'master.generals'          => 'Data Umum',
        'master.chart-of-accounts' => 'Chart of Account',
        'master.users'             => 'User',
        'master.roles'             => 'Role & Hak Akses',

        'purchase.requests'                 => 'Purchase Request',
        'purchase.demands'                  => 'Kebutuhan Pengadaan',
        'purchase.orders'                   => 'Purchase Order',
        'purchase.returns'                  => 'Retur Pembelian',
        'purchase.goods-receipts'           => 'Penerimaan Barang',
        'purchase.invoices'                 => 'Invoice Pembelian',
        'purchase.payments'                 => 'Pembayaran Hutang',
        'purchase.reports.pr'               => 'Report PR',
        'purchase.reports.po'               => 'Report PO',
        'purchase.reports.fulfillment'      => 'Report PO Status',
        'purchase.reports.pb'               => 'Report PB',
        'purchase.reports.pi'               => 'Report PI',
        'purchase.reports.recap-by-product' => 'Rekap Pembelian per Produk',

        'inventory.stock-card'                 => 'Kartu Stok',
        'inventory.movements'                  => 'Mutasi Stok',
        'inventory.transfers'                  => 'Transfer Gudang',
        'inventory.opname'                     => 'Stock Opname',
        'inventory.dispositions'               => 'Disposisi Stok',
        'inventory.stock-summary'              => 'Rekap Stock',
        'inventory.reports.returns-by-product' => 'Laporan Retur per Produk',

        'sales.orders'                   => 'Sales Order',
        'sales.returns'                  => 'Retur Penjualan',
        'sales.deliveries'               => 'Surat Jalan / Delivery',
        'sales.invoices'                 => 'Invoice Penjualan',
        'sales.payments'                 => 'Penerimaan Piutang',
        'sales.reports.so'               => 'Report SO',
        'sales.reports.sj'               => 'Report SJ',
        'sales.reports.si'               => 'Report SI',
        'sales.reports.omset'            => 'Report Omset',
        'sales.reports.fulfillment'      => 'Laporan Pemenuhan Penjualan',
        'sales.reports.recap-by-product' => 'Report Rekapitulasi Penjualan',

        'accounting.journals'                   => 'Jurnal Memorial',
        'accounting.fixed-asset-types'          => 'Tipe Aset',
        'accounting.fixed-assets'               => 'Aset Tetap',
        'accounting.asset-confirmations'        => 'Konfirmasi Aset',
        'accounting.asset-depreciations'        => 'Penyusutan Aset',
        'accounting.asset-disposals'            => 'Disposal Aset',
        'accounting.opening-balance'            => 'Saldo Awal Neraca',
        'accounting.periods'                    => 'Periode & Closing',
        'accounting.unpost'                     => 'Unpost Transaksi',
        'accounting.unpost-logs'                => 'Riwayat Unpost',
        'accounting.interfaces'                 => 'Interface Akuntansi',
        'accounting.cash-bank-receipts'         => 'Kas/Bank Masuk',
        'accounting.cash-bank-expenses'         => 'Kas/Bank Keluar',
        'accounting.debit-notes'                => 'Debit Note',
        'accounting.credit-notes'               => 'Credit Note',
        'accounting.reports.general-journal'    => 'Lap. Jurnal Umum',
        'accounting.reports.ledger'             => 'Lap. Buku Besar',
        'accounting.reports.trial-balance'      => 'Lap. Neraca Saldo',
        'accounting.reports.cash-flow'          => 'Lap. Arus Kas',
        'accounting.reports.cash-forecast'      => 'Lap. Proyeksi Kas',
        'accounting.reports.receivables'        => 'Lap. Umur Piutang',
        'accounting.reports.payables'           => 'Lap. Umur Hutang',
        'accounting.reports.receivables-upcoming'    => 'Lap. Piutang Jatuh Tempo',
        'accounting.reports.payables-upcoming'       => 'Lap. Hutang Jatuh Tempo',
        'accounting.reports.payables-by-vendor'      => 'Rekap Hutang per Vendor',
        'accounting.reports.receivables-by-customer' => 'Rekap Piutang per Customer',
        'accounting.reports.ledger-payable'     => 'Kartu Hutang',
        'accounting.reports.ledger-receivable'  => 'Kartu Piutang',
        'accounting.reports.profit-loss'        => 'Lap. Laba Rugi',
        'accounting.reports.gross-profit'       => 'Lap. Laba Kotor',
        'accounting.reports.balance-sheet'      => 'Lap. Neraca',
        'accounting.reports.stock-valuation'    => 'Lap. Nilai Persediaan',

        'approvals' => 'Approval Dokumen',
    ];

    public const ACTION_LABELS = [
        'view' => 'Lihat', 'create' => 'Tambah', 'edit' => 'Edit', 'delete' => 'Hapus', 'print' => 'Cetak',
        'post' => 'Posting', 'approve' => 'Approve', 'reject' => 'Tolak', 'revise' => 'Minta Revisi',
        'cancel' => 'Batal', 'confirm' => 'Konfirmasi', 'submit' => 'Ajukan', 'send' => 'Kirim',
        'complete' => 'Selesaikan', 'receive' => 'Terima', 'ship' => 'Kirim Barang',
        'confirm-receipt' => 'Konfirmasi Terima', 'close' => 'Tutup Periode', 'reopen' => 'Buka Kembali Periode',
        'generate' => 'Buat Periode', 'unpost' => 'Unpost',
    ];

    public static function moduleLabel(string $module): string
    {
        return self::MODULE_LABELS[$module] ?? ucwords(str_replace(['.', '-'], [' / ', ' '], $module));
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? ucwords(str_replace('-', ' ', $action));
    }

    public static function groupOf(string $module): string
    {
        return explode('.', $module)[0];
    }
}
