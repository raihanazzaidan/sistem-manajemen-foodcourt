<?php

namespace App\Http\Controllers\Stan;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\ActivityLogger;
use App\Services\WebpImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function __construct(
        protected WebpImageService $webpImageService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $isOwnerQuery = $user !== null
            && $user->role === 'penjual'
            && $request->filled('id_stan')
            && $user->stan !== null
            && $request->integer('id_stan') === (int) $user->stan->id;
        $isAdmin = $user !== null && $user->role === 'admin';

        $menus = Menu::with(['stan', 'addonGroups.options'])
            ->when(
                ! $isAdmin && ! $isOwnerQuery,
                fn ($q) => $q->whereHas('stan', fn ($stanQuery) => $stanQuery->where('status', 'aktif'))
            )
            ->when($request->id_stan, fn ($q, $idStan) => $q->where('id_stan', $idStan))
            ->when($request->kategori, fn ($q, $kategori) => $q->where('kategori', strtolower((string) $kategori)))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar menu berhasil diambil.',
            'data' => $menus,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $ownedStan = $user->stan;

        if ($user->role !== 'admin') {
            if ($ownedStan === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum memiliki stan terdaftar.',
                ], 403);
            }

            if ($request->filled('id_stan') && $request->integer('id_stan') !== (int) $ownedStan->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menambah menu di stan ini.',
                ], 403);
            }

            $request->merge(['id_stan' => $ownedStan->id]);
        }

        if ($request->has('kategori') && is_string($request->input('kategori'))) {
            $request->merge(['kategori' => strtolower($request->input('kategori'))]);
        }

        $validated = $request->validate([
            'id_stan' => ['required', 'exists:stans,id'],
            'nama_menu' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'integer', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'kategori' => ['required', Rule::in(['makanan', 'minuman', 'add on'])],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->webpImageService->storeAsWebp(
                file: $request->file('foto'),
                directory: 'menus',
                quality: 82,
                maxDimension: 1400,
                fieldName: 'foto'
            );
        }

        $menu = Menu::create($validated);
        $menu->load('stan');

        ActivityLogger::log('Tambah', 'Menu', "Menambahkan menu {$menu->nama_menu}", $user, ['menu_id' => $menu->id]);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan.',
            'data' => $menu,
        ], 201);
    }

    public function show(Request $request, Menu $menu): JsonResponse
    {
        $menu->load('stan');

        $user = $request->user('sanctum') ?? $request->user();
        $isAdmin = $user !== null && $user->role === 'admin';
        $isOwner = $user !== null && $menu->stan !== null && (int) $menu->stan->id_user === (int) $user->id;

        if ($menu->stan === null || ($menu->stan->status !== 'aktif' && ! $isAdmin && ! $isOwner)) {
            return response()->json([
                'success' => false,
                'message' => 'Menu tidak ditemukan atau stan sedang tidak aktif.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail menu berhasil diambil.',
            'data' => $menu,
        ]);
    }

    public function update(Request $request, Menu $menu): JsonResponse
    {
        $user = $request->user();
        $menu->loadMissing('stan');

        if ($user->role !== 'admin') {
            if ($menu->stan === null || (int) $menu->stan->id_user !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah menu ini.',
                ], 403);
            }

            if ($request->filled('id_stan') && $request->integer('id_stan') !== (int) $menu->id_stan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat memindahkan menu ke stan lain.',
                ], 403);
            }
        }

        if ($request->has('kategori') && is_string($request->input('kategori'))) {
            $request->merge(['kategori' => strtolower($request->input('kategori'))]);
        }

        $validated = $request->validate([
            'id_stan' => ['sometimes', 'required', 'exists:stans,id'],
            'nama_menu' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'harga' => ['sometimes', 'required', 'integer', 'min:0'],
            'stok' => ['sometimes', 'required', 'integer', 'min:0'],
            'kategori' => ['sometimes', 'required', Rule::in(['makanan', 'minuman', 'add on'])],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($user->role !== 'admin') {
            unset($validated['id_stan']);
        }

        $oldFoto = $menu->foto;
        $newFoto = null;

        if ($request->hasFile('foto')) {
            $newFoto = $this->webpImageService->storeAsWebp(
                file: $request->file('foto'),
                directory: 'menus',
                quality: 82,
                maxDimension: 1400,
                fieldName: 'foto'
            );
            $validated['foto'] = $newFoto;
        } else {
            unset($validated['foto']);
        }

        $menu->update($validated);

        if ($newFoto !== null && $oldFoto && $oldFoto !== $newFoto && Storage::disk('public')->exists($oldFoto)) {
            Storage::disk('public')->delete($oldFoto);
        }

        $menu->load('stan');

        ActivityLogger::log('Ubah', 'Menu', "Memperbarui menu {$menu->nama_menu}", $user, ['menu_id' => $menu->id]);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil diperbarui.',
            'data' => $menu,
        ]);
    }

    public function destroy(Request $request, Menu $menu): JsonResponse
    {
        $user = $request->user();
        $menu->loadMissing('stan');

        if ($user->role !== 'admin') {
            if ($menu->stan === null || (int) $menu->stan->id_user !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus menu ini.',
                ], 403);
            }
        }

        $menu->update(['deleted_by' => $user->id]);
        $menu->delete();

        ActivityLogger::log('Hapus', 'Menu', "Menghapus menu {$menu->nama_menu}", $user, ['menu_id' => $menu->id]);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil dihapus.',
        ]);
    }
}
