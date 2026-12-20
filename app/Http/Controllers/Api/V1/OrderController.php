<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    // CHECKOUT
    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => 'required|string|max:100',
            'recipient_phone' => 'required|string|max:20',
            'shipping_address' => 'required|string',
            'shipping_city' => 'required|string|max:100',
            'shipping_province' => 'required|string|max:100',
            'shipping_postal_code' => 'required|string|max:10',
            'notes' => 'nullable|string',
        ]);

        $order = DB::transaction(function () use ($request, $validated) {

            $cart = Cart::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            if (!$cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang masih kosong.',
                ]);
            }

            $cartItems = CartItem::where('cart_id', $cart->id)
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang masih kosong.',
                ]);
            }

            $subtotal = 0;
            $orderItems = [];

            // Periksa stok dan hitung harga
            foreach ($cartItems as $item) {

                $product = Product::whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'product' => 'Ada produk yang sudah tidak tersedia.',
                    ]);
                }

                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $itemSubtotal = round(
                    (float) $product->price * $item->quantity,
                    2
                );

                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $shippingCost = 0;
            $total = round($subtotal + $shippingCost, 2);

            // Buat nomor pesanan unik
            do {
                $orderNumber = 'ORD-' . now()->format('Ymd')
                    . '-' . Str::upper(Str::random(6));
            } while (
                Order::where('order_number', $orderNumber)->exists()
            );

            // Simpan pesanan utama
            $order = Order::create([
                'user_id' => $request->user()->id,
                'order_number' => $orderNumber,

                'recipient_name' => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],

                'shipping_address' => $validated['shipping_address'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_province' => $validated['shipping_province'],
                'shipping_postal_code' => $validated['shipping_postal_code'],

                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_amount' => $total,
                'total' => $total,

                'status' => 'pending',
                'payment_status' => 'unpaid',
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            // Simpan detail pesanan dan kurangi stok
            foreach ($orderItems as $data) {

                $product = $data['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'price' => $product->price,
                    'quantity' => $data['quantity'],
                    'subtotal' => $data['subtotal'],
                ]);

                $product->decrement('stock', $data['quantity']);
            }

            // Kosongkan keranjang
            $cart->items()->delete();

            return $order;
        });

        $order->load('items.product');

        return response()->json([
            'message' => 'Checkout berhasil. Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    // RIWAYAT PESANAN
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Riwayat pesanan berhasil diambil.',
            'data' => $orders,
        ]);
    }

    // DETAIL PESANAN
    public function show(Request $request, string $orderNumber)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->with('items.product')
            ->firstOrFail();

        return response()->json([
            'message' => 'Detail pesanan berhasil diambil.',
            'data' => $order,
        ]);
    }

    // MEMILIH METODE PEMBAYARAN
    public function selectPaymentMethod(
        Request $request,
        string $orderNumber
    ) {
        $validated = $request->validate([
            'payment_method' => 'required|in:bank_transfer,e_wallet,cod',
        ]);

        $order = Order::where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (
            $order->status !== 'pending' ||
            $order->payment_status !== 'unpaid'
        ) {
            return response()->json([
                'message' => 'Metode pembayaran tidak dapat diubah untuk pesanan ini.',
            ], 422);
        }

        $order->update([
            'payment_method' => $validated['payment_method'],
        ]);

        return response()->json([
            'message' => 'Metode pembayaran berhasil dipilih.',
            'data' => $order->fresh(),
        ]);
    }

    // MEMBATALKAN PESANAN
    public function cancel(Request $request, string $orderNumber)
    {
        $order = DB::transaction(function () use ($request, $orderNumber) {

            $order = Order::where('user_id', $request->user()->id)
                ->where('order_number', $orderNumber)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $order->status !== 'pending' ||
                $order->payment_status !== 'unpaid'
            ) {
                abort(422, 'Pesanan tidak dapat dibatalkan.');
            }

            // Kembalikan stok setiap produk
            $orderItems = $order->items()->lockForUpdate()->get();

            foreach ($orderItems as $item) {
                if (!$item->product_id) {
                    continue;
                }

                $product = Product::whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $product->increment('stock', $item->quantity);
                }
            }

            // Ubah status pesanan
            $order->update([
                'status' => 'cancelled',
            ]);

            return $order;
        });

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.',
            'data' => $order->fresh(),
        ]);
    }

    public function uploadPaymentProof(Request $request, string $orderNumber)
    {
        $validated = $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $order = Order::where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (
            $order->status !== 'pending' ||
            $order->payment_status !== 'unpaid'
        ) {
            return response()->json([
                'message' => 'Bukti pembayaran tidak dapat diunggah untuk pesanan ini.'
            ], 422);
        }

        if (!in_array($order->payment_method, ['bank_transfer', 'e_wallet'])) {
            return response()->json([
                'message' => 'Metode pembayaran pesanan ini tidak memerlukan bukti transfer.'
            ], 422);
        }

        $path = $request->file('payment_proof')
            ->store('payment-proofs', 'public');

        $order->payment_proof = $path;
        $order->payment_submitted_at = now();
        $order->save();

        return response()->json([
            'message' => 'Bukti pembayaran berhasil diunggah.',
            'data' => [
                'order_number' => $order->order_number,
                'payment_proof' => $order->payment_proof,
                'payment_submitted_at' => $order->payment_submitted_at,
            ]
        ]);
    }

    public function verifyPayment(Request $request, string $orderNumber)
    {
        // Pastikan hanya admin yang dapat memverifikasi
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses ditolak. Hanya admin yang dapat memverifikasi pembayaran.'
            ], 403);
        }

        $order = Order::where('order_number', $orderNumber)
            ->firstOrFail();

        if (!$order->payment_proof) {
            return response()->json([
                'message' => 'Pesanan belum memiliki bukti pembayaran.'
            ], 422);
        }

        if (
            $order->status !== 'pending' ||
            $order->payment_status !== 'unpaid'
        ) {
            return response()->json([
                'message' => 'Pembayaran pesanan ini tidak dapat diverifikasi.'
            ], 422);
        }

        $order->payment_status = 'paid';
        $order->status = 'processing';
        $order->payment_verified_at = now();
        $order->verified_by = $request->user()->id;
        $order->save();

        return response()->json([
            'message' => 'Pembayaran berhasil diverifikasi.',
            'data' => $order->fresh()
        ]);
    }


    public function rejectPayment(Request $request, string $orderNumber)
    {
        // Pastikan hanya admin yang dapat menolak
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses ditolak. Hanya admin yang dapat menolak pembayaran.'
            ], 403);
        }

        $order = Order::where('order_number', $orderNumber)
            ->firstOrFail();

        if (!$order->payment_proof) {
            return response()->json([
                'message' => 'Pesanan belum memiliki bukti pembayaran.'
            ], 422);
        }

        if (
            $order->status !== 'pending' ||
            $order->payment_status !== 'unpaid'
        ) {
            return response()->json([
                'message' => 'Pembayaran pesanan ini tidak dapat ditolak.'
            ], 422);
        }

        $order->payment_status = 'rejected';
        $order->save();

        return response()->json([
            'message' => 'Bukti pembayaran berhasil ditolak.',
            'data' => $order->fresh()
        ]);
    }


    public function shipOrder(Request $request, string $orderNumber)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses ditolak. Hanya admin yang dapat mengatur pengiriman.'
            ], 403);
        }

        $validated = $request->validate([
            'shipping_courier' => 'required|string|max:100',
            'tracking_number' => 'required|string|max:100',
        ]);

        $order = Order::where('order_number', $orderNumber)
            ->firstOrFail();

        if (
            $order->status !== 'processing' ||
            $order->payment_status !== 'paid'
        ) {
            return response()->json([
                'message' => 'Pesanan belum siap dikirim.'
            ], 422);
        }

        $order->update([
            'shipping_courier' => $validated['shipping_courier'],
            'tracking_number' => $validated['tracking_number'],
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dikirim.',
            'data' => $order->fresh()
        ]);
    }


    public function deliverOrder(Request $request, string $orderNumber)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses ditolak. Hanya admin yang dapat mengubah status pengiriman.'
            ], 403);
        }

        $order = Order::where('order_number', $orderNumber)
            ->firstOrFail();

        if ($order->status !== 'shipped') {
            return response()->json([
                'message' => 'Pesanan belum berstatus dikirim.'
            ], 422);
        }

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil ditandai sebagai diterima.',
            'data' => $order->fresh()
        ]);
    }

    public function trackOrder(Request $request, string $orderNumber)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return response()->json([
            'message' => 'Informasi pelacakan pesanan berhasil diambil.',
            'data' => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'shipping_courier' => $order->shipping_courier,
                'tracking_number' => $order->tracking_number,
                'ordered_at' => $order->ordered_at,
                'shipped_at' => $order->shipped_at,
                'delivered_at' => $order->delivered_at,
            ]
        ]);
    }

}
