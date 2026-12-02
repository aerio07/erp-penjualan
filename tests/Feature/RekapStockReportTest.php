<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapStockReportTest extends TestCase
{
    use RefreshDatabase;

    private function createTestMovements(): array
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $wh1 = Warehouse::create(['code' => 'WH-FG', 'name' => 'Gudang Jadi', 'is_active' => true]);
        $wh2 = Warehouse::create(['code' => 'WH-RM', 'name' => 'Gudang Bahan', 'is_active' => true]);

        $p1 = Product::create([
            'sku'            => 'SKU-001',
            'name'           => 'Besi Siku 40x40',
            'unit'           => 'btg',
            'purchase_price' => 50000,
            'selling_price'  => 75000,
            'is_active'      => true,
        ]);

        // Opening balance sebelum periode (2026-09-25): 10 pcs @ 50.000 = 500.000
        StockMovement::create([
            'product_id'    => $p1->id,
            'warehouse_id'  => $wh1->id,
            'type'          => 'in',
            'quantity'      => 10,
            'unit_cost'     => 50000,
            'movement_date' => '2026-09-25',
            'user_id'       => $user->id,
        ]);

        // Dalam periode (2026-10-05): Pembelian 5 pcs @ 52.000 = 260.000
        StockMovement::create([
            'product_id'    => $p1->id,
            'warehouse_id'  => $wh1->id,
            'type'          => 'in',
            'quantity'      => 5,
            'unit_cost'     => 52000,
            'movement_date' => '2026-10-05',
            'user_id'       => $user->id,
        ]);

        // Dalam periode (2026-10-10): Pengeluaran 3 pcs @ 50.000 = 150.000
        StockMovement::create([
            'product_id'    => $p1->id,
            'warehouse_id'  => $wh1->id,
            'type'          => 'out',
            'quantity'      => 3,
            'unit_cost'     => 50000,
            'movement_date' => '2026-10-10',
            'user_id'       => $user->id,
        ]);

        // Gudang lain untuk uji filter warehouse
        StockMovement::create([
            'product_id'    => $p1->id,
            'warehouse_id'  => $wh2->id,
            'type'          => 'transfer_in',
            'quantity'      => 4,
            'unit_cost'     => 50000,
            'movement_date' => '2026-10-12',
            'user_id'       => $user->id,
        ]);

        return compact('user', 'wh1', 'wh2', 'p1');
    }

    public function test_rekap_stock_requires_form_submission_and_dates_before_showing_data(): void
    {
        $ctx = $this->createTestMovements();

        $res = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary'));
        $res->assertOk();
        $res->assertSee('Filter Rekap Stock');
        $res->assertDontSee('Report Rekap Stock — Summary');

        $pdf = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary.pdf'));
        $pdf->assertRedirect(route('inventory.stock-summary'));
        $pdf->assertSessionHas('error');

        $excel = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary.excel'));
        $excel->assertRedirect(route('inventory.stock-summary'));
        $excel->assertSessionHas('error');
    }

    public function test_rekap_stock_summary_view_and_filters(): void
    {
        $ctx = $this->createTestMovements();

        $res = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary', [
            'view'         => 1,
            'report_type'  => 'summary',
            'date_from'    => '2026-10-01',
            'date_to'      => '2026-10-31',
            'warehouse_id' => $ctx['wh1']->id,
            'product_id'   => $ctx['p1']->id,
        ]));

        $res->assertOk();
        $res->assertSee('Report Rekap Stock');
        $res->assertSee('WH-FG');
        $res->assertDontSee('WH-RM');
        $res->assertSee('SKU-001');
        // Opening 10, In 5, Out 3 => Closing 12
        $res->assertSee('12');
    }

    public function test_rekap_stock_detail_view_shows_running_balance(): void
    {
        $ctx = $this->createTestMovements();

        $res = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary', [
            'view'         => 1,
            'report_type'  => 'detail',
            'date_from'    => '2026-10-01',
            'date_to'      => '2026-10-31',
            'warehouse_id' => $ctx['wh1']->id,
        ]));

        $res->assertOk();
        $res->assertSee('PURCHASE_RECEIPT');
        $res->assertSee('DELIVERY_ORDER');
        // Opening 10 + 5 = 15, lalu -3 = 12
        $res->assertSee('15');
        $res->assertSee('12');
    }

    public function test_rekap_stock_excel_and_pdf_exports_for_summary_and_detail(): void
    {
        $ctx = $this->createTestMovements();

        foreach (['summary', 'detail'] as $type) {
            $excel = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary.excel', [
                'report_type' => $type,
                'date_from'   => '2026-10-01',
                'date_to'     => '2026-10-31',
            ]));
            $excel->assertOk();
            $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', (string) $excel->headers->get('Content-Type'));

            $pdf = $this->actingAs($ctx['user'])->get(route('inventory.stock-summary.pdf', [
                'report_type' => $type,
                'date_from'   => '2026-10-01',
                'date_to'     => '2026-10-31',
            ]));
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
        }
    }
}
