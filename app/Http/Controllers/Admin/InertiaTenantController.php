<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PengajuanTenant;
use App\Models\Stan;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InertiaTenantController extends Controller
{
    public function index(): Response
    {
        $stans = Stan::query()
            ->with('user:id,name,email')
            ->latest()
            ->get();

        $tenantLogs = ActivityLog::query()
            ->where('objek', 'Tenant')
            ->latest()
            ->take(200)
            ->get();

        $tenants = $stans
            ->map(function (Stan $stan) use ($tenantLogs): array {
                $matchedLogs = $tenantLogs
                    ->filter(fn (ActivityLog $log): bool => (int) ($log->metadata['stan_id'] ?? 0) === (int) $stan->id)
                    ->take(5)
                    ->map(fn (ActivityLog $log): string => $log->aktivitas.' · '.($log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') ?? '-').' WIB')
                    ->values()
                    ->all();

                if ($matchedLogs === []) {
                    $matchedLogs = [
                        'Terdaftar pada sistem',
                        $stan->status === 'aktif' ? 'Status stan aktif' : 'Status stan nonaktif',
                    ];
                }

                return [
                    'id' => $stan->id,
                    'name' => $stan->nama_stan,
                    'owner' => $stan->user?->name ?? '-',
                    'email' => $stan->user?->email ?? '-',
                    'phone' => $stan->phone ?? '',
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
                    'activities' => $matchedLogs,
                ];
            })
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
                'submittedAt' => $application->created_at?->translatedFormat('d F Y') ?? '-',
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
        $ownerUser = $stan->user;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($ownerUser?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman', 'Makanan', 'Minuman', 'Makanan berat', 'Makanan ringan', 'Camilan & Snack', 'Makanan&Minuman'])],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        $categoryMap = [
            'Makanan' => 'makanan berat',
            'Makanan berat' => 'makanan berat',
            'Makanan&Minuman' => 'makanan berat',
            'Makanan ringan' => 'makanan ringan',
            'Camilan & Snack' => 'makanan ringan',
            'Minuman' => 'minuman',
        ];

        $kategori = $validated['category'] ?? $stan->kategori;
        $kategori = $categoryMap[$kategori] ?? strtolower((string) $kategori);

        $updatePayload = [
            'nama_stan' => $validated['name'],
            'kategori' => $kategori,
        ];

        if (array_key_exists('phone', $validated)) {
            $phone = trim((string) ($validated['phone'] ?? ''));
            $updatePayload['phone'] = $phone !== '' && $phone !== '-' ? $phone : null;
        }

        $bankFields = ['bank_name', 'bank_account_name', 'bank_account_number'];
        $hasBankInput = collect($bankFields)->contains(fn (string $field): bool => array_key_exists($field, $validated));

        if ($hasBankInput) {
            $bankName = trim((string) (array_key_exists('bank_name', $validated) ? ($validated['bank_name'] ?? '') : ($stan->bank_name ?? '')));
            $bankAccountName = trim((string) (array_key_exists('bank_account_name', $validated) ? ($validated['bank_account_name'] ?? '') : ($stan->bank_account_name ?? '')));
            $bankAccountNumber = trim((string) (array_key_exists('bank_account_number', $validated) ? ($validated['bank_account_number'] ?? '') : ($stan->bank_account_number ?? '')));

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
        }

        DB::transaction(function () use ($stan, $ownerUser, $validated, $updatePayload): void {
            $stan->update($updatePayload);

            if ($ownerUser !== null) {
                $userUpdates = [];
                if (array_key_exists('owner', $validated)) {
                    $userUpdates['name'] = trim((string) $validated['owner']);
                }
                if (array_key_exists('email', $validated)) {
                    $userUpdates['email'] = strtolower(trim((string) $validated['email']));
                }
                if ($userUpdates !== []) {
                    $ownerUser->update($userUpdates);
                }
            }
        });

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
        DB::transaction(function () use ($application): void {
            /** @var PengajuanTenant $lockedApplication */
            $lockedApplication = PengajuanTenant::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedApplication->status, ['disetujui', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'pengajuan' => ['Status pengajuan sudah final dan tidak dapat diubah lagi.'],
                ]);
            }

            if (blank($lockedApplication->bank_name) || blank($lockedApplication->bank_account_name) || blank($lockedApplication->bank_account_number)) {
                throw ValidationException::withMessages([
                    'rekening' => ['Data rekening pengajuan belum lengkap dan belum dapat diverifikasi.'],
                ]);
            }

            $lockedApplication->update([
                'bank_account_status' => 'terverifikasi',
                'bank_account_note' => null,
                'bank_account_verified_at' => now(),
            ]);
        });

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

        DB::transaction(function () use ($application, $validated): void {
            /** @var PengajuanTenant $lockedApplication */
            $lockedApplication = PengajuanTenant::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedApplication->status, ['disetujui', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'pengajuan' => ['Status pengajuan sudah final dan tidak dapat diubah lagi.'],
                ]);
            }

            $lockedApplication->update([
                'bank_account_status' => 'revisi',
                'bank_account_note' => $validated['catatan'],
                'bank_account_verified_at' => null,
            ]);
        });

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
        $categoryMap = [
            'Makanan' => 'makanan berat',
            'Minuman' => 'minuman',
        ];

        $stanId = DB::transaction(function () use ($application, $categoryMap): int {
            /** @var PengajuanTenant $lockedApplication */
            $lockedApplication = PengajuanTenant::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedApplication->status, ['disetujui', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'pengajuan' => ['Pengajuan tenant ini sudah berstatus final dan tidak dapat diproses ulang.'],
                ]);
            }

            if (blank($lockedApplication->bank_name) || blank($lockedApplication->bank_account_name) || blank($lockedApplication->bank_account_number)) {
                throw ValidationException::withMessages([
                    'rekening' => ['Lengkapi rekening pencairan sebelum pengajuan disetujui.'],
                ]);
            }

            $email = strtolower(trim($lockedApplication->email));

            $user = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($user !== null) {
                if ($user->role !== 'penjual') {
                    throw ValidationException::withMessages([
                        'pengajuan' => ["Email {$email} sudah terdaftar sebagai {$user->role} dan tidak dapat dijadikan akun tenant."],
                    ]);
                }

                if ($user->stan()->exists()) {
                    throw ValidationException::withMessages([
                        'pengajuan' => ['Pengguna dengan email ini sudah memiliki stan terdaftar.'],
                    ]);
                }

                if ($user->email_verified_at === null) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            } else {
                $user = User::query()->create([
                    'email' => $email,
                    'name' => $lockedApplication->owner_name,
                    'password' => $lockedApplication->password ?: Str::random(16),
                    'role' => 'penjual',
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $kategori = $categoryMap[$lockedApplication->category] ?? strtolower($lockedApplication->category);

            $stan = Stan::query()->create([
                'id_user' => $user->id,
                'nama_stan' => $lockedApplication->business_name,
                'deskripsi' => $lockedApplication->description,
                'kategori' => $kategori,
                'phone' => $lockedApplication->phone,
                'logo' => $lockedApplication->logo_path,
                'status' => 'aktif',
                'bank_name' => $lockedApplication->bank_name,
                'bank_account_name' => $lockedApplication->bank_account_name,
                'bank_account_number' => $lockedApplication->bank_account_number,
                'bank_account_status' => $lockedApplication->bank_account_status ?: 'menunggu',
                'bank_account_note' => $lockedApplication->bank_account_note,
                'bank_account_verified_at' => $lockedApplication->bank_account_verified_at,
            ]);

            $lockedApplication->update([
                'status' => 'disetujui',
                'note' => null,
                'id_user' => $user->id,
                'id_stan' => $stan->id,
            ]);

            return (int) $stan->id;
        });

        ActivityLogger::log(
            'Tambah',
            'Tenant',
            "Menyetujui pengajuan tenant {$application->business_name}",
            $request->user(),
            ['pengajuan_id' => $application->id, 'stan_id' => $stanId]
        );

        return back()->with('success', "Pengajuan {$application->business_name} disetujui dan profil tenant telah dibuat.");
    }

    public function decideApplication(Request $request, PengajuanTenant $application): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['ditolak', 'revisi'])],
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($application, $validated): void {
            /** @var PengajuanTenant $lockedApplication */
            $lockedApplication = PengajuanTenant::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedApplication->status, ['disetujui', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'pengajuan' => ['Status pengajuan sudah final dan tidak dapat diubah lagi.'],
                ]);
            }

            $lockedApplication->update([
                'status' => $validated['status'],
                'note' => $validated['catatan'],
            ]);
        });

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

        return back()->with('success', "Password akun tenant {$stan->nama_stan} berhasil direset. Password sementara: {$temporaryPassword}");
    }

    public function destroy(Request $request, Stan $stan): RedirectResponse
    {
        $namaStan = $stan->nama_stan;

        $stan->update(['deleted_by' => $request->user()?->id]);
        $stan->delete();

        ActivityLogger::log('Hapus', 'Tenant', "Menghapus tenant {$namaStan}", $request->user(), ['stan_id' => $stan->id]);

        return back()->with('success', "Tenant {$namaStan} berhasil dihapus dan dipindahkan ke Pemulihan.");
    }
}
