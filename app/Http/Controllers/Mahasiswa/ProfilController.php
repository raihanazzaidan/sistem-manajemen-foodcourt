<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['nullable', 'string', 'max:100'],
            'fakultas' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update(['name' => trim($validated['name'])]);
        $user->loadMissing('mahasiswa');

        $user->mahasiswa()->updateOrCreate(
            ['id_user' => $user->id],
            [
                'prodi' => array_key_exists('prodi', $validated)
                    ? (trim((string) $validated['prodi']) ?: null)
                    : $user->mahasiswa?->prodi,
                'fakultas' => array_key_exists('fakultas', $validated)
                    ? (trim((string) $validated['fakultas']) ?: null)
                    : $user->mahasiswa?->fakultas,
            ]
        );

        ActivityLogger::log(
            'Ubah',
            'Profil Mahasiswa',
            "Memperbarui profil mahasiswa {$user->name}",
            $user,
            ['user_id' => $user->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Profil mahasiswa berhasil diperbarui.',
            'data' => $user->fresh('mahasiswa'),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasExistingPassword = filled($user->getAuthPassword());

        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($hasExistingPassword) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
        }

        $validated = $request->validate($rules);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        ActivityLogger::log(
            'Ubah',
            'Keamanan Akun',
            "Memperbarui kata sandi akun {$user->email}",
            $user,
            ['user_id' => $user->id]
        );

        return response()->json([
            'success' => true,
            'message' => $hasExistingPassword
                ? 'Kata sandi berhasil diperbarui.'
                : 'Kata sandi berhasil dibuat untuk akun Anda.',
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'order_updates' => ['required', 'boolean'],
            'announcements' => ['required', 'boolean'],
            'menu_recommendations' => ['required', 'boolean'],
        ]);

        $preferences = [
            'order_updates' => (bool) $validated['order_updates'],
            'announcements' => (bool) $validated['announcements'],
            'menu_recommendations' => (bool) $validated['menu_recommendations'],
        ];

        $user->mahasiswa()->updateOrCreate(
            ['id_user' => $user->id],
            ['preferensi_notifikasi' => $preferences]
        );

        ActivityLogger::log(
            'Ubah',
            'Preferensi Notifikasi',
            "Memperbarui preferensi notifikasi akun {$user->email}",
            $user,
            ['user_id' => $user->id, 'preferensi_notifikasi' => $preferences]
        );

        return response()->json([
            'success' => true,
            'message' => 'Preferensi notifikasi berhasil disimpan.',
            'data' => $preferences,
        ]);
    }
}
