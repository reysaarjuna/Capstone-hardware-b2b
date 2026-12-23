<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function index(Request $request): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(self::ORDER_STATUSES)],
            'payment_status' => ['nullable', Rule::in(self::PAYMENT_STATUSES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $orders = Order::query()
            ->select([
                'id',
                'order_number',
                'status',
                'payment_status',
                'payment_method',
                'subtotal',
                'shipping_cost',
                'total_amount',
                'ordered_at',
                'created_at',
            ])
            ->withCount('items')
            ->when(
                ! empty($filters['search']),
                fn ($query) => $query->where(
                    'order_number',
                    'like',
                    '%'.$filters['search'].'%'
                )
            )
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                isset($filters['payment_status']),
                fn ($query) => $query->where('payment_status', $filters['payment_status'])
            )
            ->orderByDesc('ordered_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Order $order): array => $this->orderSummary($order));

        return response()->json([
            'message' => 'Daftar pesanan berhasil diambil.',
            'data' => $orders,
        ]);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $order = Order::query()
            ->select([
                'id',
                'order_number',
                'status',
                'payment_status',
                'payment_method',
                'subtotal',
                'shipping_cost',
                'total_amount',
                'ordered_at',
                'created_at',
                'shipping_courier',
                'tracking_number',
                'shipped_at',
                'delivered_at',
            ])
            ->withCount('items')
            ->with(['items' => fn ($query) => $query->select([
                'id',
                'order_id',
                'product_name',
                'sku',
                'quantity',
                'price',
                'subtotal',
            ])])
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail pesanan berhasil diambil.',
            'data' => [
                ...$this->orderSummary($order),
                'shipping_courier' => $order->shipping_courier,
                'tracking_number' => $order->tracking_number,
                'shipped_at' => $order->shipped_at?->toIso8601String(),
                'delivered_at' => $order->delivered_at?->toIso8601String(),
                'items' => $order->items->map(
                    fn (OrderItem $item): array => [
                        'product_name' => $item->product_name,
                        'sku' => $item->sku,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'subtotal' => $item->subtotal,
                    ]
                )->values(),
            ],
        ]);
    }

    private function orderSummary(Order $order): array
    {
        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'subtotal' => $order->subtotal,
            'shipping_cost' => $order->shipping_cost,
            'total_amount' => $order->total_amount,
            'ordered_at' => $order->ordered_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'items_count' => (int) $order->items_count,
        ];
    }

    private function checkAdmin(Request $request): ?JsonResponse
    {
        if (! $request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.',
            ], 403);
        }

        return null;
    }
}
