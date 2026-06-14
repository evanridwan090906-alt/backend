<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Inventory;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function checkout(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|string',
            'paid_amount' => 'required|numeric',
            'discount_amount' => 'required|numeric',
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $user = $request->user();

        // Menggunakan Database Transaction untuk mencegah race condition
        DB::beginTransaction();

        try {
            $subtotal = 0;
            $itemsToProcess = [];

            foreach ($request->items as $item) {
                // lockForUpdate() memaksa kueri lain menunggu sampai transaksi ini SELESAI
                $inventory = Inventory::where('tenant_id', $user->tenant_id)
                    ->where('outlet_id', $user->outlet_id)
                    ->where('product_id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$inventory || $inventory->stock < $item['quantity']) {
                    throw new \Exception("Stok tidak mencukupi untuk Product ID: " . $item['product_id']);
                }

                $product = $inventory->product;
                $itemSubtotal = $product->selling_price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $itemsToProcess[] = [
                    'inventory' => $inventory,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->selling_price,
                ];
            }

            $totalAfterDiscount = max(0, $subtotal - $request->discount_amount);
            $tax = round($totalAfterDiscount * 0.11);
            $grandTotal = $totalAfterDiscount + $tax;

            // Simpan Master Transaksi
            $transaction = Transaction::create([
                'tenant_id' => $user->tenant_id,
                'outlet_id' => $user->outlet_id,
                'user_id' => $user->id,
                'invoice_number' => 'INV-' . strtoupper(Str::random(8)) . date('YmdHis'),
                'subtotal_amount' => $subtotal,
                'discount_amount' => $request->discount_amount,
                'tax_amount' => $tax,
                'grand_total' => $grandTotal,
                'payment_method' => $request->payment_method,
                'paid_amount' => $request->paid_amount,
                'change_amount' => $request->paid_amount - $grandTotal,
            ]);

            // Kurangi stok dan simpan detail transaksi
            foreach ($itemsToProcess as $proc) {
                $proc['inventory']->decrement('stock', $proc['quantity']);

                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $proc['product_id'],
                    'quantity' => $proc['quantity'],
                    'price' => $proc['price'],
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diamankan',
                'receipt' => $transaction
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}