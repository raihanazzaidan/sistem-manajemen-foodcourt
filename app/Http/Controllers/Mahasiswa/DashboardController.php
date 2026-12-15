<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Services\StanAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StanAvailabilityService $availabilityService): Response
    {
        $user = $request->user();
        $user->loadMissing('mahasiswa');

        $keranjang = Keranjang::query()
            ->withSum('items as total_items', 'jumlah')
            ->where('id_pembeli', $user->id)
            ->first();

        $activeOrdersCount = Pesanan::query()
            ->where('id_pembeli', $user->id)
            ->whereIn('status', ['menunggu pembayaran', 'sedang diproses', 'siap diambil'])
            ->count();

        $completedOrdersCount = Pesanan::query()
            ->where('id_pembeli', $user->id)
            ->where('status', 'selesai')
            ->count();

        $totalSpent = (int) Transaksi::query()
            ->where('id_pembeli', $user->id)
            ->where('status_pembayaran', 'paid')
            ->sum('total_bayar');

        $recentOrders = Pesanan::query()
            ->with([
                'stan:id,nama_stan',
                'meja:id,nomor',
                'transaksi:id,kode_transaksi,status_pembayaran',
                'ulasan:id,id_pesanan,rating,komentar',
            ])
            ->where('id_pembeli', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Pesanan $pesanan): array => [
                'id' => $pesanan->id,
                'nomor_antrean' => $pesanan->nomor_antrean,
                'kode_transaksi' => $pesanan->transaksi?->kode_transaksi ?? '-',
                'nama_stan' => $pesanan->stan?->nama_stan ?? '-',
                'tipe_order' => $pesanan->tipe_order,
                'lokasi' => $pesanan->lokasi_pengantaran,
                'status' => $pesanan->status,
                'total_harga' => (int) round((float) $pesanan->total_harga),
                'created_at' => $pesanan->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') ?? '-',
                'ulasan' => $pesanan->ulasan ? [
                    'rating' => (int) $pesanan->ulasan->rating,
                    'komentar' => $pesanan->ulasan->komentar,
                ] : null,
            ])
            ->values();

        $hasPengaturanStan = Schema::hasTable('pengaturan_stans');

        $stansCollection = Stan::query()
            ->when($hasPengaturanStan, fn ($query) => $query->with('pengaturanOperasional'))
            ->with([
                'menus' => fn ($query) => $query->where('kategori', '!=', 'add on')->with('addonGroups.options')->orderBy('nama_menu'),
            ])
            ->withAvg('ulasans', 'rating')
            ->withCount('ulasans')
            ->where('status', 'aktif')
            ->orderBy('nama_stan')
            ->get();

        $mapMenu = static fn ($menu): array => [
            'id' => $menu->id,
            'id_stan' => $menu->id_stan,
            'nama_menu' => $menu->nama_menu,
            'deskripsi' => $menu->deskripsi ?? 'Menu pilihan dari stan.',
            'kategori' => $menu->kategori,
            'foto' => $menu->foto,
            'harga' => (int) $menu->harga,
            'stok' => (int) $menu->stok,
            'addon_groups' => $menu->addonGroups->map(static fn ($group): array => [
                'id' => $group->id,
                'nama_grup' => $group->nama_grup,
                'is_required' => (bool) $group->is_required,
                'min_pilih' => (int) $group->min_pilih,
                'max_pilih' => (int) $group->max_pilih,
                'options' => $group->options->map(static fn ($option): array => [
                    'id' => $option->id,
                    'nama_opsi' => $option->nama_opsi,
                    'harga_tambahan' => (int) $option->harga_tambahan,
                    'is_available' => (bool) $option->is_available,
                ])->values()->all(),
            ])->values()->all(),
        ];

        $stans = $stansCollection
            ->map(fn (Stan $stan): array => [
                'id' => $stan->id,
                'nama_stan' => $stan->nama_stan,
                'deskripsi' => $stan->deskripsi ?? 'Tersedia berbagai pilihan menu foodcourt.',
                'kategori' => ucfirst((string) ($stan->kategori ?? 'Makanan')),
                'logo' => $stan->logo,
                'alamat' => $stan->alamat,
                'is_open' => $hasPengaturanStan
                    ? $availabilityService->isCurrentlyOpen($stan)
                    : ($stan->status === 'aktif'),
                'estimasi_siap' => $hasPengaturanStan
                    ? ($stan->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt')
                    : '10-15 mnt',
                'rating_avg' => $stan->ulasans_avg_rating !== null ? round((float) $stan->ulasans_avg_rating, 1) : 0,
                'rating_count' => (int) ($stan->ulasans_count ?? 0),
                'menus' => $stan->menus
                    ->where('stok', '>', 0)
                    ->take(4)
                    ->map($mapMenu)
                    ->values()
                    ->all(),
            ])
            ->values();

        $allMenus = $stansCollection
            ->flatMap(fn (Stan $stan) => $stan->menus->map($mapMenu))
            ->values();

        $announcements = Pengumuman::query()
            ->aktif()
            ->latest()
            ->take(3)
            ->get(['id', 'judul', 'isi', 'mulai', 'selesai'])
            ->map(fn (Pengumuman $item): array => [
                'id' => $item->id,
                'judul' => $item->judul,
                'isi' => $item->isi,
                'periode' => $item->selesai
                    ? 'Berlaku s/d '.$item->selesai->translatedFormat('d M Y')
                    : 'Informasi Foodcourt',
            ])
            ->values();

        return Inertia::render('Mahasiswa/Home', [
            'stats' => [
                'cartCount' => (int) ($keranjang?->total_items ?? 0),
                'activeOrders' => $activeOrdersCount,
                'completedOrders' => $completedOrdersCount,
                'totalSpent' => $totalSpent,
            ],
            'recentOrders' => $recentOrders,
            'stans' => $stans,
            'allMenus' => $allMenus,
            'announcements' => $announcements,
        ]);
    }
}
