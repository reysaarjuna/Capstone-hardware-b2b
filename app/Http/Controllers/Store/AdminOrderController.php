<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    private const ORDER_STATUSES = [
        'pending',
        'processing',
        'shipped',
        'delivered',
        'cancelled',
    ];

    private const PAYMENT_STATUSES = [
        'unpaid',
        'paid',
        'rejected',
    ];

    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'admin' => $request->session()->get('auth_user'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(self::ORDER_STATUSES)],
            'payment_status' => ['nullable', Rule::in(self::PAYMENT_STATUSES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $response = $client->get(
                $this->apiBaseUrl().'/api/v1/admin/orders',
                $filters
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan pesanan admin belum dapat dihubungi.',
            ], 503);
        }

        if ($accessError = $this->apiAccessError($request, $response)) {
            return $accessError;
        }

        if (! $response->successful()) {
            return $this->apiError($response, 'Daftar pesanan belum dapat dimuat.');
        }

        $orders = $response->json('data');

        if (
            ! is_array($orders)
            || ! is_array($orders['data'] ?? null)
            || ! is_numeric($orders['current_page'] ?? null)
            || ! is_numeric($orders['last_page'] ?? null)
            || ! is_numeric($orders['total'] ?? null)
        ) {
            return response()->json([
                'message' => 'Respons daftar pesanan tidak sesuai format.',
            ], 502);
        }

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $response = $client->get(
                $this->apiBaseUrl().'/api/v1/admin/orders/'.rawurlencode($orderNumber)
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Detail pesanan belum dapat dimuat karena layanan tidak tersedia.',
            ], 503);
        }

        if ($accessError = $this->apiAccessError($request, $response)) {
            return $accessError;
        }

        if (! $response->successful()) {
            return $this->apiError($response, 'Detail pesanan belum dapat dimuat.');
        }

        $order = $response->json('data');

        if (
            ! is_array($order)
            || ! is_string($order['order_number'] ?? null)
            || ! is_array($order['items'] ?? null)
        ) {
            return response()->json([
                'message' => 'Respons detail pesanan tidak sesuai format.',
            ], 502);
        }

        return response()->json([
            'order' => $order,
        ]);
    }

    private function apiClient(Request $request): PendingRequest|JsonResponse
    {
        $token = $request->session()->get('auth_token');

        if (! is_string($token) || $token === '' || $this->apiBaseUrl() === '') {
            return response()->json([
                'message' => 'Sesi admin atau alamat API tidak tersedia.',
            ], 503);
        }

        return Http::acceptJson()
            ->withToken($token)
            ->timeout(12);
    }

    private function apiBaseUrl(): string
    {
        return rtrim((string) config('services.desnet.api_url'), '/');
    }

    private function apiAccessError(Request $request, Response $response): ?JsonResponse
    {
        if ($response->unauthorized()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Sesi login berakhir. Silakan login kembali.',
                'redirect' => route('store.login'),
            ], 401);
        }

        if ($response->forbidden()) {
            return response()->json([
                'message' => 'Akses manajemen pesanan ditolak.',
            ], 403);
        }

        return null;
    }

    private function apiError(Response $response, string $fallbackMessage): JsonResponse
    {
        $payload = $response->json();
        $message = is_array($payload) && is_string($payload['message'] ?? null)
            ? $payload['message']
            : $fallbackMessage;
        $status = $response->status() >= 400 && $response->status() <= 599
            ? $response->status()
            : 502;
        $body = ['message' => $message];

        if (is_array($payload) && is_array($payload['errors'] ?? null)) {
            $body['errors'] = $payload['errors'];
        }

        return response()->json($body, $status);
    }
}
