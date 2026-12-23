<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Category::query()->withCount('products');

        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        if (isset($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        $categories = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'message' => 'Daftar kategori berhasil diambil.',
            'data' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $validated = $this->validateCategory($request);

        try {
            $category = Category::query()->create($validated);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return $this->duplicateCategoryResponse();
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category->loadCount('products'),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $category = Category::query()->find($id);

        if (! $category) {
            return response()->json([
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        $validated = $this->validateCategory($request, $category);

        try {
            $category->update($validated);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return $this->duplicateCategoryResponse();
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category->fresh()->loadCount('products'),
        ]);
    }

    public function deactivate(Request $request, string $id): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        $category = Category::query()->find($id);

        if (! $category) {
            return response()->json([
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        $category->is_active = false;
        $category->save();

        return response()->json([
            'message' => 'Kategori berhasil dinonaktifkan. Relasi produk tetap dipertahankan.',
            'data' => $category->loadCount('products'),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        if ($response = $this->checkAdmin($request)) {
            return $response;
        }

        try {
            return DB::transaction(function () use ($id): JsonResponse {
                $category = Category::query()
                    ->lockForUpdate()
                    ->find($id);

                if (! $category) {
                    return response()->json([
                        'message' => 'Kategori tidak ditemukan.',
                    ], 404);
                }

                $productsCount = $category->products()->count();

                if ($productsCount > 0) {
                    return response()->json([
                        'message' => "Kategori masih digunakan oleh {$productsCount} produk. Relasi tidak diubah; nonaktifkan kategori jika tidak ingin menampilkannya.",
                        'products_count' => $productsCount,
                    ], 409);
                }

                $category->delete();

                return response()->json([
                    'message' => 'Kategori berhasil dihapus karena tidak memiliki produk terkait.',
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isForeignKeyConstraintViolation($exception)) {
                return response()->json([
                    'message' => 'Kategori masih memiliki produk terkait dan tidak dapat dihapus. Relasi tetap dipertahankan.',
                ], 409);
            }

            throw $exception;
        }
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $nameRules = $category
            ? ['sometimes', 'required', 'string', 'max:100']
            : ['required', 'string', 'max:100'];
        $uniqueName = Rule::unique('categories', 'name');

        if ($category) {
            $uniqueName->ignore($category->id);
        }

        $nameRules[] = $uniqueName;

        if ($category === null) {
            $name = $request->input('name');

            if (is_string($name)) {
                $request->merge([
                    'slug' => $this->categorySlug($name),
                ]);
            }

            $uniqueSlug = Rule::unique('categories', 'slug');
        }

        $rules = [
            'name' => $nameRules,
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($category === null) {
            $rules['slug'] = ['required', 'string', 'max:120', $uniqueSlug];
        }

        return $request->validate($rules, [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah digunakan.',
            'slug.required' => 'Slug kategori tidak dapat dibuat dari nama ini.',
            'slug.max' => 'Slug kategori terlalu panjang.',
            'slug.unique' => 'Slug kategori sudah digunakan.',
        ]);
    }

    private function categorySlug(string $name): string
    {
        $slug = Str::slug($name);
        $hashSuffix = '-'.substr(hash('sha256', $name), 0, 12);

        if ($slug === '') {
            return 'category'.$hashSuffix;
        }

        if (strlen($slug) > 120) {
            $slug = rtrim(substr($slug, 0, 120 - strlen($hashSuffix)), '-').$hashSuffix;
        }

        return $slug;
    }

    private function duplicateCategoryResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Nama atau slug kategori sudah digunakan.',
            'errors' => [
                'name' => ['Gunakan nama kategori yang belum terdaftar.'],
            ],
        ], 422);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return ($sqlState === '23000' && in_array($driverCode, [19, 1062], true))
            || $sqlState === '23505';
    }

    private function isForeignKeyConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return ($sqlState === '23000' && in_array($driverCode, [19, 1451], true))
            || $sqlState === '23503';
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
