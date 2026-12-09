<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Stan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InertiaTenantController extends Controller
{
    public function index(): Response
    {
        $tenants = Stan::query()
            ->with('user:id,name,email')
            ->latest()
            ->get()
            ->map(fn (Stan $stan): array => [
                'id' => $stan->id,
                'name' => $stan->nama_stan,
                'owner' => $stan->user?->name ?? '-',
                'email' => $stan->user?->email ?? '-',
                'phone' => '-',
                'stall' => 'Stan #'.$stan->id,
                'category' => ucfirst((string) ($stan->kategori ?? 'makanan berat')),
                'status' => $stan->status === 'aktif' ? 'Aktif' : 'Nonaktif',
                'createdAt' => $stan->created_at?->translatedFormat('d F Y') ?? '-',
                'activities' => [
                    'Terdaftar pada sistem',
                    $stan->status === 'aktif' ? 'Status stan aktif' : 'Status stan nonaktif',
                ],
            ])
            ->values();

        return Inertia::render('Admin/Tenant', [
            'tenants' => $tenants,
            'applications' => [],
        ]);
    }

    public function update(Request $request, Stan $stan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman', 'Makanan', 'Minuman'])],
        ]);

        $categoryMap = [
            'Makanan' => 'makanan berat',
            'Minuman' => 'minuman',
        ];

        $kategori = $validated['category'] ?? $stan->kategori;
        $kategori = $categoryMap[$kategori] ?? strtolower((string) $kategori);

        $stan->update([
            'nama_stan' => $validated['name'],
            'kategori' => $kategori,
        ]);

        return back()->with('success', "Data tenant {$stan->nama_stan} berhasil diperbarui.");
    }

    public function toggleStatus(Stan $stan): RedirectResponse
    {
        $newStatus = $stan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $stan->update(['status' => $newStatus]);

        return back()->with('success', "Status {$stan->nama_stan} diubah menjadi {$newStatus}.");
    }
}
