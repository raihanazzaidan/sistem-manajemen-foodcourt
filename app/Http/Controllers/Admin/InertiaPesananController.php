<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Inertia\Inertia;
use Inertia\Response;

class InertiaPesananController extends Controller
{
    public function __invoke(): Response
    {
        $transactions = Transaksi::query()
            ->with([
                'pembeli:id,name,email',
                'pembeli.mahasiswa:id,id_user,nim',
                'pesanans' => fn ($query) => $query->with([
                    'stan:id,nama_stan',
                    'meja:id,nomor',
                    'menuPesanans',
                ]),
            ])
            ->latest()
            ->take(200)
            ->get()
            ->map(fn (Transaksi $transaksi): array => [
                'id' => $transaksi->id,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'pembeli' => [
                    'name' => $transaksi->pembeli?->name ?? '-',
                    'email' => $transaksi->pembeli?->email ?? '-',
                    'nim' => $transaksi->pembeli?->mahasiswa?->nim ?? '-',
                ],
                'total_bayar' => (int) $transaksi->total_bayar,
                'status_pembayaran' => $transaksi->status_pembayaran,
                'payment_gateway' => $transaksi->payment_gateway ?? 'midtrans',
                'payment_reference' => $transaksi->payment_reference,
                'midtrans_transaction_id' => $transaksi->midtrans_transaction_id,
                'expires_at' => $transaksi->expires_at?->toIso8601String(),
                'paid_at' => $transaksi->paid_at?->toIso8601String(),
                'created_at' => $transaksi->created_at?->toIso8601String(),
                'pesanans' => $transaksi->pesanans->map(fn (Pesanan $pesanan): array => [
                    'id' => $pesanan->id,
                    'nomor_antrean' => $pesanan->nomor_antrean,
                    'tipe_order' => $pesanan->tipe_order,
                    'lokasi_pengantaran' => $pesanan->lokasi_pengantaran,
                    'status' => $pesanan->status,
                    'total_harga' => (int) round((float) $pesanan->total_harga),
                    'stan' => [
                        'nama_stan' => $pesanan->stan?->nama_stan ?? '-',
                    ],
                    'menu_pesanans' => $pesanan->menuPesanans->map(fn ($item): array => [
                        'nama_menu' => $item->nama_menu,
                        'jumlah' => (int) $item->jumlah,
                        'harga' => (int) round((float) $item->harga),
                        'catatan' => $item->catatan ?? '-',
                    ])->values()->all(),
                ])->values()->all(),
            ])
            ->values();

        return Inertia::render('Admin/Pesanan', [
            'transactions' => $transactions,
        ]);
    }
}
