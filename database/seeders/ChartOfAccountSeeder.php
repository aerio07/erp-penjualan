<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

class ChartOfAccountSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya memuat Akun Induk (Header) - Akun Anak dibuat dinamis oleh Pengguna
        $accounts = [
            // === 1. ASET / AKTIVA (1-xxxx) ===
            ['code' => '1-1100', 'name' => 'Kas & Bank',                   'type' => 'asset'],
            ['code' => '1-1200', 'name' => 'Piutang Usaha',                'type' => 'asset'],
            ['code' => '1-1300', 'name' => 'Uang Muka Pembelian',          'type' => 'asset'],
            ['code' => '1-1400', 'name' => 'Persediaan Barang',            'type' => 'asset'],
            ['code' => '1-1500', 'name' => 'PPN Masukan',                  'type' => 'asset'],
            ['code' => '1-1900', 'name' => 'Biaya Dibayar Dimuka',         'type' => 'asset'],
            // Aset Tetap
            ['code' => '1-2010', 'name' => 'Tanah',                        'type' => 'asset'],
            ['code' => '1-2020', 'name' => 'Bangunan',                     'type' => 'asset'],
            ['code' => '1-2030', 'name' => 'Kendaraan',                    'type' => 'asset'],
            ['code' => '1-2100', 'name' => 'Peralatan Kantor',             'type' => 'asset'],
            ['code' => '1-2900', 'name' => 'Akumulasi Penyusutan',         'type' => 'asset'],

            // === 2. KEWAJIBAN / HUTANG (2-xxxx) ===
            ['code' => '2-1100', 'name' => 'Hutang Usaha',                  'type' => 'liability'],
            ['code' => '2-1300', 'name' => 'Uang Muka Penjualan',           'type' => 'liability'],
            ['code' => '2-1400', 'name' => 'PPN Keluaran',                  'type' => 'liability'],
            ['code' => '2-1500', 'name' => 'PPh Pasal 25 Terutang',         'type' => 'liability'],
            ['code' => '2-2100', 'name' => 'Hutang Jangka Panjang',         'type' => 'liability'],

            // === 3. EKUITAS / MODAL (3-xxxx) ===
            ['code' => '3-1100', 'name' => 'Modal Pemilik',                 'type' => 'equity'],
            ['code' => '3-1200', 'name' => 'Laba Ditahan',                  'type' => 'equity'],
            ['code' => '3-1300', 'name' => 'Laba/Rugi Berjalan',            'type' => 'equity'],

            // === 4. PENDAPATAN (4-xxxx) ===
            ['code' => '4-1100', 'name' => 'Penjualan',                     'type' => 'revenue'],
            ['code' => '4-1200', 'name' => 'Retur Penjualan',               'type' => 'revenue'],
            ['code' => '4-1300', 'name' => 'Potongan Penjualan',            'type' => 'revenue'],
            ['code' => '4-1400', 'name' => 'Pendapatan Penjualan Reject',   'type' => 'revenue'],
            ['code' => '4-1500', 'name' => 'Pendapatan Selisih Stok Opname', 'type' => 'revenue'],
            ['code' => '4-9100', 'name' => 'Pendapatan Lain-lain',           'type' => 'revenue'],

            // === 5. BEBAN (5-xxxx) ===
            ['code' => '5-1100', 'name' => 'Harga Pokok Penjualan (HPP)',   'type' => 'expense'],
            ['code' => '5-1200', 'name' => 'Retur Pembelian',               'type' => 'expense'],
            ['code' => '5-1300', 'name' => 'Kerugian Persediaan Rusak',     'type' => 'expense'],
            ['code' => '5-1400', 'name' => 'HPP Penjualan Reject',          'type' => 'expense'],
            ['code' => '5-1600', 'name' => 'Kerugian Selisih Stok Opname',  'type' => 'expense'],
            ['code' => '5-2100', 'name' => 'Beban Gaji',                    'type' => 'expense'],
            ['code' => '5-2200', 'name' => 'Beban Sewa',                    'type' => 'expense'],
            ['code' => '5-2300', 'name' => 'Beban Listrik & Air',           'type' => 'expense'],
            ['code' => '5-2400', 'name' => 'Beban Transportasi',            'type' => 'expense'],
            ['code' => '5-2500', 'name' => 'Beban Penyusutan',              'type' => 'expense'],
            ['code' => '5-9900', 'name' => 'Beban Lain-lain',               'type' => 'expense'],
        ];

        // Create or update all parent accounts (Tanpa ada anak awal)
        foreach ($accounts as $account) {
            $normalBalance = in_array($account['type'], ['asset', 'expense']) ? 'debit' : 'credit';

            ChartOfAccount::updateOrCreate(
                ['code' => $account['code']],
                [
                    'name'           => $account['name'],
                    'type'           => $account['type'],
                    'normal_balance' => $normalBalance,
                    'is_active'      => true,
                    'is_cash_bank'   => str_starts_with($account['code'], '1-11'),
                    'parent_id'      => null,
                ]
            );
        }
    }
}
