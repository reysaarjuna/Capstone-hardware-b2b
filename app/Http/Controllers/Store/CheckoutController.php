<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CheckoutController extends Controller
{
    // MENAMPILKAN HALAMAN CHECKOUT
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
                    'checkout' => 'Gagal mengambil data keranjang.'
                ]);
            }

            $cart = $response->json('data');

            if (empty($cart['items'])) {
                return redirect()->route('store.cart')
                    ->withErrors([
                        'cart' => 'Keranjang masih kosong.'
                    ]);
            }

            return view('store.checkout.index', compact('cart'));

        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'checkout' => 'Tidak dapat terhubung ke server.'
            ]);
        }
    }

    // MEMPROSES CHECKOUT
    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'max:20'],
            'shipping_address' => ['required', 'string'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_province' => ['required', 'string', 'max:100'],
            'shipping_postal_code' => ['required', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $response = Http::acceptJson()
                ->withToken(session('auth_token'))
                ->post(
                    config('services.desnet.api_url') . '/api/v1/checkout',
                    $validated
                );

            if ($response->unauthorized()) {
                return $this->sessionExpired();
            }

            if ($response->status() === 422) {
                return back()
                    ->withErrors(
                        $response->json('errors') ?? [
                            'checkout' => 'Data checkout tidak valid.'
                        ]
                    )
                    ->withInput();
            }

            if (!$response->successful()) {
                return back()
                    ->withErrors([
                        'checkout' => $response->json('message')
                            ?? 'Checkout gagal diproses.'
                    ])
                    ->withInput();
            }

            $order = $response->json('data');

            return view('store.checkout.success', compact('order'));

        } catch (\Exception $e) {
            report($e);

            return back()
                ->withErrors([
                    'checkout' => 'Tidak dapat terhubung ke server.'
                ])
                ->withInput();
        }
    }

    // MENANGANI SESI LOGIN KEDALUWARSA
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
