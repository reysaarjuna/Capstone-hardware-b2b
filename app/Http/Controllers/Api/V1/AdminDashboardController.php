<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.'
            ], 403);
        }

        $data = [
            'products' => [
                'total' => Product::count(),
                'active' => Product::where('is_active', true)->count(),
                'inactive' => Product::where('is_active', false)->count(),
                'low_stock' => Product::where('stock', '<=', 5)
                    ->where('is_active', true)
                    ->count(),
            ],

            'orders' => [
                'total' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'processing' => Order::where('status', 'processing')->count(),
                'shipped' => Order::where('status', 'shipped')->count(),
                'delivered' => Order::where('status', 'delivered')->count(),
                'cancelled' => Order::where('status', 'cancelled')->count(),
            ],

            'payments' => [
                'unpaid' => Order::where('payment_status', 'unpaid')->count(),
                'paid' => Order::where('payment_status', 'paid')->count(),
                'rejected' => Order::where('payment_status', 'rejected')->count(),
            ],

            'revenue' => Order::where('payment_status', 'paid')
                ->sum('total_amount'),
        ];

        return response()->json([
            'message' => 'Data dashboard admin berhasil diambil.',
            'data' => $data
        ]);
    }
}
