<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.dashboard', [
            'admin' => $request->session()->get('auth_user'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $token = $request->session()->get('auth_token');
        $apiUrl = rtrim((string) config('services.desnet.api_url'), '/');

        if (!is_string($token) || $token === '' || $apiUrl === '') {
            return response()->json([
                'message' => 'Sesi admin atau alamat API tidak tersedia.',
            ], 503);
        }

        $api = Http::acceptJson()
            ->withToken($token)
            ->timeout(8);

        try {
            $dashboardResponse = $api->get($apiUrl . '/api/v1/admin/dashboard');
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan dashboard belum dapat dihubungi.',
            ], 503);
        }

        if ($dashboardResponse->unauthorized()) {
            return $this->expiredSession($request);
        }

        if ($dashboardResponse->forbidden()) {
            return response()->json([
                'message' => 'Akses dashboard admin ditolak.',
            ], 403);
        }

        $stats = $dashboardResponse->json('data');

        if (!$dashboardResponse->successful() || !is_array($stats) || !$this->hasValidStats($stats)) {
            return response()->json([
                'message' => 'Data statistik tidak tersedia dalam format yang diharapkan.',
            ], 502);
        }

        $today = now()->startOfDay();
        $startDate = $today->copy()->subDays(6)->toDateString();
        $endDate = $today->toDateString();

        try {
            $salesResponse = $api->get($apiUrl . '/api/v1/admin/reports/sales', [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'stats' => $stats,
                'sales' => null,
                'sales_error' => 'Aktivitas penjualan belum dapat dimuat.',
            ]);
        }

        if ($salesResponse->unauthorized()) {
            return $this->expiredSession($request);
        }

        if ($salesResponse->forbidden()) {
            return response()->json([
                'message' => 'Akses dashboard admin ditolak.',
            ], 403);
        }

        $salesData = $salesResponse->json('data');

        if (!$salesResponse->successful() || !is_array($salesData) || !$this->hasValidSalesData($salesData)) {
            return response()->json([
                'stats' => $stats,
                'sales' => null,
                'sales_error' => 'Aktivitas penjualan tidak tersedia dalam format yang diharapkan.',
            ]);
        }

        return response()->json([
            'stats' => $stats,
            'sales' => $this->salesSummary($salesData, $today),
            'sales_error' => null,
        ]);
    }

    private function expiredSession(Request $request): JsonResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Sesi login berakhir. Silakan login kembali.',
            'redirect' => route('store.login'),
        ], 401);
    }

    private function hasValidStats(array $stats): bool
    {
        $groups = [
            'products' => ['total', 'active', 'inactive', 'low_stock'],
            'orders' => ['total', 'pending', 'processing', 'shipped', 'delivered', 'cancelled'],
            'payments' => ['unpaid', 'paid', 'rejected'],
        ];

        foreach ($groups as $group => $fields) {
            if (!is_array($stats[$group] ?? null)) {
                return false;
            }

            foreach ($fields as $field) {
                if (!is_numeric($stats[$group][$field] ?? null) || (float) $stats[$group][$field] < 0) {
                    return false;
                }
            }
        }

        return is_numeric($stats['revenue'] ?? null) && (float) $stats['revenue'] >= 0;
    }

    private function hasValidSalesData(array $salesData): bool
    {
        if (!is_array($salesData['daily_sales'] ?? null) || !is_array($salesData['orders'] ?? null)) {
            return false;
        }

        foreach ($salesData['daily_sales'] as $sale) {
            if (
                !is_array($sale)
                || !$this->isValidDate($sale['date'] ?? null)
                || !is_numeric($sale['total_transactions'] ?? null)
                || !is_numeric($sale['total_revenue'] ?? null)
                || (float) $sale['total_transactions'] < 0
                || (float) $sale['total_revenue'] < 0
            ) {
                return false;
            }
        }

        foreach ($salesData['orders'] as $order) {
            if (
                !is_array($order)
                || !is_string($order['order_number'] ?? null)
                || !is_string($order['ordered_at'] ?? null)
                || !is_numeric($order['total_amount'] ?? null)
                || !is_string($order['status'] ?? null)
                || !is_string($order['payment_status'] ?? null)
                || (float) $order['total_amount'] < 0
            ) {
                return false;
            }
        }

        return true;
    }

    private function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function salesSummary(array $salesData, Carbon $today): array
    {
        $salesByDate = [];

        foreach ($salesData['daily_sales'] as $sale) {
            $salesByDate[$sale['date']] = [
                'total_transactions' => (int) $sale['total_transactions'],
                'total_revenue' => (float) $sale['total_revenue'],
            ];
        }

        $dailySales = [];
        $hasSales = false;

        for ($offset = 6; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset)->toDateString();
            $sale = $salesByDate[$date] ?? [
                'total_transactions' => 0,
                'total_revenue' => 0,
            ];

            if ($sale['total_transactions'] > 0) {
                $hasSales = true;
            }

            $dailySales[] = [
                'date' => $date,
                'total_transactions' => $sale['total_transactions'],
                'total_revenue' => $sale['total_revenue'],
            ];
        }

        $orders = array_map(
            static fn (array $order): array => [
                'order_number' => $order['order_number'],
                'ordered_at' => $order['ordered_at'],
                'total_amount' => (float) $order['total_amount'],
                'status' => $order['status'],
            ],
            array_slice($salesData['orders'], 0, 5)
        );

        return [
            'daily_sales' => $dailySales,
            'has_sales' => $hasSales,
            'orders' => $orders,
        ];
    }
}
