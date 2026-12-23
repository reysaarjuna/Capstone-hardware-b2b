<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $client = $this->apiClient($request);

        if ($client instanceof RedirectResponse) {
            return $client;
        }

        if ($client === null) {
            return view('store.orders.index', [
                'orders' => null,
                'apiError' => 'Alamat layanan pesanan belum dikonfigurasi.',
            ]);
        }

        try {
            $response = $client->get($this->apiBaseUrl().'/api/v1/orders', [
                'page' => $filters['page'] ?? 1,
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return view('store.orders.index', [
                'orders' => null,
                'apiError' => 'Riwayat pesanan belum dapat dihubungi.',
            ]);
        }

        if ($response->unauthorized()) {
            return $this->expiredSession($request);
        }

        if ($response->forbidden()) {
            abort(403);
        }

        if (! $response->successful()) {
            return view('store.orders.index', [
                'orders' => null,
                'apiError' => 'Riwayat pesanan belum dapat dimuat.',
            ]);
        }

        $orders = $response->json('data');

        if (
            ! is_array($orders)
            || ! is_array($orders['data'] ?? null)
            || ! is_numeric($orders['current_page'] ?? null)
            || ! is_numeric($orders['last_page'] ?? null)
            || ! is_numeric($orders['total'] ?? null)
        ) {
            return view('store.orders.index', [
                'orders' => null,
                'apiError' => 'Respons riwayat pesanan tidak sesuai format.',
            ]);
        }

        foreach ($orders['data'] as $order) {
            if (! is_array($order) || ! is_string($order['order_number'] ?? null)) {
                return view('store.orders.index', [
                    'orders' => null,
                    'apiError' => 'Respons riwayat pesanan tidak memuat nomor pesanan yang valid.',
                ]);
            }
        }

        $orders['data'] = array_map(
            fn (array $order): array => $this->orderSummary($order),
            $orders['data']
        );

        return view('store.orders.index', [
            'orders' => $orders,
            'apiError' => null,
        ]);
    }

    public function show(Request $request, string $orderNumber): View|RedirectResponse
    {
        $client = $this->apiClient($request);

        if ($client instanceof RedirectResponse) {
            return $client;
        }

        if ($client === null) {
            return view('store.orders.show', [
                'order' => null,
                'apiError' => 'Alamat layanan pesanan belum dikonfigurasi.',
            ]);
        }

        try {
            $response = $client->get(
                $this->apiBaseUrl().'/api/v1/orders/'.rawurlencode($orderNumber)
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return view('store.orders.show', [
                'order' => null,
                'apiError' => 'Detail pesanan belum dapat dihubungi.',
            ]);
        }

        if ($response->unauthorized()) {
            return $this->expiredSession($request);
        }

        if ($response->forbidden()) {
            abort(403);
        }

        if ($response->notFound()) {
            abort(404);
        }

        if (! $response->successful()) {
            return view('store.orders.show', [
                'order' => null,
                'apiError' => 'Detail pesanan belum dapat dimuat.',
            ]);
        }

        $order = $response->json('data');

        if (
            ! is_array($order)
            || ! is_string($order['order_number'] ?? null)
            || ! is_array($order['items'] ?? null)
        ) {
            return view('store.orders.show', [
                'order' => null,
                'apiError' => 'Respons detail pesanan tidak sesuai format.',
            ]);
        }

        return view('store.orders.show', [
            'order' => $this->orderDetail($order),
            'apiError' => null,
        ]);
    }

    private function apiClient(Request $request): PendingRequest|RedirectResponse|null
    {
        $token = $request->session()->get('auth_token');

        if (! is_string($token) || $token === '') {
            return $this->expiredSession($request);
        }

        if ($this->apiBaseUrl() === '') {
            return null;
        }

        return Http::acceptJson()
            ->withToken($token)
            ->timeout(12);
    }

    private function apiBaseUrl(): string
    {
        return rtrim((string) config('services.desnet.api_url'), '/');
    }

    private function expiredSession(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('store.login')
            ->withErrors([
                'email' => 'Sesi login berakhir. Silakan login kembali.',
            ]);
    }

    private function orderSummary(array $order): array
    {
        return [
            'order_number' => is_string($order['order_number'] ?? null)
                ? $order['order_number']
                : 'Nomor tidak tersedia',
            'status' => is_string($order['status'] ?? null) ? $order['status'] : null,
            'payment_status' => is_string($order['payment_status'] ?? null)
                ? $order['payment_status']
                : null,
            'payment_method' => is_string($order['payment_method'] ?? null)
                ? $order['payment_method']
                : null,
            'total_amount' => is_numeric($order['total_amount'] ?? null)
                ? $order['total_amount']
                : null,
            'ordered_at' => is_string($order['ordered_at'] ?? null) ? $order['ordered_at'] : null,
            'created_at' => is_string($order['created_at'] ?? null) ? $order['created_at'] : null,
        ];
    }

    private function orderDetail(array $order): array
    {
        $detail = $this->orderSummary($order);
        $detail['recipient_name'] = is_string($order['recipient_name'] ?? null)
            ? $order['recipient_name']
            : null;
        $detail['recipient_phone'] = is_string($order['recipient_phone'] ?? null)
            ? $order['recipient_phone']
            : null;
        $detail['shipping_address'] = is_string($order['shipping_address'] ?? null)
            ? $order['shipping_address']
            : null;
        $detail['shipping_city'] = is_string($order['shipping_city'] ?? null)
            ? $order['shipping_city']
            : null;
        $detail['shipping_province'] = is_string($order['shipping_province'] ?? null)
            ? $order['shipping_province']
            : null;
        $detail['shipping_postal_code'] = is_string($order['shipping_postal_code'] ?? null)
            ? $order['shipping_postal_code']
            : null;
        $detail['shipping_courier'] = is_string($order['shipping_courier'] ?? null)
            ? $order['shipping_courier']
            : null;
        $detail['tracking_number'] = is_string($order['tracking_number'] ?? null)
            ? $order['tracking_number']
            : null;
        $detail['shipped_at'] = is_string($order['shipped_at'] ?? null) ? $order['shipped_at'] : null;
        $detail['delivered_at'] = is_string($order['delivered_at'] ?? null) ? $order['delivered_at'] : null;
        $detail['subtotal'] = is_numeric($order['subtotal'] ?? null) ? $order['subtotal'] : null;
        $detail['shipping_cost'] = is_numeric($order['shipping_cost'] ?? null)
            ? $order['shipping_cost']
            : null;
        $detail['items'] = array_map(
            static fn (array $item): array => [
                'product_name' => is_string($item['product_name'] ?? null)
                    ? $item['product_name']
                    : 'Produk tidak tersedia',
                'sku' => is_string($item['sku'] ?? null) ? $item['sku'] : null,
                'quantity' => is_numeric($item['quantity'] ?? null) ? $item['quantity'] : null,
                'price' => is_numeric($item['price'] ?? null) ? $item['price'] : null,
                'subtotal' => is_numeric($item['subtotal'] ?? null) ? $item['subtotal'] : null,
            ],
            array_filter($order['items'], 'is_array')
        );

        return $detail;
    }
}
