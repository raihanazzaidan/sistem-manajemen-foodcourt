<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $menus = Menu::with('stan')
            ->when($request->id_stan, fn($q, $idStan) => $q->where('id_stan', $idStan))
            ->when($request->kategori, fn($q, $kategori) => $q->where('kategori', $kategori))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar menu berhasil diambil.',
            'data'    => $menus,
        ]);
    }

    public function store(Request $request) #calvin/////////////////////
    {
        $validated = $request->validate([
            'id_stan'   => ['required', 'exists:stans,id'],
            'nama_menu' => ['required', 'string', 'max:255'],
            'harga'     => ['required', 'integer', 'min:0'],
            'stok'      => ['required', 'integer', 'min:0'],
            'kategori'  => ['required', 'enum:makanan,minuman,add on'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('menus', 'public');
        }

        $menu = Menu::create($validated);
        $menu->load('stan');

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan.',
            'data'    => $menu,
        ], 201);
    }

    public function show(Menu $menu) # calvin/////////////////////
    {
        $menu->load('stan');

        return response()->json([
            'success' => true,
            'message' => 'Detail menu berhasil diambil.',
            'data'    => $menu,
        ]);
    }

    public function update(Request $request, Menu $menu) #calvin/////////////////////
    {
        $validated = $request->validate([
            'id_stan'   => ['sometimes', 'required', 'exists:stans,id'],
            'nama_menu' => ['sometimes', 'required', 'string', 'max:255'],
            'harga'     => ['sometimes', 'required', 'integer', 'min:0'],
            'stok'      => ['sometimes', 'required', 'integer', 'min:0'],
            'kategori'  => ['sometimes', 'required', 'string', 'max:100'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            if ($menu->foto && Storage::disk('public')->exists($menu->foto)) {
                Storage::disk('public')->delete($menu->foto);
            }

            $validated['foto'] = $request->file('foto')->store('menus', 'public');
        }

        $menu->update($validated);
        $menu->load('stan');

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil diperbarui.',
            'data'    => $menu,
        ]);
    }

    public function destroy(Menu $menu) # calvin/////////////////////
    {
        if ($menu->foto && Storage::disk('public')->exists($menu->foto)) {
            Storage::disk('public')->delete($menu->foto);
        }

        $menu->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil dihapus.',
        ]);
    }
}
