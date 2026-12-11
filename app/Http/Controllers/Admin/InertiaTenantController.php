<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanTenant;
use App\Models\Stan;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
                'phone' => $stan->phone ?? '-',
                'stall' => 'Stan #'.$stan->id,
                'category' => ucfirst((string) ($stan->kategori ?? 'makanan berat')),
                'status' => $stan->status === 'aktif' ? 'Aktif' : 'Nonaktif',
                'bankName' => $stan->bank_name ?? '',
                'bankAccountName' => $stan->bank_account_name ?? '',
                'bankAccountNumber' => $stan->bank_account_number ?? '',
                'bankStatus' => $stan->bank_account_status ?? 'belum_diisi',
                'bankNote' => $stan->bank_account_note ?? '',
                'bankVerifiedAt' => $stan->bank_account_verified_at?->toIso8601String(),
                'createdAt' => $stan->created_at?->translatedFormat('d F Y') ?? '-',
                'activities' => [
                    'Terdaftar pada sistem',
                    $stan->status === 'aktif' ? 'Status stan aktif' : 'Status stan nonaktif',
                ],
            ])
            ->values();

        $applications = PengajuanTenant::query()
            ->latest()
            ->get()
            ->map(fn (PengajuanTenant $application): array => [
                'id' => $application->id,
                'businessName' => $application->business_name,
                'owner' => $application->owner_name,
                'email' => $application->email,
                'phone' => $application->phone ?? '-',
                'category' => $application->category,
                'status' => $application->status,
                'note' => $application->note ?? '',
                'bankName' => $application->bank_name ?? '',
                'bankAccountName' => $application->bank_account_name ?? '',
                'bankAccountNumber' => $application->bank_account_number ?? '',
                'bankStatus' => $application->bank_account_status ?? 'belum_diisi',
                'bankNote' => $application->bank_account_note ?? '',
                'bankVerifiedAt' => $application->bank_account_verified_at?->toIso8601String(),
                'documents' => $application->documents ?? [],
                'createdAt' => $application->created_at?->translatedFormat('d F Y') ?? '-',
            ])
            ->values();

        return Inertia::render('Admin/Tenant', [
            'tenants' => $tenants,
            'applications' => $applications,
        ]);
    }

    public function update(Request $request, Stan $stan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman', 'Makanan', 'Minuman'])],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        $categoryMap = [
            'Makanan' => 'makanan berat',
            'Minuman' => 'minuman',
        ];

        $kategori = $validated['category'] ?? $stan->kategori;
        $kategori = $categoryMap[$kategori] ?? strtolower((string) $kategori);

        $bankName = trim((string) ($validated['bank_name'] ?? ''));
        $bankAccountName = trim((string) ($validated['bank_account_name'] ?? ''));
        $bankAccountNumber = trim((string) ($validated['bank_account_number'] ?? ''));

        $hasAnyBankField = $bankName !== '' || $bankAccountName !== '' || $bankAccountNumber !== '';
        $hasCompleteBank = $bankName !== '' && $bankAccountName !== '' && $bankAccountNumber !== '';

        if ($hasAnyBankField && ! $hasCompleteBank) {
            return back()->withErrors([
                'bank_name' => 'Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.',
            ]);
        }

        $bankChanged = $bankName !== (string) ($stan->bank_name ?? '')
            || $bankAccountName !== (string) ($stan->bank_account_name ?? '')
            || $bankAccountNumber !== (string) ($stan->bank_account_number ?? '');

        $updatePayload = [
            'nama_stan' => $validated['name'],
            'kategori' => $kategori,
        ];

        if ($hasCompleteBank && $bankChanged) {
            $updatePayload['bank_name'] = $bankName;
            $updatePayload['bank_account_name'] = $bankAccountName;
            $updatePayload['bank_account_number'] = $bankAccountNumber;
            $updatePayload['bank_account_status'] = 'menunggu';
            $updatePayload['bank_account_note'] = null;
            $updatePayload['bank_account_verified_at'] = null;
        } elseif (! $hasAnyBankField && $bankChanged) {
            $updatePayload['bank_name'] = null;
            $updatePayload['bank_account_name'] = null;
            $updatePayload['bank_account_number'] = null;
            $updatePayload['bank_account_status'] = 'belum_diisi';
            $updatePayload['bank_account_note'] = null;
            $updatePayload['bank_account_verified_at'] = null;
        }

        $stan->update($updatePayload);

        ActivityLogger::log('Ubah', 'Tenant', "Memperbarui data tenant {$stan->nama_stan}", $request->user(), ['stan_id' => $stan->id]);

        return back()->with('success', "Data tenant {$stan->nama_stan} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Stan $stan): RedirectResponse
    {
        $newStatus = $stan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $stan->update(['status' => $newStatus]);

        ActivityLogger::log('Ubah', 'Tenant', "Mengubah status tenant {$stan->nama_stan} menjadi {$newStatus}", $request->user(), ['stan_id' => $stan->id]);

        return back()->with('success', "Status {$stan->nama_stan} diubah menjadi {$newStatus}.");
    }

    public function verifyBankAccount(Request $request, Stan $stan): RedirectResponse
    {
        if (blank($stan->bank_name) || blank($stan->bank_account_name) || blank($stan->bank_account_number)) {
            return back()->withErrors([
                'rekening' => 'Data rekening tenant belum lengkap dan belum dapat diverifikasi.',
            ]);
        }

        $stan->update([
            'bank_account_status' => 'terverifikasi',
            'bank_account_note' => null,
            'bank_account_verified_at' => now(),
        ]);

        ActivityLogger::log(
            'Ubah',
            'Tenant',
            "Memverifikasi rekening tenant {$stan->nama_stan}",
            $request->user(),
            ['stan_id' => $stan->id]
        );

        return back()->with('success', "Rekening tenant {$stan->nama_stan} berhasil diverifikasi.");
    }

    public function verifyApplicationBankAccount(Request $request, PengajuanTenant $application): RedirectResponse
    {
        if (blank($application->bank_name) || blank($application->bank_account_name) || blank($application->bank_account_number)) {
            return back()->withErrors([
                'rekening' => 'Data rekening pengajuan belum lengkap dan belum dapat diverifikasi.',
            ]);
        }

        $application->update([
            'bank_account_status' => 'terverifikasi',
            'bank_account_note' => null,
            'bank_account_verified_at' => now(),
        ]);

        ActivityLogger::log(
            'Ubah',
            'Pengajuan Tenant',
            "Memverifikasi rekening pengajuan {$application->business_name}",
            $request->user(),
            ['pengajuan_id' => $application->id]
        );

        return back()->with('success', "Rekening pengajuan {$application->business_name} berhasil diverifikasi.");
    }

    public function requestApplicationBankRevision(Request $request, PengajuanTenant $application): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $application->update([
            'bank_account_status' => 'revisi',
            'bank_account_note' => $validated['catatan'],
            'bank_account_verified_at' => null,
        ]);

        ActivityLogger::log(
            'Ubah',
            'Pengajuan Tenant',
            "Meminta revisi rekening pengajuan {$application->business_name}",
            $request->user(),
            ['pengajuan_id' => $application->id, 'catatan' => $validated['catatan']]
        );

        return back()->with('success', "Permintaan revisi rekening untuk {$application->business_name} telah dikirim.");
    }

    public function approveApplication(Request $request, PengajuanTenant $application): RedirectResponse
    {
        if ($application->status === 'disetujui') {
            return back()->withErrors([
                'pengajuan' => 'Pengajuan tenant ini sudah disetujui sebelumnya.',
            ]);
        }

        if (blank($application->bank_name) || blank($application->bank_account_name) || blank($application->bank_account_number)) {
            return back()->withErrors([
                'rekening' => 'Lengkapi rekening pencairan sebelum pengajuan disetujui.',
            ]);
        }

        $categoryMap = [
            'Makanan' => 'makanan berat',
            'Minuman' => 'minuman',
        ];
        $kategori = $categoryMap[$application->category] ?? strtolower($application->category);

        DB::transaction(function () use ($application, $kategori): void {
            $user = User::query()->firstOrCreate(
                ['email' => strtolower(trim($application->email))],
                [
                    'name' => $application->owner_name,
                    'password' => $application->password ?: Str::random(16),
                    'role' => 'penjual',
                    'email_verified_at' => now(),
                ]
            );

            if ($user->role !== 'penjual') {
                $user->update(['role' => 'penjual']);
            }

            $stan = Stan::query()->create([
                'id_user' => $user->id,
                'nama_stan' => $application->business_name,
                'deskripsi' => $application->description,
                'kategori' => $kategori,
                'phone' => $application->phone,
                'logo' => $application->logo_path,
                'status' => 'aktif',
                'bank_name' => $application->bank_name,
                'bank_account_name' => $application->bank_account_name,
                'bank_account_number' => $application->bank_account_number,
                'bank_account_status' => $application->bank_account_status ?: 'menunggu',
                'bank_account_note' => $application->bank_account_note,
                'bank_account_verified_at' => $application->bank_account_verified_at,
            ]);

            $application->update([
                'status' => 'disetujui',
                'note' => null,
                'id_user' => $user->id,
                'id_stan' => $stan->id,
            ]);
        });

        ActivityLogger::log(
            'Tambah',
            'Tenant',
            "Menyetujui pengajuan tenant {$application->business_name}",
            $request->user(),
            ['pengajuan_id' => $application->id]
        );

        return back()->with('success', "Pengajuan {$application->business_name} disetujui dan profil tenant telah dibuat.");
    }

    public function decideApplication(Request $request, PengajuanTenant $application): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['ditolak', 'revisi'])],
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $application->update([
            'status' => $validated['status'],
            'note' => $validated['catatan'],
        ]);

        $aksi = $validated['status'] === 'ditolak' ? 'Menolak' : 'Meminta revisi';

        ActivityLogger::log(
            'Ubah',
            'Pengajuan Tenant',
            "{$aksi} pengajuan tenant {$application->business_name}",
            $request->user(),
            ['pengajuan_id' => $application->id, 'status' => $validated['status']]
        );

        return back()->with('success', "Status pengajuan {$application->business_name} diperbarui menjadi {$validated['status']}.");
    }

    public function resetPassword(Request $request, Stan $stan): RedirectResponse
    {
        $user = $stan->user;

        if ($user === null) {
            return back()->withErrors([
                'tenant' => 'Akun pemilik tenant tidak ditemukan.',
            ]);
        }

        $temporaryPassword = Str::random(12);
        $user->update(['password' => $temporaryPassword]);

        ActivityLogger::log(
            'Ubah',
            'Tenant',
            "Mereset password akun tenant {$stan->nama_stan}",
            $request->user(),
            ['stan_id' => $stan->id, 'user_id' => $user->id]
        );

        return back()->with('success', "Password akun tenant {$stan->nama_stan} berhasil direset.");
    }
}
