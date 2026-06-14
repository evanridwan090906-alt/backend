<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\StockMutation;
use App\Models\StockTransfer;
use App\Models\StockTransferDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TransferController — ApexPOS Engine
 *
 * Menangani operasi transfer stok antar-outlet dalam satu tenant.
 * Semua operasi dibungkus dalam Database Transaction untuk menjamin
 * atomisitas — jika salah satu langkah gagal, semua perubahan di-rollback.
 *
 * Endpoints:
 * - POST /api/transfers/send      → sendTransfer()   : Kirim stok ke outlet lain
 * - POST /api/transfers/receive   → receiveTransfer() : Konfirmasi penerimaan stok
 * - GET  /api/transfers           → index()           : Riwayat semua transfer
 * - GET  /api/transfers/{id}      → show()            : Detail satu transfer
 */
class TransferController extends Controller
{
    /**
     * Kirim Transfer Stok Antar Outlet
     *
     * Alur proses (semua dalam satu DB Transaction):
     * 1. Validasi input: from_outlet_id, to_outlet_id, product_id, qty
     * 2. Cek stok di outlet asal — jika tidak cukup, return error JSON
     * 3. Buat record induk di `stock_transfers` (status: in_transit)
     * 4. Buat record detail di `stock_transfer_details`
     * 5. Kurangi stok di `inventories` outlet asal
     * 6. Catat riwayat di `stock_mutations` (type: transfer_out)
     * 7. Commit jika semua berhasil
     *
     * CATATAN: Stok di outlet tujuan BELUM bertambah saat ini.
     * Stok tujuan baru bertambah setelah receiveTransfer() dipanggil
     * dan status diubah menjadi 'received'.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendTransfer(Request $request): JsonResponse
    {
        // =====================================================================
        // VALIDASI INPUT
        // =====================================================================
        $validated = $request->validate([
            'from_outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'to_outlet_id'   => ['required', 'integer', 'exists:outlets,id', 'different:from_outlet_id'],
            'product_id'     => ['required', 'integer', 'exists:products,id'],
            'qty'            => ['required', 'integer', 'min:1'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ], [
            'from_outlet_id.required'  => 'Outlet asal wajib dipilih.',
            'from_outlet_id.exists'    => 'Outlet asal tidak ditemukan.',
            'to_outlet_id.required'    => 'Outlet tujuan wajib dipilih.',
            'to_outlet_id.exists'      => 'Outlet tujuan tidak ditemukan.',
            'to_outlet_id.different'   => 'Outlet tujuan tidak boleh sama dengan outlet asal.',
            'product_id.required'      => 'Produk wajib dipilih.',
            'product_id.exists'        => 'Produk tidak ditemukan.',
            'qty.required'             => 'Jumlah transfer wajib diisi.',
            'qty.min'                  => 'Jumlah transfer minimal 1 unit.',
        ]);

        $user = $request->user();

        // =====================================================================
        // CEK STOK OUTLET ASAL SEBELUM TRANSACTION
        // =====================================================================
        $inventory = Inventory::withoutGlobalScopes()
            ->where('tenant_id',  $user->tenant_id)
            ->where('outlet_id',  $validated['from_outlet_id'])
            ->where('product_id', $validated['product_id'])
            ->first();

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventori produk di outlet asal tidak ditemukan. Pastikan produk terdaftar di outlet tersebut.',
                'data'    => null,
            ], 404);
        }

        if ($inventory->stock < $validated['qty']) {
            return response()->json([
                'success' => false,
                'message' => "Stok tidak mencukupi. Stok tersedia: {$inventory->stock} unit, dibutuhkan: {$validated['qty']} unit.",
                'data'    => [
                    'stock_available' => $inventory->stock,
                    'qty_requested'   => $validated['qty'],
                    'shortage'        => $validated['qty'] - $inventory->stock,
                ],
            ], 422);
        }

        // =====================================================================
        // DATABASE TRANSACTION
        // =====================================================================
        DB::beginTransaction();

        try {
            // -----------------------------------------------------------------
            // LANGKAH 1: Buat record induk StockTransfer
            // -----------------------------------------------------------------
            $transfer = StockTransfer::create([
                'tenant_id'      => $user->tenant_id,
                'from_outlet_id' => $validated['from_outlet_id'],
                'to_outlet_id'   => $validated['to_outlet_id'],
                'courier_id'     => null,
                'vehicle_id'     => null,
                'status'         => 'in_transit',
                'transfer_date'  => now()->toDateString(),
                'received_date'  => null,
                'notes'          => $validated['notes'] ?? null,
            ]);

            // -----------------------------------------------------------------
            // LANGKAH 2: Buat record detail StockTransferDetail
            // -----------------------------------------------------------------
            $detail = StockTransferDetail::create([
                'stock_transfer_id'  => $transfer->id,
                'product_id'         => $validated['product_id'],
                'quantity_requested' => $validated['qty'],
                'quantity_sent'      => $validated['qty'],
            ]);

            // -----------------------------------------------------------------
            // LANGKAH 3: Kurangi stok di outlet asal
            // Menggunakan decrement() untuk atomic DB-level operation,
            // menghindari race condition pada concurrent requests.
            // -----------------------------------------------------------------
            $inventory->decrement('stock', $validated['qty']);
            $inventory->refresh();

            // -----------------------------------------------------------------
            // LANGKAH 4: Catat riwayat mutasi stok (type: transfer_out)
            // -----------------------------------------------------------------
            $mutation = StockMutation::create([
                'tenant_id'    => $user->tenant_id,
                'outlet_id'    => $validated['from_outlet_id'],
                'product_id'   => $validated['product_id'],
                'user_id'      => $user->id,
                'quantity'     => $validated['qty'],
                'type'         => 'transfer_out',
                'reference_id' => $transfer->id,
                'notes'        => "Transfer keluar ke outlet ID {$validated['to_outlet_id']}. Transfer ID: {$transfer->id}.",
            ]);

            DB::commit();

            // Load relasi untuk response
            $transfer->load(['fromOutlet:id,name,type', 'toOutlet:id,name,type', 'details.product:id,sku,name']);

            Log::info('Stock transfer berhasil dikirim.', [
                'transfer_id'    => $transfer->id,
                'from_outlet_id' => $validated['from_outlet_id'],
                'to_outlet_id'   => $validated['to_outlet_id'],
                'product_id'     => $validated['product_id'],
                'qty'            => $validated['qty'],
                'stock_after'    => $inventory->stock,
                'user_id'        => $user->id,
                'tenant_id'      => $user->tenant_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Transfer {$validated['qty']} unit berhasil dikirim. Status: in_transit.",
                'data'    => [
                    'transfer'  => [
                        'id'          => $transfer->id,
                        'status'      => $transfer->status,
                        'from_outlet' => [
                            'id'   => $transfer->fromOutlet->id,
                            'name' => $transfer->fromOutlet->name,
                            'type' => $transfer->fromOutlet->type,
                        ],
                        'to_outlet'   => [
                            'id'   => $transfer->toOutlet->id,
                            'name' => $transfer->toOutlet->name,
                            'type' => $transfer->toOutlet->type,
                        ],
                        'details'     => $transfer->details->map(fn ($d) => [
                            'product_id'         => $d->product_id,
                            'product_sku'        => $d->product->sku ?? null,
                            'product_name'       => $d->product->name ?? null,
                            'quantity_requested' => $d->quantity_requested,
                            'quantity_sent'      => $d->quantity_sent,
                        ]),
                        'transfer_date' => $transfer->transfer_date?->format('Y-m-d'),
                        'notes'         => $transfer->notes,
                    ],
                    'mutation'  => [
                        'id'       => $mutation->id,
                        'type'     => $mutation->type,
                        'quantity' => $mutation->quantity,
                        'notes'    => $mutation->notes,
                    ],
                    'inventory' => [
                        'outlet_id'     => $inventory->outlet_id,
                        'product_id'    => $inventory->product_id,
                        'stock_before'  => $inventory->stock + $validated['qty'],
                        'stock_deducted'=> $validated['qty'],
                        'stock_after'   => $inventory->stock,
                        'minimum_stock' => $inventory->minimum_stock,
                        'is_low_stock'  => $inventory->isLowStock(),
                    ],
                ],
            ], 201);

        } catch (Throwable $e) {
            DB::rollBack();

            Log::error('Stock transfer gagal.', [
                'error'  => $e->getMessage(),
                'file'   => $e->getFile(),
                'line'   => $e->getLine(),
                'input'  => $validated,
                'user'   => $user->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Transfer stok gagal karena kesalahan sistem. Semua perubahan dibatalkan.',
                'data'    => null,
            ], 500);
        }
    }

    /**
     * Konfirmasi Penerimaan Transfer (Receive)
     *
     * Dipanggil oleh outlet tujuan untuk mengonfirmasi bahwa stok telah diterima.
     * Alur:
     * 1. Ubah status transfer dari 'in_transit' → 'received'
     * 2. Tambah stok di inventori outlet tujuan
     * 3. Catat mutasi masuk (type: transfer_in)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int                       $id  ID StockTransfer
     * @return \Illuminate\Http\JsonResponse
     */
    public function receiveTransfer(Request $request, int $id): JsonResponse
    {
        $transfer = StockTransfer::with('details')->findOrFail($id);
        $user     = $request->user();

        if (! $transfer->isInTransit()) {
            return response()->json([
                'success' => false,
                'message' => "Transfer tidak dapat diterima. Status saat ini: '{$transfer->status}'. Hanya transfer berstatus 'in_transit' yang bisa dikonfirmasi.",
                'data'    => null,
            ], 422);
        }

        DB::beginTransaction();

        try {
            foreach ($transfer->details as $detail) {
                // Tambah stok di inventori outlet tujuan
                $inventoryDest = Inventory::withoutGlobalScopes()
                    ->where('tenant_id',  $transfer->tenant_id)
                    ->where('outlet_id',  $transfer->to_outlet_id)
                    ->where('product_id', $detail->product_id)
                    ->first();

                if ($inventoryDest) {
                    $inventoryDest->increment('stock', $detail->quantity_sent);
                }

                // Catat mutasi masuk
                StockMutation::create([
                    'tenant_id'    => $transfer->tenant_id,
                    'outlet_id'    => $transfer->to_outlet_id,
                    'product_id'   => $detail->product_id,
                    'user_id'      => $user->id,
                    'quantity'     => $detail->quantity_sent,
                    'type'         => 'transfer_in',
                    'reference_id' => $transfer->id,
                    'notes'        => "Transfer masuk dari outlet ID {$transfer->from_outlet_id}. Transfer ID: {$transfer->id}.",
                ]);
            }

            // Update status transfer menjadi received
            $transfer->update([
                'status'        => 'received',
                'received_date' => now()->toDateString(),
            ]);

            DB::commit();

            Log::info('Stock transfer diterima.', [
                'transfer_id' => $transfer->id,
                'received_by' => $user->id,
                'tenant_id'   => $transfer->tenant_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Transfer ID {$transfer->id} berhasil diterima. Stok outlet tujuan telah diperbarui.",
                'data'    => [
                    'transfer_id'   => $transfer->id,
                    'status'        => 'received',
                    'received_date' => now()->toDateString(),
                    'received_by'   => $user->name,
                ],
            ], 200);

        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Konfirmasi penerimaan gagal. Semua perubahan dibatalkan.',
                'data'    => null,
            ], 500);
        }
    }

    /**
     * Daftar Semua Transfer Stok
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $transfers = StockTransfer::with([
            'fromOutlet:id,name,type',
            'toOutlet:id,name,type',
            'details.product:id,sku,name',
        ])
        ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
        ->latest()
        ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat transfer berhasil diambil.',
            'meta'    => ['total' => $transfers->count()],
            'data'    => $transfers->map(fn ($t) => [
                'id'          => $t->id,
                'status'      => $t->status,
                'from_outlet' => $t->fromOutlet?->name,
                'to_outlet'   => $t->toOutlet?->name,
                'items'       => $t->details->count(),
                'date'        => $t->transfer_date?->format('Y-m-d'),
            ]),
        ], 200);
    }

    /**
     * Detail Satu Transfer
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $transfer = StockTransfer::with([
            'fromOutlet:id,name,type',
            'toOutlet:id,name,type',
            'details.product:id,sku,name,selling_price',
            'courier:id,name',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail transfer berhasil diambil.',
            'data'    => [
                'id'            => $transfer->id,
                'status'        => $transfer->status,
                'from_outlet'   => $transfer->fromOutlet,
                'to_outlet'     => $transfer->toOutlet,
                'courier'       => $transfer->courier,
                'transfer_date' => $transfer->transfer_date?->format('Y-m-d'),
                'received_date' => $transfer->received_date?->format('Y-m-d'),
                'notes'         => $transfer->notes,
                'details'       => $transfer->details->map(fn ($d) => [
                    'product_sku'        => $d->product->sku ?? null,
                    'product_name'       => $d->product->name ?? null,
                    'quantity_requested' => $d->quantity_requested,
                    'quantity_sent'      => $d->quantity_sent,
                    'shortfall'          => $d->shortfall,
                    'is_partial'         => $d->isPartial(),
                ]),
            ],
        ], 200);
    }
}
