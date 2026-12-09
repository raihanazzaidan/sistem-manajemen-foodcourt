<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Stan;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stans = Stan::with('user')
            ->when($request->kategori, fn ($q, $kategori) => $q->where('kategori', $kategori))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar stan berhasil diambil.',
            'data' => $stans,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin' && $user->stan()->exists()) {
            throw ValidationException::withMessages([
                'stan' => ['Anda sudah memiliki stan terdaftar.'],
            ]);
        }

        $validated = $request->validate([
            'id_user' => ['nullable', 'exists:users,id'],
            'nama_stan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->role === 'admin') {
            $validated['id_user'] = $validated['id_user'] ?? $user->id;
            $validated['status'] ??= 'nonaktif';
        } else {
            $validated['id_user'] = $user->id;
            $validated['status'] = 'nonaktif';
        }

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        }

        $stan = Stan::create($validated);

        ActivityLogger::log('Tambah', 'Tenant', "Menambahkan stan {$stan->nama_stan}", $user, ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil ditambahkan.',
            'data' => $stan->load('user'),
        ], 201);
    }

    public function show(Stan $stan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail stan berhasil diambil.',
            'data' => $stan->load(['user', 'menus']),
        ]);
    }

    public function update(Request $request, Stan $stan): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            if ((int) $stan->id_user !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah stan ini.',
                ], 403);
            }

            if ($request->has('id_user') && $request->integer('id_user') !== (int) $stan->id_user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah pemilik stan.',
                ], 403);
            }

            if ($request->has('status') && $request->input('status') !== $stan->status) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya admin yang dapat mengubah status aktivasi stan.',
                ], 403);
            }
        }

        $validated = $request->validate([
            'id_user' => ['sometimes', 'required', 'exists:users,id'],
            'nama_stan' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['sometimes', 'required', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'status' => ['sometimes', 'required', Rule::in(['aktif', 'nonaktif'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->role !== 'admin') {
            unset($validated['id_user'], $validated['status']);
        }

        if ($request->hasFile('logo')) {
            if ($stan->logo) {
                Storage::disk('public')->delete($stan->logo);
            }
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        } else {
            unset($validated['logo']);
        }

        $stan->update($validated);

        ActivityLogger::log('Ubah', 'Tenant', "Memperbarui data stan {$stan->nama_stan}", $user, ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Data stan berhasil diperbarui.',
            'data' => $stan->load('user'),
        ]);
    }

    public function destroy(Request $request, Stan $stan): JsonResponse
    {
        $stan->update(['deleted_by' => $request->user()?->id]);
        $stan->delete();

        ActivityLogger::log('Hapus', 'Tenant', "Menghapus stan {$stan->nama_stan}", $request->user(), ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil dihapus.',
        ]);
    }
}
