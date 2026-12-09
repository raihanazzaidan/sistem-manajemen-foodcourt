<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Stan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StanController extends Controller
{
    public function index(Request $request)
    {
        $stans = Stan::with('user')
            ->when($request->kategori, fn($q, $kategori) => $q->where('kategori', $kategori))
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar stan berhasil diambil.',
            'data'    => $stans,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_user'    => ['required', 'exists:users,id'],
            'nama_stan'  => ['required', 'string', 'max:255'],
            'deskripsi'  => ['nullable', 'string', 'max:255'],
            'kategori'   => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'status'     => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'logo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $validated['id_user'] = $request->user()->id;
        $validated['status'] ??= 'nonaktif';

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        }

        $stan = Stan::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil ditambahkan.',
            'data'    => $stan->load('user'),
        ], 201);
    }

    public function show(Stan $stan)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail stan berhasil diambil.',
            'data'    => $stan->load(['user', 'menus']),
        ]);
    }

    public function update(Request $request, Stan $stan)
    {
        $validated = $request->validate([
            'id_user'    => ['sometimes', 'required', 'exists:users,id'],
            'nama_stan'  => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi'  => ['nullable', 'string', 'max:255'],
            'kategori'   => ['sometimes', 'required', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'status'     => ['sometimes', 'required', Rule::in(['aktif', 'nonaktif'])],
            'logo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($stan->logo) {
                Storage::disk('public')->delete($stan->logo);
            }
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        } else {
            unset($validated['logo']);
        }

        $stan->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data stan berhasil diperbarui.',
            'data'    => $stan->load('user'),
        ]);
    }

    public function destroy(Stan $stan)
    {
        if ($stan->logo) {
            Storage::disk('public')->delete($stan->logo);
        }

        $stan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil dihapus.',
        ]);
    }
}
