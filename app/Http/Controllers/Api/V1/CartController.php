<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * Menampilkan keranjang pengguna
     */
    public function index(Request $request)
    {
        $cart = Cart::firstOrCreate([
            'user_id' => $request->user()->id
        ]);

        $cart->load('items.product');

        $subtotal = $cart->items->sum(function ($item) {
            return $item->quantity * $item->product->price;
        });

        return response()->json([
            'message' => 'Keranjang berhasil diambil.',
            'data' => [
                'cart_id' => $cart->id,
                'items' => $cart->items,
                'total_items' => $cart->items->sum('quantity'),
                'subtotal' => $subtotal,
            ]
        ]);
    }

    /**
     * Menambahkan produk ke keranjang
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Cart::firstOrCreate([
            'user_id' => $request->user()->id
        ]);

        return DB::transaction(function () use ($validated, $cart) {

            $product = Product::where('id', $validated['product_id'])
                ->lockForUpdate()
                ->first();

            if (!$product || !$product->is_active) {
                return response()->json([
                    'message' => 'Produk tidak tersedia.'
                ], 404);
            }

            $item = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->first();

            $currentQuantity = $item ? $item->quantity : 0;

            $newQuantity = $currentQuantity + $validated['quantity'];

            if ($newQuantity > $product->stock) {
                return response()->json([
                    'message' => 'Stok produk tidak mencukupi.',
                    'available_stock' => $product->stock,
                ], 422);
            }

            if ($item) {
                $item->update([
                    'quantity' => $newQuantity
                ]);
            } else {
                $item = CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => $validated['quantity'],
                ]);
            }

            return response()->json([
                'message' => 'Produk berhasil ditambahkan ke keranjang.',
                'data' => $item->load('product')
            ], 201);
        });
    }

    /**
     * Mengubah jumlah produk
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Cart::where('user_id', $request->user()->id)
            ->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Keranjang tidak ditemukan.'
            ], 404);
        }

        return DB::transaction(function () use (
            $validated, $cart, $id
        ) {

            $item = CartItem::where('cart_id', $cart->id)
                ->where('id', $id)
                ->first();

            if (!$item) {
                return response()->json([
                    'message' => 'Produk dalam keranjang tidak ditemukan.'
                ], 404);
            }

            $product = Product::where('id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product || !$product->is_active) {
                return response()->json([
                    'message' => 'Produk tidak tersedia.'
                ], 404);
            }

            if ($validated['quantity'] > $product->stock) {
                return response()->json([
                    'message' => 'Stok produk tidak mencukupi.',
                    'available_stock' => $product->stock,
                ], 422);
            }

            $item->update([
                'quantity' => $validated['quantity']
            ]);

            return response()->json([
                'message' => 'Jumlah produk berhasil diperbarui.',
                'data' => $item->load('product')
            ]);
        });
    }

    /**
     * Menghapus satu produk dari keranjang
     */
    public function destroy(Request $request, $id)
    {
        $cart = Cart::where('user_id', $request->user()->id)
            ->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Keranjang tidak ditemukan.'
            ], 404);
        }

        $item = CartItem::where('cart_id', $cart->id)
            ->where('id', $id)
            ->first();

        if (!$item) {
            return response()->json([
                'message' => 'Produk dalam keranjang tidak ditemukan.'
            ], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus dari keranjang.'
        ]);
    }

    /**
     * Mengosongkan seluruh keranjang
     */
    public function clear(Request $request)
    {
        $cart = Cart::where('user_id', $request->user()->id)
            ->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Keranjang tidak ditemukan.'
            ], 404);
        }

        $cart->items()->delete();

        return response()->json([
            'message' => 'Keranjang berhasil dikosongkan.'
        ]);
    }
}
