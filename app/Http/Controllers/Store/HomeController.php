<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $productQuery = Product::query()
            ->with('category')
            ->where('is_active', true);

        // Pencarian produk
        if ($request->filled('search')) {
            $search = $request->search;

            $productQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter kategori
        if ($request->filled('category')) {
            $productQuery->whereHas('category', function ($query) use ($request) {
                $query->where('slug', $request->category)
                    ->where('is_active', true);
            });
        }

        $products = $productQuery
            ->latest()
            ->take(8)
            ->get();

        return view('store.home', compact(
            'categories',
            'products'
        ));
    }
}
