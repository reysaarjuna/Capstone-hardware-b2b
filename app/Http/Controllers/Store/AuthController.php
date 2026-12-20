<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin()
    {
        if (session()->has('auth_token')) {
            return redirect()->route('store.account');
        }

        return view('store.auth.login');
    }

    /**
     * Menampilkan halaman registrasi.
     */
    public function showRegister()
    {
        if (session()->has('auth_token')) {
            return redirect()->route('store.account');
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

            $data = $response->json('data');

            $request->session()->regenerate();

            session([
                'auth_token' => $data['token'],
                'auth_user' => $data['user'],
            ]);

            return redirect()
                ->route('store.account')
                ->with('success', 'Login berhasil. Selamat datang!');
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

            $data = $response->json('data');

            $request->session()->regenerate();

            session([
                'auth_token' => $data['token'],
                'auth_user' => $data['user'],
            ]);

            return redirect()
                ->route('store.account')
                ->with('success', 'Registrasi berhasil. Selamat bergabung!');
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
}
