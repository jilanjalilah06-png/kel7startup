<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Voucher;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class OrderPaymentService
{
    public function markAsPaid(Order $order, ?string $paymentReference = null): bool
    {
        return DB::transaction(function () use ($order, $paymentReference): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== Order::STATUS_UNPAID) {
                return false;
            }

            $lockedOrder->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
                'payment_reference' => $paymentReference ?? $lockedOrder->payment_reference,
            ]);

            foreach ($lockedOrder->items as $item) {
                $subtotal = (float) $item->harga * (int) $item->qty;
                $sellerGet = $subtotal - ($subtotal * 0.05);
                $wallet = Wallet::firstOrCreate(['user_id' => $item->seller_id]);

                $wallet->increment('saldo_pending', $sellerGet);

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'order_id' => $lockedOrder->id,
                    'tipe' => 'sale_hold',
                    'nominal' => $sellerGet,
                    'keterangan' => 'Escrow order '.$lockedOrder->kode_order.' (komisi 5% dipotong)',
                ]);
            }

            return true;
        });
    }

    public function cancelUnpaid(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== Order::STATUS_UNPAID) {
                return false;
            }

            $lockedOrder->update(['status' => Order::STATUS_CANCELLED]);

            foreach ($lockedOrder->items as $item) {
                Product::query()->findOrFail($item->product_id)->increment('stok', $item->qty);
            }

            if ($lockedOrder->voucher_id !== null) {
                $voucher = Voucher::query()->lockForUpdate()->find($lockedOrder->voucher_id);

                if ($voucher && $voucher->used_count > 0) {
                    $voucher->decrement('used_count');
                }
            }

            return true;
        });
    }
}
