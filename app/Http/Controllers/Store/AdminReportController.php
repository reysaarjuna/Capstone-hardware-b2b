<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class AdminReportController extends Controller
{
    public function index(): View
    {
        $endDate = now()->toDateString();

        return view('admin.reports.index', [
            'startDate' => now()->subDays(29)->toDateString(),
            'endDate' => $endDate,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $response = $client->get(
                $this->apiBaseUrl().'/api/v1/admin/reports/sales',
                $filters
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan laporan belum dapat dihubungi.',
            ], 503);
        }

        if ($accessError = $this->apiAccessError($request, $response)) {
            return $accessError;
        }

        if (! $response->successful()) {
            return $this->apiError($response, 'Laporan belum dapat dimuat.');
        }

        $data = $response->json('data');

        if (! is_array($data) || ! $this->isValidReport($data)) {
            return response()->json([
                'message' => 'Respons laporan tidak sesuai dengan format data penjualan yang diharapkan.',
            ], 502);
        }

        return response()->json([
            'report' => $this->reportSummary($data, $filters),
        ]);
    }

    private function isValidReport(array $data): bool
    {
        $summary = $data['summary'] ?? null;
        $dailySales = $data['daily_sales'] ?? null;
        $orders = $data['orders'] ?? null;

        if (
            ! is_array($summary)
            || ! is_numeric($summary['total_transactions'] ?? null)
            || ! is_numeric($summary['total_revenue'] ?? null)
            || ! is_numeric($summary['average_transaction'] ?? null)
            || ! is_array($dailySales)
            || ! is_array($orders)
            || (int) $summary['total_transactions'] !== count($orders)
        ) {
            return false;
        }

        if (
            (float) $summary['total_transactions'] < 0
            || (float) $summary['total_revenue'] < 0
            || (float) $summary['average_transaction'] < 0
        ) {
            return false;
        }

        foreach ($dailySales as $sale) {
            if (
                ! is_array($sale)
                || ! $this->isDate($sale['date'] ?? null)
                || ! is_numeric($sale['total_transactions'] ?? null)
                || ! is_numeric($sale['total_revenue'] ?? null)
                || (float) $sale['total_transactions'] < 0
                || (float) $sale['total_revenue'] < 0
            ) {
                return false;
            }
        }

        foreach ($orders as $order) {
            if (
                ! is_array($order)
                || ! is_string($order['order_number'] ?? null)
                || ! is_string($order['status'] ?? null)
                || ($order['payment_status'] ?? null) !== 'paid'
                || ! is_string($order['ordered_at'] ?? null)
                || ! $this->isDateTime($order['ordered_at'])
                || ! is_numeric($order['total_amount'] ?? null)
                || (float) $order['total_amount'] < 0
                || ! is_array($order['items'] ?? null)
            ) {
                return false;
            }

            foreach ($order['items'] as $item) {
                if (
                    ! is_array($item)
                    || ! is_string($item['product_name'] ?? null)
                    || ! is_numeric($item['quantity'] ?? null)
                    || (float) $item['quantity'] <= 0
                    || ! is_numeric($item['subtotal'] ?? null)
                    || (float) $item['subtotal'] < 0
                ) {
                    return false;
                }
            }
        }

        return true;
    }

    private function reportSummary(array $data, array $filters): array
    {
        $products = [];
        $orders = [];

        foreach ($data['orders'] as $order) {
            $items = $order['items'];

            foreach ($items as $item) {
                $productId = $item['product_id'] ?? null;
                $sku = is_string($item['sku'] ?? null) ? trim($item['sku']) : '';
                $name = $item['product_name'];
                $key = is_numeric($productId)
                    ? 'id:'.$productId
                    : ($sku !== '' ? 'sku:'.$sku : 'name:'.$name);

                if (! isset($products[$key])) {
                    $products[$key] = [
                        'name' => $name,
                        'sku' => $sku,
                        'quantity_sold' => 0,
                        'item_revenue' => 0.0,
                    ];
                }

                $products[$key]['quantity_sold'] += (int) $item['quantity'];
                $products[$key]['item_revenue'] += (float) $item['subtotal'];
            }

            $orders[] = [
                'order_number' => $order['order_number'],
                'ordered_at' => $order['ordered_at'],
                'status' => $order['status'],
                'total_amount' => (float) $order['total_amount'],
                'items_count' => count($items),
            ];
        }

        $products = array_values($products);
        usort($products, static function (array $first, array $second): int {
            return ($second['quantity_sold'] <=> $first['quantity_sold'])
                ?: ($second['item_revenue'] <=> $first['item_revenue'])
                ?: strcmp($first['name'], $second['name']);
        });

        $dailySales = array_map(
            static fn (array $sale): array => [
                'date' => $sale['date'],
                'total_transactions' => (int) $sale['total_transactions'],
                'total_revenue' => (float) $sale['total_revenue'],
            ],
            $data['daily_sales']
        );

        return [
            'period' => [
                'start_date' => $filters['start_date'],
                'end_date' => $filters['end_date'],
            ],
            'summary' => [
                'total_transactions' => (int) $data['summary']['total_transactions'],
                'total_revenue' => (float) $data['summary']['total_revenue'],
                'average_transaction' => (float) $data['summary']['average_transaction'],
            ],
            'daily_sales' => $dailySales,
            'top_products' => array_slice($products, 0, 10),
            'orders_total' => count($orders),
            'orders' => array_slice($orders, 0, 20),
        ];
    }

    private function isDate(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function isDateTime(string $value): bool
    {
        try {
            Carbon::parse($value);

            return true;
        } catch (\InvalidArgumentException) {
            return false;
        }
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
            ->timeout(15);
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
                'message' => 'Akses laporan admin ditolak.',
            ], 403);
        }

        return null;
    }

    private function apiError(Response $response, string $fallbackMessage): JsonResponse
    {
        $status = $response->status() >= 400 && $response->status() <= 599
            ? $response->status()
            : 502;

        return response()->json([
            'message' => $fallbackMessage,
        ], $status);
    }
}
