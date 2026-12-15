<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Mahasiswa;
use App\Models\Pesanan;
use App\Models\Transaksi;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InertiaMahasiswaController extends Controller
{
    public function index(): Response
    {
        $mahasiswas = Mahasiswa::query()
            ->with([
                'user:id,name,email,created_at',
                'user.transaksis' => fn ($query) => $query->with([
                    'pesanans.stan:id,nama_stan',
                    'pesanans.meja:id,nomor',
                    'pesanans.menuPesanans',
                ])->latest(),
            ])
            ->latest()
            ->get();

        $userIds = $mahasiswas->pluck('id_user')->filter()->unique()->values();
        $logsByUser = ActivityLog::query()
            ->whereIn('id_user', $userIds)
            ->latest()
            ->get()
            ->groupBy('id_user');

        $students = $mahasiswas->map(function (Mahasiswa $mahasiswa) use ($logsByUser): array {
            $user = $mahasiswa->user;
            $userLogs = $logsByUser->get($mahasiswa->id_user, collect())->take(15);

            $activities = $userLogs->map(fn (ActivityLog $log): array => [
                'title' => $log->aktivitas,
                'date' => $log->created_at
                    ? $log->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H.i').' WIB'
                    : '-',
            ])->values()->all();

            if ($activities === []) {
                $activities[] = [
                    'title' => 'Akun mahasiswa terdaftar pada sistem',
                    'date' => $mahasiswa->created_at
                        ? $mahasiswa->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H.i').' WIB'
                        : '-',
                ];
            }

            $transactions = ($user?->transaksis ?? collect())->map(function (Transaksi $transaksi): array {
                $firstOrder = $transaksi->pesanans->first();
                $tenantNames = $transaksi->pesanans
                    ->pluck('stan.nama_stan')
                    ->filter()
                    ->unique()
                    ->implode(', ');

                $items = $transaksi->pesanans
                    ->flatMap(fn (Pesanan $pesanan) => $pesanan->menuPesanans)
                    ->map(fn ($menuItem): array => [
                        'name' => $menuItem->nama_menu,
                        'quantity' => (int) $menuItem->jumlah,
                        'price' => (int) round((float) $menuItem->harga),
                        'addons' => collect($menuItem->addons ?? [])
                            ->map(fn (array $addon): array => [
                                'name' => trim(($addon['nama_grup'] ?? '').': '.($addon['nama_opsi'] ?? ''), ': '),
                                'price' => (int) ($addon['harga_tambahan'] ?? 0),
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all();

                $paymentStatus = match ($transaksi->status_pembayaran) {
                    'paid' => 'Lunas',
                    'refunded' => 'Direfund',
                    'expired', 'cancelled', 'failed' => 'Gagal',
                    default => 'Menunggu',
                };

                $orderStatuses = $transaksi->pesanans->pluck('status')->filter()->values();
                $derivedStatus = $transaksi->status;
                if ($orderStatuses->isNotEmpty()) {
                    if ($orderStatuses->contains('sedang diproses')) {
                        $derivedStatus = 'sedang diproses';
                    } elseif ($orderStatuses->contains('siap diambil')) {
                        $derivedStatus = 'siap diambil';
                    } elseif ($orderStatuses->contains('menunggu pembayaran')) {
                        $derivedStatus = 'menunggu pembayaran';
                    } elseif ($orderStatuses->every(fn (string $status): bool => $status === 'dibatalkan')) {
                        $derivedStatus = 'dibatalkan';
                    } elseif ($orderStatuses->contains('selesai')) {
                        $derivedStatus = 'selesai';
                    } else {
                        $derivedStatus = $firstOrder?->status ?? $transaksi->status;
                    }
                }

                $orderStatus = match ($derivedStatus) {
                    'selesai' => 'Selesai',
                    'dibayar' => 'Dibayar',
                    'sedang diproses' => 'Diproses',
                    'siap diambil' => 'Siap Diambil',
                    'dibatalkan' => 'Dibatalkan',
                    'kedaluwarsa' => 'Kedaluwarsa',
                    default => 'Menunggu Pembayaran',
                };

                $createdAt = $transaksi->created_at?->timezone('Asia/Jakarta');
                $formattedTime = $createdAt ? $createdAt->format('H.i').' WIB' : '-';

                return [
                    'id' => $transaksi->id,
                    'code' => $transaksi->kode_transaksi,
                    'date' => $createdAt?->translatedFormat('d F Y') ?? '-',
                    'dateISO' => $createdAt?->format('Y-m-d') ?? '',
                    'time' => $formattedTime,
                    'tenant' => $tenantNames !== '' ? $tenantNames : '-',
                    'type' => $firstOrder?->tipe_order === 'dine-in' ? 'Dine-in' : 'Takeaway',
                    'table' => $firstOrder?->meja?->nomor ?? '-',
                    'total' => (int) $transaksi->total_bayar,
                    'paymentMethod' => 'QRIS',
                    'paymentStatus' => $paymentStatus,
                    'paymentReference' => $transaksi->payment_reference ?? $transaksi->midtrans_transaction_id ?? '-',
                    'orderStatus' => $orderStatus,
                    'items' => $items,
                    'history' => [
                        [
                            'status' => $orderStatus,
                            'time' => $formattedTime,
                        ],
                    ],
                ];
            })->values()->all();

            return [
                'id' => $mahasiswa->id,
                'name' => $user?->name ?? '-',
                'nim' => $mahasiswa->nim,
                'email' => $user?->email ?? '-',
                'faculty' => $mahasiswa->fakultas ?? 'Belum diisi',
                'programStudy' => $mahasiswa->prodi ?? 'Belum diisi',
                'status' => $mahasiswa->status === 'suspend' ? 'Suspend' : 'Aktif',
                'registeredAt' => $mahasiswa->created_at?->translatedFormat('d F Y') ?? '-',
                'activities' => $activities,
                'transactions' => $transactions,
            ];
        })->values();

        return Inertia::render('Admin/Mahasiswa', [
            'students' => $students,
        ]);
    }

    public function toggleStatus(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $newStatus = $mahasiswa->status === 'suspend' ? 'aktif' : 'suspend';
        $mahasiswa->update(['status' => $newStatus]);

        if ($newStatus === 'suspend') {
            $mahasiswa->user?->tokens()->delete();
        }

        $nama = $mahasiswa->user?->name ?? $mahasiswa->nim;
        $label = $newStatus === 'suspend' ? 'menangguhkan' : 'mengaktifkan kembali';

        ActivityLogger::log(
            'Ubah',
            'Mahasiswa',
            "Admin {$label} akun mahasiswa {$nama}",
            $request->user(),
            ['mahasiswa_id' => $mahasiswa->id, 'status' => $newStatus]
        );

        return back()->with('success', "Status akun mahasiswa {$nama} diubah menjadi ".($newStatus === 'suspend' ? 'Suspend' : 'Aktif').'.');
    }
}
