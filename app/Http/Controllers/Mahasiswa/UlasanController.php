<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Ulasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function store(Request $request, Pesanan $pesanan): JsonResponse
    {
        $user = $request->user();

        if ((int) $pesanan->id_pembeli !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        if ($pesanan->status !== 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai.',
            ], 422);
        }

        if ($pesanan->ulasan()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah pernah diberi ulasan.',
            ], 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ]);

        $komentar = isset($validated['komentar']) ? trim((string) $validated['komentar']) : '';

        $ulasan = Ulasan::query()->create([
            'id_user' => $user->id,
            'id_pesanan' => $pesanan->id,
            'id_stan' => $pesanan->id_stan,
            'rating' => (int) $validated['rating'],
            'komentar' => $komentar !== '' ? $komentar : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Ulasan Anda berhasil disimpan.',
            'data' => $ulasan,
        ], 201);
    }
}
