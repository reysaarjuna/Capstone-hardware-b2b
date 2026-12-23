<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class AdminProductController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.products.index', [
            'admin' => $request->session()->get('auth_user'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $productsResponse = $client->get(
                $this->apiBaseUrl() . '/api/v1/admin/products',
                $filters
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan produk admin belum dapat dihubungi.',
            ], 503);
        }

        if ($accessError = $this->apiAccessError($request, $productsResponse)) {
            return $accessError;
        }

        if (!$productsResponse->successful()) {
            return $this->apiError($productsResponse, 'Daftar produk belum dapat dimuat.');
        }

        $products = $productsResponse->json('data');

        if (
            !is_array($products)
            || !is_array($products['data'] ?? null)
            || !is_numeric($products['current_page'] ?? null)
            || !is_numeric($products['last_page'] ?? null)
            || !is_numeric($products['total'] ?? null)
        ) {
            return response()->json([
                'message' => 'Respons daftar produk tidak sesuai format.',
            ], 502);
        }

        $categories = [];
        $categoriesError = null;

        try {
            $categoriesResponse = $client->get($this->apiBaseUrl() . '/api/v1/categories');

            if ($categoriesResponse->successful()) {
                $categoryData = $categoriesResponse->json('data');

                if (is_array($categoryData)) {
                    $categories = $categoryData;
                } else {
                    $categoriesError = 'Daftar kategori tidak tersedia dalam format yang diharapkan.';
                }
            } else {
                $categoriesError = 'Daftar kategori belum dapat dimuat.';
            }
        } catch (ConnectionException $exception) {
            report($exception);
            $categoriesError = 'Daftar kategori belum dapat dihubungi.';
        }

        return response()->json([
            'products' => $products,
            'categories' => $categories,
            'categories_error' => $categoriesError,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->productRules());

        return $this->sendProductRequest(
            $request,
            $validated,
            'POST',
            '/api/v1/admin/products'
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate($this->productRules(true));

        return $this->sendProductRequest(
            $request,
            $validated,
            'PUT',
            '/api/v1/admin/products/' . $id
        );
    }

    public function deactivate(Request $request, string $id): JsonResponse
    {
        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $response = $client->post(
                $this->apiBaseUrl() . '/api/v1/admin/products/' . $id . '/deactivate'
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Produk belum dapat dinonaktifkan karena layanan tidak tersedia.',
            ], 503);
        }

        return $this->relayApiResponse(
            $request,
            $response,
            'Produk belum dapat dinonaktifkan.'
        );
    }

    private function productRules(bool $updating = false): array
    {
        $required = $updating ? 'sometimes|required' : 'required';

        return [
            'category_id' => [$required, 'integer', 'min:1'],
            'name' => [$required, 'string', 'max:150'],
            'sku' => [$required, 'string', 'max:100'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => [$required, 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'stock' => [$required, 'integer', 'min:0', 'max:4294967295'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'weight' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'warranty' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function sendProductRequest(
        Request $request,
        array $validated,
        string $method,
        string $path
    ): JsonResponse {
        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        $image = $validated['image'] ?? null;
        unset($validated['image']);
        $url = $this->apiBaseUrl() . $path;

        try {
            if ($image instanceof UploadedFile) {
                $imagePath = $image->getRealPath();
                $stream = is_string($imagePath) ? fopen($imagePath, 'r') : false;

                if (!is_resource($stream)) {
                    return response()->json([
                        'message' => 'Gambar produk tidak dapat dibaca.',
                    ], 422);
                }

                try {
                    $client = $client->attach(
                        'image',
                        $stream,
                        $image->hashName()
                    );

                    $response = $method === 'PUT'
                        ? $client->post($url, $validated + ['_method' => 'PUT'])
                        : $client->post($url, $validated);
                } finally {
                    fclose($stream);
                }
            } else {
                $response = $method === 'PUT'
                    ? $client->put($url, $validated)
                    : $client->post($url, $validated);
            }
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Perubahan produk gagal dikirim karena layanan tidak tersedia.',
            ], 503);
        }

        return $this->relayApiResponse(
            $request,
            $response,
            'Perubahan produk belum dapat disimpan.'
        );
    }

    private function apiClient(Request $request): PendingRequest|JsonResponse
    {
        $token = $request->session()->get('auth_token');

        if (!is_string($token) || $token === '' || $this->apiBaseUrl() === '') {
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

    private function relayApiResponse(
        Request $request,
        Response $response,
        string $fallbackMessage
    ): JsonResponse {
        if ($accessError = $this->apiAccessError($request, $response)) {
            return $accessError;
        }

        if (!$response->successful()) {
            return $this->apiError($response, $fallbackMessage);
        }

        $payload = $response->json();

        if (!is_array($payload)) {
            return response()->json([
                'message' => 'Respons layanan produk tidak dapat dibaca.',
            ], 502);
        }

        return response()->json($payload, $response->status());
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
                'message' => 'Akses manajemen produk ditolak.',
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
