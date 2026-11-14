<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Product::query()
            ->with('category')
            ->where('is_active', true);

        // Pencarian produk
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kategori
        if (!empty($validated['category'])) {
            $category = $validated['category'];

            $query->whereHas('category', function ($q) use ($category) {
                $q->where('slug', $category)
                    ->where('is_active', true);
            });
        }

        // Filter berdasarkan brand
        if (!empty($validated['brand'])) {
            $query->where('brand', $validated['brand']);
        }

        // Pengurutan produk
        switch ($validated['sort'] ?? 'newest') {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;

            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;

            case 'name':
                $query->orderBy('name', 'asc');
                break;

            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(
            $validated['per_page'] ?? 12
        )->withQueryString();

        return ProductResource::collection($products);
    }

    /**
     * Menampilkan detail produk.
     */
    public function show(string $slug)
    {
        $product = Product::with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
