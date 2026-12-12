<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Stan;
use App\Services\ActivityLogger;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StanController extends Controller
{
    public function index(Request $request, StanAvailabilityService $availabilityService): JsonResponse
    {
        $stans = Stan::with(['user', 'pengaturanOperasional'])
            ->when($request->kategori, fn ($q, $kategori) => $q->where('kategori', $kategori))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->get()
            ->each(function (Stan $stan) use ($availabilityService): void {
                $stan->setAttribute('is_currently_open', $availabilityService->isCurrentlyOpen($stan));
            });

        return response()->json([
            'success' => true,
            'message' => 'Daftar stan berhasil diambil.',
            'data' => $stans,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin' && $user->stan()->exists()) {
            throw ValidationException::withMessages([
                'stan' => ['Anda sudah memiliki stan terdaftar.'],
            ]);
        }

        $validated = $request->validate([
            'id_user' => ['nullable', 'exists:users,id'],
            'nama_stan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['nullable', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        if ($user->role === 'admin') {
            $validated['id_user'] = $validated['id_user'] ?? $user->id;
            $validated['status'] ??= 'nonaktif';
        } else {
            $validated['id_user'] = $user->id;
            $validated['status'] = 'nonaktif';
        }

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        }

        $stan = Stan::create($validated);

        ActivityLogger::log('Tambah', 'Tenant', "Menambahkan stan {$stan->nama_stan}", $user, ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil ditambahkan.',
            'data' => $stan->load('user'),
        ], 201);
    }

    public function show(Stan $stan, StanAvailabilityService $availabilityService): JsonResponse
    {
        $stan->load(['user', 'menus', 'pengaturanOperasional']);
        $stan->setAttribute('is_currently_open', $availabilityService->isCurrentlyOpen($stan));

        return response()->json([
            'success' => true,
            'message' => 'Detail stan berhasil diambil.',
            'data' => $stan,
        ]);
    }

    public function update(Request $request, Stan $stan): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            if ((int) $stan->id_user !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah stan ini.',
                ], 403);
            }

            if ($request->has('id_user') && $request->integer('id_user') !== (int) $stan->id_user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah pemilik stan.',
                ], 403);
            }

            if ($request->has('status') && $request->input('status') !== $stan->status) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya admin yang dapat mengubah status aktivasi stan.',
                ], 403);
            }
        }

        $validated = $request->validate([
            'id_user' => ['sometimes', 'required', 'exists:users,id'],
            'nama_stan' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['sometimes', 'required', Rule::in(['makanan berat', 'makanan ringan', 'minuman'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(['aktif', 'nonaktif'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        if ($user->role !== 'admin') {
            unset($validated['id_user'], $validated['status']);
        }

        if ($request->has('phone')) {
            $validated['phone'] = trim((string) ($validated['phone'] ?? '')) ?: null;
        }

        if ($request->hasAny(['bank_name', 'bank_account_name', 'bank_account_number'])) {
            $bankName = trim((string) ($request->input('bank_name', $stan->bank_name) ?? ''));
            $bankAccountName = trim((string) ($request->input('bank_account_name', $stan->bank_account_name) ?? ''));
            $bankAccountNumber = trim((string) ($request->input('bank_account_number', $stan->bank_account_number) ?? ''));

            if ($request->has('bank_name') && $request->has('bank_account_name') && $request->has('bank_account_number')) {
                $bankName = trim((string) ($validated['bank_name'] ?? ''));
                $bankAccountName = trim((string) ($validated['bank_account_name'] ?? ''));
                $bankAccountNumber = trim((string) ($validated['bank_account_number'] ?? ''));
            }

            $hasAnyBankField = $bankName !== '' || $bankAccountName !== '' || $bankAccountNumber !== '';
            $hasCompleteBank = $bankName !== '' && $bankAccountName !== '' && $bankAccountNumber !== '';

            if ($hasAnyBankField && ! $hasCompleteBank) {
                throw ValidationException::withMessages([
                    'bank_name' => ['Lengkapi nama bank, nama pemilik rekening, dan nomor rekening pencairan.'],
                ]);
            }

            $bankChanged = $bankName !== (string) ($stan->bank_name ?? '')
                || $bankAccountName !== (string) ($stan->bank_account_name ?? '')
                || $bankAccountNumber !== (string) ($stan->bank_account_number ?? '');

            unset($validated['bank_name'], $validated['bank_account_name'], $validated['bank_account_number']);

            if ($hasCompleteBank && ($bankChanged || $stan->bank_account_status === 'revisi' || $stan->bank_account_status === 'belum_diisi')) {
                $validated['bank_name'] = $bankName;
                $validated['bank_account_name'] = $bankAccountName;
                $validated['bank_account_number'] = $bankAccountNumber;
                $validated['bank_account_status'] = 'menunggu';
                $validated['bank_account_note'] = null;
                $validated['bank_account_verified_at'] = null;
            } elseif (! $hasAnyBankField && $bankChanged) {
                $validated['bank_name'] = null;
                $validated['bank_account_name'] = null;
                $validated['bank_account_number'] = null;
                $validated['bank_account_status'] = 'belum_diisi';
                $validated['bank_account_note'] = null;
                $validated['bank_account_verified_at'] = null;
            }
        }

        if ($request->hasFile('logo')) {
            if ($stan->logo) {
                Storage::disk('public')->delete($stan->logo);
            }
            $validated['logo'] = $request->file('logo')->store('stans', 'public');
        } else {
            unset($validated['logo']);
        }

        $stan->update($validated);

        ActivityLogger::log('Ubah', 'Tenant', "Memperbarui data stan {$stan->nama_stan}", $user, ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Data stan berhasil diperbarui.',
            'data' => $stan->load('user'),
        ]);
    }

    public function destroy(Request $request, Stan $stan): JsonResponse
    {
        $stan->update(['deleted_by' => $request->user()?->id]);
        $stan->delete();

        ActivityLogger::log('Hapus', 'Tenant', "Menghapus stan {$stan->nama_stan}", $request->user(), ['stan_id' => $stan->id]);

        return response()->json([
            'success' => true,
            'message' => 'Stan berhasil dihapus.',
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        ActivityLogger::log(
            'Ubah',
            'Keamanan Akun',
            "Memperbarui kata sandi akun {$user->email}",
            $user,
            ['user_id' => $user->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi akun penjual berhasil diperbarui.',
        ]);
    }
}
