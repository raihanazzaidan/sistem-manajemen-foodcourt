<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // get all users
    public function index(Request $request)
    {
        $users = User::when($request->role, fn ($q, $role) => $q->where('role', $role))
            ->latest()
            ->take(200)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengguna berhasil diambil.',
            'data' => $users,
        ]);
    }

    // create user
    public function store(Request $request)
    {
        if ($request->has('email') && is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:admin,penjual,mahasiswa'],
        ]);

        $user = User::create($validated);

        ActivityLogger::log('Tambah', 'Pengguna', "Menambahkan akun {$user->email}", $request->user(), ['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => $user,
        ], 201);
    }

    // show user detail by id
    public function show(User $user)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail user berhasil diambil.',
            'data' => $user,
        ]);
    }

    // update user
    public function update(Request $request, User $user)
    {
        if ($request->has('email') && is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'role' => ['sometimes', 'required', 'string', Rule::in(['admin', 'penjual', 'mahasiswa'])],
        ]);

        if ((int) $request->user()?->id === (int) $user->id && array_key_exists('role', $validated) && $validated['role'] !== $user->role) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat mengubah peran akun Anda sendiri.',
            ], 422);
        }

        $user->update($validated);

        ActivityLogger::log('Ubah', 'Pengguna', "Memperbarui akun {$user->email}", $request->user(), ['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diperbarui.',
            'data' => $user,
        ]);
    }

    // delete user
    public function destroy(Request $request, User $user)
    {
        if ((int) $request->user()?->id === (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        $email = $user->email;
        $userId = $user->id;
        $user->delete();

        ActivityLogger::log('Hapus', 'Pengguna', "Menghapus akun {$email}", $request->user(), ['user_id' => $userId]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil dihapus.',
        ]);
    }
}
