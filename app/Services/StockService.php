<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Product;
use App\Models\ProcurementDemand;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Traits\GeneratesDocumentNumber;

class StockService
{
    use GeneratesDocumentNumber;
    /**
     * Catat stock movement dan kembalikan objectnya.
     */
    public function recordMovement(array $data): StockMovement
    {
        return StockMovement::create([
            'product_id'     => $data['product_id'],
            'warehouse_id'   => $data['warehouse_id'],
            'type'           => $data['type'],
            'quantity'       => $data['type'] === 'adjustment' ? $data['quantity'] : abs($data['quantity']),
            'unit_cost'      => $data['unit_cost'] ?? 0,
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id'   => $data['reference_id'] ?? null,
            'movement_date'  => $data['movement_date'] ?? now()->toDateString(),
            'notes'          => $data['notes'] ?? null,
            'user_id'        => $data['user_id'],
        ]);
    }

    /**
     * Dimensi 1: ON HAND - Hitung stok fisik berjalan SIAP JUAL (tidak termasuk barang karantina/rusak).
     */
    public function getCurrentStock(int $productId, ?int $warehouseId = null): int
    {
        $query = StockMovement::where('product_id', $productId);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (int) $query->selectRaw(
            "SUM(CASE
                WHEN type IN ('in','return_in','transfer_in','adjustment','opening_balance') AND quantity > 0 THEN quantity
                WHEN type IN ('out','return_out','transfer_out') THEN -quantity
                WHEN type = 'adjustment' AND quantity < 0 THEN quantity
                ELSE 0
            END) as net_qty"
        )->value('net_qty');
    }

    public function getOnHandStock(int $productId, ?int $warehouseId = null): int
    {
        return $this->getCurrentStock($productId, $warehouseId);
    }

    /**
     * Hitung HPP Moving Average (Rata-rata Bergerak) per produk & gudang dari riwayat mutasi stok.
     * Fallback ke rata-rata global produk, lalu ke purchase_price master produk jika belum ada mutasi.
     */
    public function getMovingAverageCost(int $productId, ?int $warehouseId = null): float
    {
        $onHandTypes = ['in', 'return_in', 'transfer_in', 'opening_balance', 'out', 'return_out', 'transfer_out', 'adjustment'];

        $movements = StockMovement::where('product_id', $productId)
            ->whereIn('type', $onHandTypes)
            ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get(['type', 'quantity', 'unit_cost']);

        $qty = 0.0;
        $val = 0.0;
        $avg = 0.0;

        foreach ($movements as $m) {
            $mQty = abs((float) $m->quantity);
            if ($mQty <= 0) {
                continue;
            }

            $isIn = in_array($m->type, ['in', 'return_in', 'transfer_in', 'opening_balance'], true)
                || ($m->type === 'adjustment' && (float) $m->quantity > 0);

            if ($isIn) {
                $mCost = (float) $m->unit_cost;
                if ($qty < 0) {
                    $qty = $mQty;
                    $val = $mQty * $mCost;
                } else {
                    $qty += $mQty;
                    $val += $mQty * $mCost;
                }
                if ($qty > 0.0001 && $val >= 0) {
                    $avg = $val / $qty;
                }
            } else {
                $outCost = (float) $m->unit_cost > 0 ? (float) $m->unit_cost : $avg;
                $qty -= $mQty;
                $val -= $mQty * $outCost;
                if ($qty <= 0.0001) {
                    $val = 0.0;
                }
            }
        }

        if ($avg > 0) {
            return round($avg, 4);
        }

        if ($warehouseId !== null) {
            return $this->getMovingAverageCost($productId, null);
        }

        return (float) (Product::where('id', $productId)->value('purchase_price') ?? 0);
    }

    /**
     * Dimensi 2: RESERVED - Stok fisik yang benar-benar aktif dialokasikan / di-booking untuk SO pelanggan.
     */
    public function getReservedStock(int $productId, ?int $warehouseId = null): int
    {
        $query = StockReservation::whereHas('salesOrderItem', function ($q) use ($productId) {
            $q->where('product_id', $productId);
        })->where('status', 'active');

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (int) $query->selectRaw('SUM(qty_reserved - qty_delivered) as total_reserved')->value('total_reserved');
    }

    /**
     * Dimensi 3: AVAILABLE - Stok fisik bebas yang belum teralokasi (On Hand - Reserved).
     */
    public function getAvailableStock(int $productId, ?int $warehouseId = null): int
    {
        return max(0, $this->getOnHandStock($productId, $warehouseId) - $this->getReservedStock($productId, $warehouseId));
    }

    /**
     * Dimensi 4: BACKORDER - Defisit demand pelanggan yang belum mendapatkan alokasi stok (menunggu pengadaan).
     */
    public function getBackorderStock(int $productId, ?int $warehouseId = null): int
    {
        $query = ProcurementDemand::where('product_id', $productId)
            ->whereIn('status', ['pending', 'ordered']);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (int) $query->selectRaw('SUM(qty_demanded - qty_fulfilled) as total_backorder')->value('total_backorder');
    }

    /**
     * Dimensi 5: INCOMING - Barang dalam PO Supplier yang sudah dikonfirmasi tapi belum diterima via LPB.
     */
    public function getIncomingStock(int $productId): int
    {
        return (int) PurchaseOrderItem::where('product_id', $productId)
            ->whereHas('purchaseOrder', function ($q) {
                $q->whereIn('status', ['confirmed', 'partially_received']);
            })
            ->get()
            ->sum('qty_remaining');
    }

    /**
     * Evaluasi dan alokasikan stok untuk Sales Order saat dikonfirmasi.
     */
    public function allocateStockForSalesOrder(SalesOrder $order, ?int $preferredWarehouseId = null): void
    {
        $order->load(['customer', 'items.product', 'items.reservations', 'items.procurementDemands']);

        // Ambil seluruh gudang aktif
        $warehouses = Warehouse::where('is_active', true)->orderBy('id')->get();

        foreach ($order->items as $item) {
            $neededQty = $item->qty_remaining;
            $currentReserved = (int) $item->reservations->where('status', 'active')->sum(fn($r) => max(0, $r->qty_reserved - $r->qty_delivered));
            $stillNeeded = max(0, $neededQty - $currentReserved);

            if ($stillNeeded <= 0) {
                continue;
            }

            // Urutkan gudang: jika ada preferredWarehouseId, prioritaskan gudang tersebut terlebih dahulu
            $targetWarehouses = $warehouses;
            if ($preferredWarehouseId) {
                $targetWarehouses = $warehouses->sortByDesc(fn($wh) => $wh->id == $preferredWarehouseId)->values();
            }

            // Alokasikan stok dari gudang-gudang yang memiliki stok bebas (available > 0)
            foreach ($targetWarehouses as $wh) {
                if ($stillNeeded <= 0) {
                    break;
                }

                $availableInWarehouse = $this->getAvailableStock($item->product_id, $wh->id);
                if ($availableInWarehouse <= 0) {
                    continue;
                }

                $allocatable = min($availableInWarehouse, $stillNeeded);

                if ($allocatable > 0) {
                    StockReservation::create([
                        'sales_order_item_id' => $item->id,
                        'warehouse_id'        => $wh->id,
                        'qty_reserved'        => $allocatable,
                        'qty_delivered'       => 0,
                        'status'              => 'active',
                    ]);

                    $stillNeeded -= $allocatable;
                }
            }

            // Defisit (jika ada sisa yang belum ter-reserve) dicatat sebagai Procurement Demand (Backorder)
            $deficit = $stillNeeded;
            if ($deficit > 0) {
                $demandWarehouseId = $preferredWarehouseId ?? $warehouses->first()?->id;
                $existingDemand = ProcurementDemand::where('sales_order_item_id', $item->id)
                    ->whereIn('status', ['pending', 'ordered'])
                    ->first();

                if ($existingDemand) {
                    // Pastikan qty_demanded tidak terakumulasi ganda saat sync ulang
                    $targetDemanded = min($item->qty_ordered, max($existingDemand->qty_fulfilled, $stillNeeded + $existingDemand->qty_fulfilled));
                    if ($existingDemand->qty_demanded !== $targetDemanded) {
                        $existingDemand->update([
                            'qty_demanded' => $targetDemanded,
                        ]);
                    }
                } else {
                    $demandNumber = $this->generateDemandNumber();
                    ProcurementDemand::create([
                        'demand_number'       => $demandNumber,
                        'sales_order_id'      => $order->id,
                        'sales_order_item_id' => $item->id,
                        'product_id'          => $item->product_id,
                        'warehouse_id'        => $demandWarehouseId,
                        'qty_demanded'        => $deficit,
                        'qty_procured'        => 0,
                        'qty_fulfilled'       => 0,
                        'status'              => 'pending',
                        'required_date'       => $order->expected_delivery_date ?? $order->order_date,
                        'notes'               => "Kebutuhan dari SO #{$order->so_number} untuk " . ($order->customer->name ?? '-'),
                    ]);
                }
            }
        }

        $this->refreshSalesOrderFulfillment($order);
    }

    /**
     * Lepas reservasi stok dan batalkan demand saat SO dibatalkan.
     */
    public function releaseReservationsForSalesOrder(SalesOrder $order): void
    {
        $order->load(['items.reservations', 'items.procurementDemands']);

        $affectedProducts = [];

        foreach ($order->items as $item) {
            $affectedProducts[$item->product_id] = $item->product_id;

            // Batalkan semua reservasi aktif
            StockReservation::where('sales_order_item_id', $item->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            // Batalkan semua procurement demand aktif
            ProcurementDemand::where('sales_order_item_id', $item->id)
                ->whereIn('status', ['pending', 'ordered'])
                ->update(['status' => 'cancelled']);
        }

        $order->update(['fulfillment_status' => 'pending']);

        // Alokasikan stok yang baru bebas ke SO lain yang sedang antre backorder
        foreach ($affectedProducts as $productId) {
            $this->allocateStockToPendingDemands($productId);
        }
    }

    /**
     * Targeted Event-Driven Allocation: Alokasikan stok masuk (dari LPB atau pembatalan SO) ke demand backorder secara FIFO.
     */
    public function allocateStockToPendingDemands(int $productId, ?int $warehouseId = null): void
    {
        $targetWarehouseId = $warehouseId ?? Warehouse::where('is_active', true)->orderBy('id')->value('id');
        if (!$targetWarehouseId) {
            return;
        }

        $freeStock = $this->getAvailableStock($productId, $targetWarehouseId);
        if ($freeStock <= 0) {
            return;
        }

        $query = ProcurementDemand::with(['salesOrder', 'salesOrderItem'])
            ->where('procurement_demands.product_id', $productId)
            ->whereIn('procurement_demands.status', ['pending', 'ordered'])
            ->join('sales_orders', 'procurement_demands.sales_order_id', '=', 'sales_orders.id')
            ->orderBy('sales_orders.order_date', 'asc')
            ->orderBy('sales_orders.id', 'asc')
            ->select('procurement_demands.*');

        $demands = $query->get();
        $affectedSalesOrders = [];

        foreach ($demands as $demand) {
            if ($freeStock <= 0) {
                break; // Stok sudah habis dialokasikan
            }

            $unfulfilled = max(0, $demand->qty_demanded - $demand->qty_fulfilled);
            if ($unfulfilled <= 0) {
                continue;
            }

            $allocatable = min($freeStock, $unfulfilled);

            if ($allocatable > 0) {
                StockReservation::create([
                    'sales_order_item_id' => $demand->sales_order_item_id,
                    'warehouse_id'        => $targetWarehouseId,
                    'qty_reserved'        => $allocatable,
                    'qty_delivered'       => 0,
                    'status'              => 'active',
                ]);

                $newFulfilled = $demand->qty_fulfilled + $allocatable;
                $demandStatus = ($newFulfilled >= $demand->qty_demanded) ? 'fulfilled' : $demand->status;

                $demand->update([
                    'qty_fulfilled' => $newFulfilled,
                    'status'        => $demandStatus,
                ]);

                $freeStock -= $allocatable;
                $affectedSalesOrders[$demand->sales_order_id] = $demand->salesOrder;
            }
        }

        // Refresh fulfillment_status HANYA untuk SO yang terdampak
        foreach ($affectedSalesOrders as $so) {
            if ($so) {
                $this->refreshSalesOrderFulfillment($so);
            }
        }
    }

    /**
     * Sinkronisasi status dan qty_fulfilled untuk procurement demand sebuah item Sales Order.
     * Memperhitungkan kuantitas yang sudah dikirim (delivered) dan kuantitas aktif ter-reserve dari pengadaan.
     */
    public function syncDemandFulfillmentForOrderItem(SalesOrderItem $soItem): void
    {
        $soItem->load(['deliveryItems', 'reservations', 'procurementDemands']);

        $demands = $soItem->procurementDemands->where('status', '!=', 'cancelled')->sortBy('id');
        if ($demands->isEmpty()) {
            return;
        }

        $totalDemanded = (int) $demands->sum('qty_demanded');
        // Bagian pesanan yang bukan merupakan defisit demand (sudah ada stok awalnya saat SO dikonfirmasi)
        $initialInStockQty = max(0, $soItem->qty_ordered - $totalDemanded);
        $deliveredQty = (int) $soItem->deliveryItems->sum('qty_delivered');
        // Pengiriman yang dialokasikan untuk menutupi demand
        $deliveredForDemands = max(0, $deliveredQty - $initialInStockQty);

        // Kuantitas aktif ter-reserve (misalnya dari LPB yang belum dikirim)
        $activeReserved = (int) $soItem->reservations
            ->where('status', 'active')
            ->sum(fn($r) => max(0, $r->qty_reserved - $r->qty_delivered));

        $totalFulfilled = min($totalDemanded, $deliveredForDemands + $activeReserved);

        $remainingToDistribute = $totalFulfilled;

        foreach ($demands as $demand) {
            // Auto-heal jika ada data historis yang qty_demanded melebihi pesanan SO
            if ($demand->qty_demanded > $soItem->qty_ordered) {
                $demand->qty_demanded = $soItem->qty_ordered;
            }

            // Auto-link ke Purchase Order aktif jika belum terhubung tapi ada PO aktif untuk produk ini
            if (!$demand->purchase_order_id) {
                $matchingPo = \App\Models\PurchaseOrder::whereIn('status', [
                    PurchaseOrderStatus::Confirmed->value,
                    PurchaseOrderStatus::PartiallyReceived->value,
                ])
                    ->whereHas('items', fn($q) => $q->where('product_id', $demand->product_id))
                    ->orderBy('id', 'desc')
                    ->first();
                if ($matchingPo) {
                    $demand->purchase_order_id = $matchingPo->id;
                }
            } elseif ($demand->purchaseOrder && in_array($demand->purchaseOrder->status, [PurchaseOrderStatus::Cancelled])) {
                $demand->purchase_order_id = null;
            }

            $demanded = $demand->qty_demanded;
            $fulfilled = min($demanded, $remainingToDistribute);
            $remainingToDistribute = max(0, $remainingToDistribute - $fulfilled);

            $newStatus = ($fulfilled >= $demanded)
                ? 'fulfilled'
                : ($demand->purchase_order_id ? 'ordered' : 'pending');

            if ($demand->qty_fulfilled !== $fulfilled || $demand->status !== $newStatus || $demand->isDirty('purchase_order_id') || $demand->isDirty('qty_demanded')) {
                $demand->update([
                    'purchase_order_id' => $demand->purchase_order_id,
                    'qty_demanded'      => $demand->qty_demanded,
                    'qty_fulfilled'     => $fulfilled,
                    'status'            => $newStatus,
                ]);
            }
        }
    }

    /**
     * Sinkronisasi seluruh procurement demand aktif dalam sistem.
     */
    public function syncAllProcurementDemands(): void
    {
        $orderItems = SalesOrderItem::whereHas('procurementDemands', function ($q) {
            $q->where('status', '!=', 'cancelled');
        })->with(['deliveryItems', 'reservations', 'procurementDemands'])->get();

        foreach ($orderItems as $item) {
            $this->syncDemandFulfillmentForOrderItem($item);
        }
    }

    /**
     * Hitung status pemenuhan berdasarkan kuantitas terkirim dan kuantitas ter-reserve.
     */
    public function evaluateSalesOrderFulfillmentStatus(SalesOrder $order): string
    {
        $order->load(['items.deliveryItems', 'items.reservations', 'items.procurementDemands']);

        if (in_array($order->status, [SalesOrderStatus::Draft, SalesOrderStatus::WaitingApproval, SalesOrderStatus::Cancelled])) {
            return 'pending';
        }

        $allDelivered = true;
        $anyDelivered = false;
        $allReadyToShip = true;
        $totalReserved = 0;
        $totalRemaining = 0;

        foreach ($order->items as $item) {
            $ordered = $item->qty_ordered;
            $delivered = $item->qty_delivered;
            $remaining = max(0, $ordered - $delivered);
            $reserved = $item->qty_reserved;

            $totalRemaining += $remaining;
            $totalReserved += $reserved;

            if ($delivered > 0) {
                $anyDelivered = true;
            }

            if ($remaining > 0) {
                $allDelivered = false;
            }

            if ($reserved < $remaining) {
                $allReadyToShip = false;
            }
        }

        if ($allDelivered && $order->items->isNotEmpty()) {
            return 'delivered';
        }

        if ($anyDelivered && !$allDelivered) {
            return 'partially_delivered';
        }

        if ($allReadyToShip && $totalRemaining > 0) {
            return 'ready_to_ship';
        }

        if ($totalReserved > 0) {
            return 'partially_available';
        }

        return 'backorder';
    }

    /**
     * Refresh dan simpan status fulfillment ke database.
     */
    public function refreshSalesOrderFulfillment(SalesOrder $order): void
    {
        $newStatus = $this->evaluateSalesOrderFulfillmentStatus($order);
        $order->update(['fulfillment_status' => $newStatus]);
    }

    /**
     * Hitung stok fisik KARANTINA BERSIH (barang rusak/reject minus write_off & reject_out).
     */
    public function getQuarantineStock(int $productId, ?int $warehouseId = null): int
    {
        $queryIn = StockMovement::where('product_id', $productId)
            ->where('type', 'return_in_damaged');

        $queryOut = StockMovement::where('product_id', $productId)
            ->whereIn('type', ['write_off', 'reject_out']);

        if ($warehouseId) {
            $queryIn->where('warehouse_id', $warehouseId);
            $queryOut->where('warehouse_id', $warehouseId);
        }

        return max(0, (int) $queryIn->sum('quantity') - (int) $queryOut->sum('quantity'));
    }

    public function getQuarantineStockAvailable(int $productId, ?int $warehouseId = null): int
    {
        return $this->getQuarantineStock($productId, $warehouseId);
    }

    /**
     * Ambil kartu stok (detail per movement).
     */
    public function getStockCard(int $productId, ?int $warehouseId = null, ?string $dateFrom = null, ?string $dateTo = null)
    {
        $query = StockMovement::with(['user', 'warehouse'])
            ->where('product_id', $productId)
            ->orderBy('movement_date')
            ->orderBy('id');

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($dateFrom) {
            $query->whereDate('movement_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('movement_date', '<=', $dateTo);
        }

        $movements = $query->get();
        $runningQty = 0;

        return $movements->map(function ($m) use (&$runningQty) {
            $inTypes  = ['in', 'return_in', 'transfer_in', 'opening_balance'];
            $outTypes = ['out', 'return_out', 'transfer_out'];

            if (in_array($m->type, $inTypes)) {
                $runningQty += $m->quantity;
            } elseif (in_array($m->type, $outTypes)) {
                $runningQty -= $m->quantity;
            } elseif ($m->type === 'adjustment') {
                $runningQty += $m->quantity;
            }

            return [
                'movement'    => $m,
                'running_qty' => $runningQty,
            ];
        });
    }

    public function isStockSufficient(int $productId, int $warehouseId, int $requiredQty): bool
    {
        return $this->getCurrentStock($productId, $warehouseId) >= $requiredQty;
    }

    /**
     * Hitung kuantiti maksimal produk yang sah untuk dikirimkan untuk suatu Sales Order Item di gudang tertentu.
     * Rule P0.1: Deliverable = Reservasi Aktif SO ini di gudang tersebut + Free Unreserved Stock di gudang tersebut.
     * Capped pada total physical On Hand di gudang tersebut.
     */
    public function getDeliverableStockForOrderItem(SalesOrderItem $soItem, int $warehouseId): int
    {
        $onHand = $this->getOnHandStock($soItem->product_id, $warehouseId);
        if ($onHand <= 0) {
            return 0;
        }

        $activeReservationForThisItem = (int) StockReservation::where('sales_order_item_id', $soItem->id)
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'active')
            ->selectRaw('SUM(qty_reserved - qty_delivered) as active_qty')
            ->value('active_qty');

        $freeUnreservedStock = $this->getAvailableStock($soItem->product_id, $warehouseId);

        $maxDeliverable = $activeReservationForThisItem + $freeUnreservedStock;

        return min($soItem->qty_remaining, min($onHand, $maxDeliverable));
    }

    /**
     * Ambil matriks stok per gudang untuk setiap item pada Sales Order.
     * Digunakan oleh form Surat Jalan (Delivery) untuk validasi dan display real-time.
     */
    public function getWarehouseStockMatrixForOrder(SalesOrder $order): array
    {
        $order->loadMissing(['items.product', 'items.reservations']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('id')->get();

        $matrix = [];
        foreach ($order->items as $item) {
            $itemMatrix = [
                'item_id'       => $item->id,
                'product_id'    => $item->product_id,
                'qty_ordered'   => $item->qty_ordered,
                'qty_delivered' => $item->qty_delivered,
                'qty_remaining' => $item->qty_remaining,
                'warehouses'    => [],
            ];

            foreach ($warehouses as $wh) {
                $onHand = $this->getOnHandStock($item->product_id, $wh->id);
                $activeRes = (int) $item->reservations
                    ->where('warehouse_id', $wh->id)
                    ->where('status', 'active')
                    ->sum(fn($r) => max(0, $r->qty_reserved - $r->qty_delivered));
                $freeStock = $this->getAvailableStock($item->product_id, $wh->id);
                $deliverable = min($item->qty_remaining, min($onHand, $activeRes + $freeStock));

                $itemMatrix['warehouses'][$wh->id] = [
                    'warehouse_id'     => $wh->id,
                    'warehouse_name'   => $wh->name,
                    'warehouse_code'   => $wh->code,
                    'on_hand'          => $onHand,
                    'reserved_for_so'  => $activeRes,
                    'free_stock'       => $freeStock,
                    'max_deliverable'  => max(0, $deliverable),
                ];
            }

            $matrix[$item->id] = $itemMatrix;
        }

        return $matrix;
    }

    /**
     * Konsumsi reservasi stok saat Surat Jalan dibuat.
     * Jika pengiriman menggunakan stok bebas dari gudang yang berbeda dari reservasi awal,
     * otomatis kurangi/lepaskan reservasi yang menggantung di gudang lain agar tidak terjadi phantom reservation.
     */
    public function consumeDeliveryReservations(SalesOrderItem $soItem, int $warehouseId, int $qtyDelivered): void
    {
        if ($qtyDelivered <= 0) {
            return;
        }

        // 1. Konsumsi reservasi aktif di gudang pengiriman terlebih dahulu
        $remainingToFulfill = $qtyDelivered;
        $currentWarehouseReservations = StockReservation::where('sales_order_item_id', $soItem->id)
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'active')
            ->lockForUpdate()
            ->get();

        foreach ($currentWarehouseReservations as $res) {
            $unconsumed = max(0, $res->qty_reserved - $res->qty_delivered);
            $consume = min($unconsumed, $remainingToFulfill);
            if ($consume > 0) {
                $newDelivered = $res->qty_delivered + $consume;
                $resStatus = ($newDelivered >= $res->qty_reserved) ? 'fulfilled' : 'active';
                $res->update([
                    'qty_delivered' => $newDelivered,
                    'status'        => $resStatus,
                ]);
                $remainingToFulfill -= $consume;
            }
            if ($remainingToFulfill <= 0) {
                break;
            }
        }

        // 2. Jika pengiriman menggunakan stok bebas gudang ini melebihi reservasi yang ada ($remainingToFulfill > 0),
        // lepaskan/kurangi reservasi aktif di gudang lain agar tidak mengunci stok gudang lain secara ganda.
        if ($remainingToFulfill > 0) {
            $otherReservations = StockReservation::where('sales_order_item_id', $soItem->id)
                ->where('warehouse_id', '!=', $warehouseId)
                ->where('status', 'active')
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->get();

            foreach ($otherReservations as $otherRes) {
                $activeInOther = max(0, $otherRes->qty_reserved - $otherRes->qty_delivered);
                $release = min($activeInOther, $remainingToFulfill);
                if ($release > 0) {
                    $newReserved = $otherRes->qty_reserved - $release;
                    if ($newReserved <= $otherRes->qty_delivered) {
                        $otherRes->update([
                            'qty_reserved' => $otherRes->qty_delivered,
                            'status'       => $otherRes->qty_delivered > 0 ? 'fulfilled' : 'cancelled',
                        ]);
                    } else {
                        $otherRes->update([
                            'qty_reserved' => $newReserved,
                        ]);
                    }
                    $remainingToFulfill -= $release;
                }
                if ($remainingToFulfill <= 0) {
                    break;
                }
            }
        }
    }

    public function getLowStockProducts(): Collection
    {
        return Product::where('is_active', true)
            ->get()
            ->filter(function ($product) {
                $stock = $this->getCurrentStock($product->id);
                return $stock <= $product->min_stock;
            })
            ->map(function ($product) {
                $product->current_stock = $this->getCurrentStock($product->id);
                $product->quarantine_stock = $this->getQuarantineStock($product->id);
                return $product;
            });
    }

    public function getStockByWarehouse(Warehouse $warehouse): Collection
    {
        return Product::where('is_active', true)
            ->get()
            ->map(function ($product) use ($warehouse) {
                $onHand     = $this->getOnHandStock($product->id, $warehouse->id);
                $reserved   = $this->getReservedStock($product->id, $warehouse->id);
                $available  = $this->getAvailableStock($product->id, $warehouse->id);
                $backorder  = $this->getBackorderStock($product->id, $warehouse->id);
                $incoming   = $this->getIncomingStock($product->id);
                $quarantine = $this->getQuarantineStock($product->id, $warehouse->id);

                $product->on_hand_stock    = $onHand;
                $product->current_stock    = $onHand;
                $product->reserved_stock   = $reserved;
                $product->available_stock  = $available;
                $product->backorder_stock  = $backorder;
                $product->incoming_stock   = $incoming;
                $product->quarantine_stock = $quarantine;
                $product->stock_value      = $onHand * $product->purchase_price;

                return $product;
            })
            ->filter(fn($p) => $p->on_hand_stock > 0 || $p->reserved_stock > 0 || $p->backorder_stock > 0 || $p->quarantine_stock > 0 || $p->min_stock > 0)
            ->values();
    }

    /**
     * Sinkronisasi & alokasi stok untuk semua SO aktif yang belum dialokasikan.
     */
    public function syncAllPendingSalesOrders(): void
    {
        $orders = SalesOrder::whereIn('status', ['confirmed', 'partially_delivered'])
            ->where(function ($q) {
                $q->whereNull('fulfillment_status')
                  ->orWhereIn('fulfillment_status', ['pending', 'backorder', 'partially_available']);
            })
            ->orderBy('order_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($orders as $order) {
            $this->allocateStockForSalesOrder($order);
        }
    }

    private function generateDemandNumber(): string
    {
        return $this->generateDocumentNumber(ProcurementDemand::class, 'demand_number', 'DEM');
    }
}
