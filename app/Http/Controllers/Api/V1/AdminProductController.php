<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminProductController extends Controller
{
    private function checkAdmin(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.'
            ], 403);
        }

        return null;
    }

    // Menampilkan daftar produk
    public function index(Request $request)
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $query = Product::with('category');

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        $products = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'message' => 'Daftar produk berhasil diambil.',
            'data' => $products
        ]);
    }

    // Menambahkan produk
    public function store(Request $request)
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'weight' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'warranty' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $this->productSlug($validated['name'], $validated['sku']);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('products', 'public');
        }

        $product = Product::create($validated);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product->load('category')
        ], 201);
    }

    // Menampilkan detail produk
    public function show(Request $request, string $id)
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $product = Product::with('category')->find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'message' => 'Detail produk berhasil diambil.',
            'data' => $product
        ]);
    }

    // Mengubah produk
    public function update(Request $request, string $id)
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan.'
            ], 404);
        }

        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product->id)
            ],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0', 'max:4294967295'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'weight' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'warranty' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['name']) || isset($validated['sku'])) {
            $name = $validated['name'] ?? $product->name;
            $sku = $validated['sku'] ?? $product->sku;

            $validated['slug'] = $this->productSlug($name, $sku);
        }

        $previousImage = $product->image;
        $replacementImage = null;

        if ($request->hasFile('image')) {
            $replacementImage = $request->file('image')
                ->store('products', 'public');

            if (!is_string($replacementImage) || $replacementImage === '') {
                return response()->json([
                    'message' => 'Gambar produk gagal disimpan.',
                ], 500);
            }

            $validated['image'] = $replacementImage;
        }

        $product->update($validated);

        if ($replacementImage !== null && $previousImage) {
            Storage::disk('public')->delete($previousImage);
        }

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product->fresh()->load('category')
        ]);
    }

    // Menonaktifkan produk
    public function destroy(Request $request, string $id)
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan.'
            ], 404);
        }

        $product->is_active = false;
        $product->save();

        return response()->json([
            'message' => 'Produk berhasil dinonaktifkan.',
            'data' => $product
        ]);
    }

    private function productSlug(string $name, string $sku): string
    {
        $slug = Str::slug($name . '-' . $sku);

        if ($slug === '') {
            $slug = 'product-' . substr(hash('sha256', $sku), 0, 12);
        }

        if (strlen($slug) > 180) {
            $suffix = '-' . substr(hash('sha256', $sku), 0, 12);
            $slug = rtrim(substr($slug, 0, 180 - strlen($suffix)), '-') . $suffix;
        }

        return $slug;
    }
}
