<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    // Menampilkan daftar pengguna
    public function index(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.'
            ], 403);
        }

        $query = User::query()
            ->select('id', 'name', 'email', 'role', 'created_at');

        // Fitur pencarian nama atau email
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(10);

        return response()->json([
            'message' => 'Daftar pengguna berhasil diambil.',
            'data' => $users
        ]);
    }

    // Menampilkan detail pengguna
    public function show(Request $request, $id)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Akses hanya untuk admin.'
            ], 403);
        }

        $user = User::select(
            'id',
            'name',
            'email',
            'role',
            'created_at'
        )->find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'message' => 'Detail pengguna berhasil diambil.',
            'data' => $user
        ]);
    }
}
