<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CartController extends Controller
{
    /**
     * Mengambil isi keranjang dari API.
     */
    public function index()
    {
        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->get(config('services.desnet.api_url') . '/api/v1/cart');

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if (!$response->successful()) {
                return back()->withErrors([
                    'cart' => 'Gagal mengambil data keranjang.'
                ]);
            }

            $cart = $response->json('data');

            return view('store.cart.index', compact('cart'));

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'cart' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    /**
     * Menambahkan produk ke keranjang.
     */
    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->post(config('services.desnet.api_url') . '/api/v1/cart/items', [
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity'],
                ]);

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if (!$response->successful()) {
                return back()->withErrors([
                    'cart' => $response->json('message')
                        ?? 'Gagal menambahkan produk ke keranjang.'
                ]);
            }

            return redirect()->route('store.cart')
                ->with('success', 'Produk berhasil ditambahkan ke keranjang.');

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'cart' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    /**
     * Mengubah jumlah produk dalam keranjang.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->put(config('services.desnet.api_url') . "/api/v1/cart/items/{$id}", [
                    'quantity' => $validated['quantity'],
                ]);

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if (!$response->successful()) {
                return back()->withErrors([
                    'cart' => $response->json('message')
                        ?? 'Gagal mengubah jumlah produk.'
                ]);
            }

            return redirect()->route('store.cart')
                ->with('success', 'Jumlah produk berhasil diperbarui.');

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'cart' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    /**
     * Menghapus satu produk dari keranjang.
     */
    public function remove($id)
    {
        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->delete(config('services.desnet.api_url') . "/api/v1/cart/items/{$id}");

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if (!$response->successful()) {
                return back()->withErrors([
                    'cart' => $response->json('message')
                        ?? 'Gagal menghapus produk.'
                ]);
            }

            return redirect()->route('store.cart')
                ->with('success', 'Produk berhasil dihapus dari keranjang.');

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'cart' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    /**
     * Mengosongkan seluruh keranjang.
     */
    public function clear()
    {
        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->delete(config('services.desnet.api_url') . '/api/v1/cart');

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if (!$response->successful()) {
                return back()->withErrors([
                    'cart' => $response->json('message')
                        ?? 'Gagal mengosongkan keranjang.'
                ]);
            }

            return redirect()->route('store.cart')
                ->with('success', 'Keranjang berhasil dikosongkan.');

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'cart' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    /**
     * Menangani token login yang sudah tidak berlaku.
     */
    private function sessionExpired()
    {
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('store.login')
            ->withErrors([
                'email' => 'Sesi login berakhir. Silakan login kembali.'
            ]);
    }
}
