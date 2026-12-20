<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function sales(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.'
            ], 403);
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $query = Order::with('items')
            ->where('payment_status', 'paid');

        if (!empty($validated['start_date'])) {
            $query->whereDate('ordered_at', '>=', $validated['start_date']);
        }

        if (!empty($validated['end_date'])) {
            $query->whereDate('ordered_at', '<=', $validated['end_date']);
        }

        $totalTransactions = (clone $query)->count();
        $totalRevenue = (clone $query)->sum('total_amount');

        $orders = (clone $query)->latest('ordered_at')->get();

        $dailySales = $orders->groupBy(function ($order) {
            return $order->ordered_at
                ? $order->ordered_at->format('Y-m-d')
                : 'Tanggal tidak tersedia';
        })->map(function ($dailyOrders, $date) {
            return [
                'date' => $date,
                'total_transactions' => $dailyOrders->count(),
                'total_revenue' => $dailyOrders->sum('total_amount'),
            ];
        })->values();

        return response()->json([
            'message' => 'Laporan penjualan berhasil diambil.',
            'data' => [
                'period' => [
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                ],
                'summary' => [
                    'total_transactions' => $totalTransactions,
                    'total_revenue' => $totalRevenue,
                    'average_transaction' => $totalTransactions > 0
                        ? round($totalRevenue / $totalTransactions, 2)
                        : 0,
                ],
                'daily_sales' => $dailySales,
                'orders' => $orders,
            ],
        ]);
    }
}
