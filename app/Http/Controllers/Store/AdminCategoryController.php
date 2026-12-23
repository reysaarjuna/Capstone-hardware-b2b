<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminCategoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.categories.index', [
            'admin' => $request->session()->get('auth_user'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        try {
            $response = $client->get(
                $this->apiBaseUrl().'/api/v1/admin/categories',
                $filters
            );
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan kategori admin belum dapat dihubungi.',
            ], 503);
        }

        if ($accessError = $this->apiAccessError($request, $response)) {
            return $accessError;
        }

        if (! $response->successful()) {
            return $this->apiError($response, 'Daftar kategori belum dapat dimuat.');
        }

        $categories = $response->json('data');

        if (
            ! is_array($categories)
            || ! is_array($categories['data'] ?? null)
            || ! is_numeric($categories['current_page'] ?? null)
            || ! is_numeric($categories['last_page'] ?? null)
            || ! is_numeric($categories['total'] ?? null)
        ) {
            return response()->json([
                'message' => 'Respons daftar kategori tidak sesuai format.',
            ], 502);
        }

        return response()->json([
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            $this->categoryRules(),
            $this->categoryValidationMessages()
        );

        return $this->sendCategoryRequest(
            $request,
            'POST',
            '/api/v1/admin/categories',
            $validated,
            'Kategori belum dapat ditambahkan.'
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate(
            $this->categoryRules(true),
            $this->categoryValidationMessages()
        );

        return $this->sendCategoryRequest(
            $request,
            'PUT',
            '/api/v1/admin/categories/'.$id,
            $validated,
            'Kategori belum dapat diperbarui.'
        );
    }

    public function deactivate(Request $request, string $id): JsonResponse
    {
        return $this->sendCategoryRequest(
            $request,
            'POST',
            '/api/v1/admin/categories/'.$id.'/deactivate',
            [],
            'Kategori belum dapat dinonaktifkan.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        return $this->sendCategoryRequest(
            $request,
            'DELETE',
            '/api/v1/admin/categories/'.$id,
            [],
            'Kategori belum dapat dihapus.'
        );
    }

    private function categoryRules(bool $updating = false): array
    {
        return [
            'name' => $updating
                ? ['sometimes', 'required', 'string', 'max:100']
                : ['required', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function categoryValidationMessages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ];
    }

    private function sendCategoryRequest(
        Request $request,
        string $method,
        string $path,
        array $payload,
        string $fallbackMessage
    ): JsonResponse {
        $client = $this->apiClient($request);

        if ($client instanceof JsonResponse) {
            return $client;
        }

        $url = $this->apiBaseUrl().$path;

        try {
            $response = match ($method) {
                'POST' => $client->post($url, $payload),
                'PUT' => $client->put($url, $payload),
                'DELETE' => $client->delete($url),
                default => response()->json([
                    'message' => 'Metode permintaan kategori tidak didukung.',
                ], 500),
            };
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Permintaan kategori gagal karena layanan tidak tersedia.',
            ], 503);
        }

        if ($response instanceof JsonResponse) {
            return $response;
        }

        return $this->relayApiResponse($request, $response, $fallbackMessage);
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

        if (! $response->successful()) {
            return $this->apiError($response, $fallbackMessage);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return response()->json([
                'message' => 'Respons layanan kategori tidak dapat dibaca.',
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
                'message' => 'Akses manajemen kategori ditolak.',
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

        if (isset($payload['products_count']) && is_numeric($payload['products_count'])) {
            $body['products_count'] = (int) $payload['products_count'];
        }

        return response()->json($body, $status);
    }
}
