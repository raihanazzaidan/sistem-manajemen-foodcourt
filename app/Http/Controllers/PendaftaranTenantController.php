<?php

namespace App\Http\Controllers;

use App\Models\PengajuanTenant;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PendaftaranTenantController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Pendaftaran/DaftarTenant', [
            'categories' => ['Makanan Berat', 'Makanan Ringan', 'Minuman'],
        ]);
    }

    public function store(Request $request): SymfonyResponse
    {
        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'ktp_number' => ['required', 'digits:16'],
            'stand_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in([
                'Makanan Berat',
                'Makanan Ringan',
                'Minuman',
                'makanan berat',
                'makanan ringan',
                'minuman',
                'Makanan',
            ])],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'ktp_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:2048'],
            'nib_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:2048'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'agree' => ['accepted'],
        ], [
            'ktp_number.digits' => 'Nomor KTP harus terdiri dari 16 digit angka.',
            'agree.accepted' => 'Anda harus menyetujui syarat dan tata tertib Foodcourt.',
        ]);

        $email = $validated['email'];

        $existingUser = User::query()->where('email', $email)->first();
        if ($existingUser !== null && ($existingUser->role !== 'penjual' || $existingUser->stan()->exists())) {
            throw ValidationException::withMessages([
                'email' => ['Email ini sudah terdaftar pada sistem. Gunakan email lain.'],
            ]);
        }

        $hasActiveApplication = PengajuanTenant::query()
            ->where('email', $email)
            ->whereIn('status', ['terkirim', 'menunggu', 'revisi', 'disetujui'])
            ->exists();

        if ($hasActiveApplication) {
            throw ValidationException::withMessages([
                'email' => ['Email ini sudah memiliki pengajuan pendaftaran yang aktif atau disetujui.'],
            ]);
        }

        $bankName = trim((string) ($validated['bank_name'] ?? ''));
        $bankAccountName = trim((string) ($validated['bank_account_name'] ?? ''));
        $bankAccountNumber = trim((string) ($validated['bank_account_number'] ?? ''));

        $hasAnyBank = $bankName !== '' || $bankAccountName !== '' || $bankAccountNumber !== '';
        $hasCompleteBank = $bankName !== '' && $bankAccountName !== '' && $bankAccountNumber !== '';

        if ($hasAnyBank && ! $hasCompleteBank) {
            throw ValidationException::withMessages([
                'bank_name' => ['Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'],
            ]);
        }

        $kodePendaftaran = $this->generateKodePendaftaran();
        $baseDirectory = "pendaftaran-tenant/{$kodePendaftaran}";

        $logoPath = $request->hasFile('logo')
            ? $this->storePublicFile($request->file('logo'), $baseDirectory, 'logo')
            : null;
        $ktpPath = $this->storePublicFile($request->file('ktp_file'), $baseDirectory, 'ktp');
        $nibPath = $this->storePublicFile($request->file('nib_file'), $baseDirectory, 'nib');

        $documents = [
            [
                'key' => 'ktp',
                'name' => 'KTP Pemilik',
                'path' => $ktpPath,
                'url' => Storage::disk('public')->url($ktpPath),
            ],
            [
                'key' => 'nib',
                'name' => 'NIB / Izin Usaha',
                'path' => $nibPath,
                'url' => Storage::disk('public')->url($nibPath),
            ],
        ];

        $application = DB::transaction(function () use (
            $kodePendaftaran,
            $validated,
            $email,
            $logoPath,
            $hasCompleteBank,
            $bankName,
            $bankAccountName,
            $bankAccountNumber,
            $documents
        ): PengajuanTenant {
            $application = PengajuanTenant::query()->create([
                'kode_pendaftaran' => $kodePendaftaran,
                'owner_name' => $validated['owner_name'],
                'business_name' => $validated['stand_name'],
                'email' => $email,
                'password' => $validated['password'],
                'phone' => $validated['phone'],
                'ktp_number' => $validated['ktp_number'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'logo_path' => $logoPath,
                'status' => 'terkirim',
                'bank_name' => $hasCompleteBank ? $bankName : null,
                'bank_account_name' => $hasCompleteBank ? $bankAccountName : null,
                'bank_account_number' => $hasCompleteBank ? $bankAccountNumber : null,
                'bank_account_status' => $hasCompleteBank ? 'menunggu' : 'belum_diisi',
                'documents' => $documents,
            ]);

            ActivityLogger::log(
                'Tambah',
                'Pengajuan Tenant',
                "Pendaftaran tenant baru {$application->business_name} ({$application->kode_pendaftaran})",
                null,
                ['pengajuan_id' => $application->id, 'kode_pendaftaran' => $application->kode_pendaftaran]
            );

            return $application;
        });

        session()->flash('success', "Pendaftaran berhasil dikirim dengan nomor {$application->kode_pendaftaran}.");

        return Inertia::location(route('penjual.status-pendaftaran', ['kode' => $application->kode_pendaftaran]));
    }

    public function status(Request $request, ?string $kode = null): Response
    {
        $lookupKode = trim((string) ($kode ?? $request->query('kode', '')));
        $lookupEmail = strtolower(trim((string) $request->query('email', '')));

        $application = null;
        if ($lookupKode !== '') {
            $application = PengajuanTenant::query()
                ->where('kode_pendaftaran', $lookupKode)
                ->first();
        } elseif ($lookupEmail !== '') {
            $application = PengajuanTenant::query()
                ->where('email', $lookupEmail)
                ->latest()
                ->first();
        }

        $searched = $lookupKode !== '' || $lookupEmail !== '';

        return Inertia::render('Pendaftaran/StatusPendaftaran', [
            'application' => $application ? $this->formatApplication($application) : null,
            'searchKode' => $lookupKode !== '' ? $lookupKode : $lookupEmail,
            'notFound' => $searched && $application === null,
        ]);
    }

    public function updateRevision(Request $request, string $kodePendaftaran): RedirectResponse
    {
        $application = PengajuanTenant::query()
            ->where('kode_pendaftaran', $kodePendaftaran)
            ->firstOrFail();

        if ($application->status !== 'revisi' && $application->bank_account_status !== 'revisi') {
            return back()->withErrors([
                'pengajuan' => 'Pengajuan ini tidak sedang dalam status perlu revisi.',
            ]);
        }

        $validated = $request->validate([
            'stand_name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', Rule::in([
                'Makanan Berat',
                'Makanan Ringan',
                'Minuman',
                'makanan berat',
                'makanan ringan',
                'minuman',
                'Makanan',
            ])],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'ktp_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:2048'],
            'nib_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:2048'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        $bankName = trim((string) ($validated['bank_name'] ?? $application->bank_name ?? ''));
        $bankAccountName = trim((string) ($validated['bank_account_name'] ?? $application->bank_account_name ?? ''));
        $bankAccountNumber = trim((string) ($validated['bank_account_number'] ?? $application->bank_account_number ?? ''));

        $hasAnyBank = $bankName !== '' || $bankAccountName !== '' || $bankAccountNumber !== '';
        $hasCompleteBank = $bankName !== '' && $bankAccountName !== '' && $bankAccountNumber !== '';

        if ($hasAnyBank && ! $hasCompleteBank) {
            throw ValidationException::withMessages([
                'bank_name' => ['Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'],
            ]);
        }

        $baseDirectory = "pendaftaran-tenant/{$application->kode_pendaftaran}";
        $documents = collect($application->documents ?? [])->keyBy('key');

        if ($request->hasFile('ktp_file')) {
            $ktpPath = $this->storePublicFile($request->file('ktp_file'), $baseDirectory, 'ktp');
            $documents->put('ktp', [
                'key' => 'ktp',
                'name' => 'KTP Pemilik',
                'path' => $ktpPath,
                'url' => Storage::disk('public')->url($ktpPath),
            ]);
        }

        if ($request->hasFile('nib_file')) {
            $nibPath = $this->storePublicFile($request->file('nib_file'), $baseDirectory, 'nib');
            $documents->put('nib', [
                'key' => 'nib',
                'name' => 'NIB / Izin Usaha',
                'path' => $nibPath,
                'url' => Storage::disk('public')->url($nibPath),
            ]);
        }

        $logoPath = $request->hasFile('logo')
            ? $this->storePublicFile($request->file('logo'), $baseDirectory, 'logo')
            : $application->logo_path;

        $updateData = [
            'business_name' => $validated['stand_name'] ?? $application->business_name,
            'category' => $validated['category'] ?? $application->category,
            'description' => $validated['description'] ?? $application->description,
            'logo_path' => $logoPath,
            'documents' => $documents->values()->all(),
            'status' => $application->status === 'revisi' ? 'menunggu' : $application->status,
            'note' => $application->status === 'revisi' ? null : $application->note,
        ];

        if ($hasCompleteBank) {
            $bankChanged = $bankName !== (string) ($application->bank_name ?? '')
                || $bankAccountName !== (string) ($application->bank_account_name ?? '')
                || $bankAccountNumber !== (string) ($application->bank_account_number ?? '');

            if ($bankChanged || $application->bank_account_status === 'revisi') {
                $updateData['bank_name'] = $bankName;
                $updateData['bank_account_name'] = $bankAccountName;
                $updateData['bank_account_number'] = $bankAccountNumber;
                $updateData['bank_account_status'] = 'menunggu';
                $updateData['bank_account_note'] = null;
                $updateData['bank_account_verified_at'] = null;
            }
        }

        $application->update($updateData);

        ActivityLogger::log(
            'Ubah',
            'Pengajuan Tenant',
            "Pemohon memperbarui revisi pengajuan {$application->business_name} ({$application->kode_pendaftaran})",
            null,
            ['pengajuan_id' => $application->id, 'kode_pendaftaran' => $application->kode_pendaftaran]
        );

        return redirect()
            ->route('penjual.status-pendaftaran', ['kode' => $application->kode_pendaftaran])
            ->with('success', 'Perbaikan data pengajuan berhasil dikirim dan sedang menunggu verifikasi ulang.');
    }

    protected function storePublicFile(UploadedFile $file, string $directory, string $prefix): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = "{$prefix}-".Str::random(10).".{$extension}";

        return $file->storeAs($directory, $filename, 'public');
    }

    protected function generateKodePendaftaran(): string
    {
        do {
            $kode = 'REG-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (PengajuanTenant::query()->where('kode_pendaftaran', $kode)->exists());

        return $kode;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatApplication(PengajuanTenant $application): array
    {
        $canRevise = $application->status === 'revisi'
            || $application->bank_account_status === 'revisi';

        $documents = collect($application->documents ?? [])
            ->map(fn (array $document): array => [
                'key' => $document['key'] ?? '',
                'name' => $document['name'] ?? '',
            ])
            ->values()
            ->all();

        $bankAccountNumber = $canRevise
            ? ($application->bank_account_number ?? '')
            : $this->maskBankAccountNumber($application->bank_account_number);

        return [
            'id' => $application->id,
            'kodePendaftaran' => $application->kode_pendaftaran,
            'businessName' => $application->business_name,
            'owner' => $application->owner_name,
            'email' => $application->email,
            'phone' => $application->phone ?? '-',
            'category' => $application->category,
            'description' => $application->description ?? '',
            'status' => $application->status,
            'note' => $application->note ?? '',
            'bankName' => $application->bank_name ?? '',
            'bankAccountName' => $application->bank_account_name ?? '',
            'bankAccountNumber' => $bankAccountNumber,
            'bankStatus' => $application->bank_account_status ?? 'belum_diisi',
            'bankNote' => $application->bank_account_note ?? '',
            'documents' => $documents,
            'createdAt' => $application->created_at?->translatedFormat('d F Y, H.i') ?? '-',
            'updatedAt' => $application->updated_at?->translatedFormat('d F Y, H.i') ?? '-',
        ];
    }

    protected function maskBankAccountNumber(?string $number): string
    {
        $value = trim((string) ($number ?? ''));

        if ($value === '') {
            return '';
        }

        return str_repeat('•', max(strlen($value) - 4, 0)).substr($value, -4);
    }
}
