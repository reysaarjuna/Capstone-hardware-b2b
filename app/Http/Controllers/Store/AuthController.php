<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin(): View|RedirectResponse
    {
        if ($destination = $this->authenticatedDestination()) {
            return redirect()->to($destination);
        }

        return view('store.auth.login');
    }

    /**
     * Menampilkan halaman registrasi.
     */
    public function showRegister(): View|RedirectResponse
    {
        if ($destination = $this->authenticatedDestination()) {
            return redirect()->to($destination);
        }

        return view('store.auth.register');
    }

    /**
     * Memproses login melalui API.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $response = Http::acceptJson()
                ->post(config('services.desnet.api_url') . '/api/v1/auth/login', [
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'device_name' => 'DESNET Web Browser',
                ]);

            if (!$response->successful()) {
                return back()
                    ->withErrors([
                        'email' => $response->json('message')
                            ?? 'Email atau password salah.',
                    ])
                    ->onlyInput('email');
            }

            $identity = $this->authenticatedIdentity($response);

            if ($identity === null) {
                return back()
                    ->withErrors([
                        'email' => 'Identitas akun tidak dapat diverifikasi. Silakan coba kembali.',
                    ])
                    ->onlyInput('email');
            }

            $this->startAuthenticatedSession($request, $identity);

            return $this->redirectAfterAuthentication(
                $identity['user'],
                'Login berhasil. Selamat datang!'
            );
        } catch (\Exception $e) {
            return back()->withErrors([
                'email' => 'Tidak dapat terhubung ke server. Silakan coba lagi.',
            ])->onlyInput('email');
        }
    }

    /**
     * Memproses registrasi melalui API.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $response = Http::acceptJson()
                ->post(config('services.desnet.api_url') . '/api/v1/auth/register', [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'password_confirmation' => $request->password_confirmation,
                    'device_name' => 'DESNET Web Browser',
                ]);

            if (!$response->successful()) {
                $errors = $response->json('errors');

                if ($errors) {
                    return back()->withErrors($errors)->withInput(
                        $request->except(['password', 'password_confirmation'])
                    );
                }

                return back()->withErrors([
                    'email' => $response->json('message')
                        ?? 'Registrasi gagal.',
                ])->withInput(
                    $request->except(['password', 'password_confirmation'])
                );
            }

            $identity = $this->authenticatedIdentity($response);

            if ($identity === null) {
                return back()
                    ->withErrors([
                        'email' => 'Identitas akun tidak dapat diverifikasi. Silakan coba kembali.',
                    ])
                    ->withInput(
                        $request->except(['password', 'password_confirmation'])
                    );
            }

            $this->startAuthenticatedSession($request, $identity);

            return $this->redirectAfterAuthentication(
                $identity['user'],
                'Registrasi berhasil. Selamat bergabung!'
            );
        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'email' => 'Tidak dapat terhubung ke server. Silakan coba lagi.',
            ])->withInput(
                $request->except(['password', 'password_confirmation'])
            );
        }
    }

    /**
     * Menampilkan profil pelanggan dari API.
     */
    public function profile(Request $request)
    {
        $response = Http::acceptJson()
            ->withToken(session('auth_token'))
           ->get(config('services.desnet.api_url') . '/api/v1/auth/profile');

        if ($response->unauthorized()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('store.login')
                ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
        }

        if (!$response->successful()) {
            return back()->withErrors([
                'email' => 'Gagal mengambil data profil.',
            ]);
        }

        $user = $response->json('data.user');

        session(['auth_user' => $user]);

        return view('store.auth.profile', compact('user'));
    }

    /**
     * Memproses logout melalui API.
     */
    public function logout(Request $request)
    {
        try {
            Http::acceptJson()
                ->withToken(session('auth_token'))
                ->post(config('services.desnet.api_url') . '/api/v1/auth/logout');
        } catch (\Exception $e) {
            // Session tetap diakhiri jika server tidak dapat dihubungi.
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('store.login')
            ->with('success', 'Anda berhasil logout.');
    }

    /**
     * Resolve the authenticated identity only from the successful API response.
     *
     * @return array{token: string, user: array}|null
     */
    private function authenticatedIdentity(Response $response): ?array
    {
        $data = $response->json('data');
        $user = is_array($data) ? ($data['user'] ?? null) : null;
        $token = is_array($data) ? ($data['token'] ?? null) : null;

        if (
            ! is_array($user)
            || ! is_string($token)
            || trim($token) === ''
            || ! is_numeric($user['id'] ?? null)
            || ! is_string($user['name'] ?? null)
            || ! is_string($user['email'] ?? null)
            || ! in_array($user['role'] ?? null, ['admin', 'customer'], true)
        ) {
            return null;
        }

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    /**
     * @param  array{token: string, user: array}  $identity
     */
    private function startAuthenticatedSession(Request $request, array $identity): void
    {
        $request->session()->regenerate();
        $request->session()->put([
            'auth_token' => $identity['token'],
            'auth_user' => $identity['user'],
        ]);
        $request->session()->forget('url.intended');
    }

    private function redirectAfterAuthentication(array $user, string $message): RedirectResponse
    {
        $route = $user['role'] === 'admin'
            ? 'admin.dashboard'
            : 'store.account';

        return redirect()->route($route)->with('success', $message);
    }

    private function authenticatedDestination(): ?string
    {
        if (! session()->has('auth_token')) {
            return null;
        }

        return match (data_get(session('auth_user'), 'role')) {
            'admin' => route('admin.dashboard'),
            'customer' => route('store.account'),
            default => null,
        };
    }
}
