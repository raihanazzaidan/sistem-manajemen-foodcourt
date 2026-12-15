<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MejaController extends Controller
{
    /**
     * Daftar meja aktif untuk pembeli saat checkout (publik).
     */
    public function index(): JsonResponse
    {
        $mejas = Meja::query()
            ->where('is_active', true)
            ->orderBy('nomor')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar meja aktif berhasil diambil.',
            'data' => $mejas,
        ]);
    }

    /**
     * Daftar seluruh meja untuk Admin (termasuk yang nonaktif).
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $mejas = Meja::query()
            ->when(
                $request->has('is_active'),
                fn ($q) => $q->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN))
            )
            ->orderBy('nomor')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar master meja berhasil diambil.',
            'data' => $mejas,
        ]);
    }

    /**
     * Menambahkan master meja baru (khusus Admin).
     */
    public function store(Request $request): JsonResponse
    {
        $nomorInput = $request->input('nomor_meja', $request->input('nomor'));
        $request->merge(['nomor' => is_string($nomorInput) ? trim($nomorInput) : $nomorInput]);

        $validated = $request->validate([
            'nomor' => ['required', 'string', 'max:50', 'unique:mejas,nomor'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nomor.required' => 'Nomor meja wajib diisi.',
            'nomor.max' => 'Nomor meja maksimal 50 karakter.',
            'nomor.unique' => 'Nomor meja tersebut sudah terdaftar.',
            'keterangan.max' => 'Keterangan meja maksimal 255 karakter.',
        ]);

        $meja = Meja::query()->create([
            'nomor' => trim($validated['nomor']),
            'keterangan' => isset($validated['keterangan']) ? trim((string) $validated['keterangan']) ?: null : null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        ActivityLogger::log('Tambah', 'Meja', "Menambahkan meja {$meja->nomor}", $request->user(), ['meja_id' => $meja->id]);

        return response()->json([
            'success' => true,
            'message' => 'Meja berhasil ditambahkan.',
            'data' => $meja,
        ], 201);
    }

    /**
     * Detail satu meja (khusus Admin).
     */
    public function show(Meja $meja): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail meja berhasil diambil.',
            'data' => $meja,
        ]);
    }

    /**
     * Memperbarui data meja (khusus Admin).
     */
    public function update(Request $request, Meja $meja): JsonResponse
    {
        if ($request->has('nomor_meja') || $request->has('nomor')) {
            $nomorInput = $request->input('nomor_meja', $request->input('nomor'));
            $request->merge(['nomor' => is_string($nomorInput) ? trim($nomorInput) : $nomorInput]);
        }

        $validated = $request->validate([
            'nomor' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('mejas', 'nomor')->ignore($meja->id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nomor.required' => 'Nomor meja wajib diisi.',
            'nomor.max' => 'Nomor meja maksimal 50 karakter.',
            'nomor.unique' => 'Nomor meja tersebut sudah terdaftar.',
            'keterangan.max' => 'Keterangan meja maksimal 255 karakter.',
        ]);

        if (array_key_exists('nomor', $validated)) {
            $validated['nomor'] = trim($validated['nomor']);
        }
        if (array_key_exists('keterangan', $validated)) {
            $validated['keterangan'] = trim((string) ($validated['keterangan'] ?? '')) ?: null;
        }

        $meja->update($validated);

        ActivityLogger::log('Ubah', 'Meja', "Memperbarui meja {$meja->nomor}", $request->user(), ['meja_id' => $meja->id]);

        return response()->json([
            'success' => true,
            'message' => 'Data meja berhasil diperbarui.',
            'data' => $meja->fresh(),
        ]);
    }

    /**
     * Menghapus master meja (khusus Admin).
     */
    public function destroy(Request $request, Meja $meja): JsonResponse
    {
        $meja->update(['deleted_by' => $request->user()?->id]);
        $meja->delete();

        ActivityLogger::log('Hapus', 'Meja', "Menghapus meja {$meja->nomor}", $request->user(), ['meja_id' => $meja->id]);

        return response()->json([
            'success' => true,
            'message' => 'Meja berhasil dihapus.',
        ]);
    }
}
