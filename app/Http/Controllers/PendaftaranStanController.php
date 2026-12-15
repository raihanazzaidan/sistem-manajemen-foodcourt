<?php

namespace App\Http\Controllers;

use App\Models\PengajuanTenant;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PendaftaranTenantController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Pendaftaran/DaftarTenant', [
            'categories' => ['Makanan Berat', 'Makanan Ringan', 'Minuman'],
        ]);
    }

    public function store(Request $request): RedirectResponse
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

        // Tolak seluruh email yang sudah memiliki akun pada sistem
        if (User::query()->where('email', $email)->exists()) {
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

        // Logo bersifat publik, sedangkan KTP dan NIB disimpan di disk privat (local)
        $logoPath = $request->hasFile('logo')
            ? $this->storeFileOnDisk($request->file('logo'), $baseDirectory, 'logo', 'public')
            : null;
        $ktpPath = $this->storeFileOnDisk($request->file('ktp_file'), $baseDirectory, 'ktp', 'local');
        $nibPath = $this->storeFileOnDisk($request->file('nib_file'), $baseDirectory, 'nib', 'local');

        $documents = [
            [
                'key' => 'ktp',
                'name' => 'KTP Pemilik',
                'disk' => 'local',
                'path' => $ktpPath,
            ],
            [
                'key' => 'nib',
                'name' => 'NIB / Izin Usaha',
                'disk' => 'local',
                'path' => $nibPath,
            ],
        ];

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

        return redirect()
            ->route('penjual.status-pendaftaran', ['kode' => $application->kode_pendaftaran])
            ->with('success', "Pendaftaran berhasil dikirim dengan nomor {$application->kode_pendaftaran}.");
    }

    public function status(Request $request, ?string $kode = null): Response
    {
        $lookupKode = strtoupper(trim((string) ($kode ?? $request->query('kode', ''))));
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
            ->where('kode_pendaftaran', strtoupper(trim($kodePendaftaran)))
            ->firstOrFail();

        if ($application->status !== 'revisi' && $application->bank_account_status !== 'revisi') {
            return back()->withErrors([
                'pengajuan' => 'Pengajuan ini tidak sedang dalam status perlu revisi.',
            ]);
        }

        $validated = $request->validate([
            'verification_email' => ['required', 'string', 'email'],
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

        if (strtolower(trim($validated['verification_email'])) !== strtolower(trim($application->email))) {
            throw ValidationException::withMessages([
                'verification_email' => ['Email verifikasi tidak cocok dengan email pendaftar.'],
            ]);
        }

        $bankName = trim((string) ($validated['bank_name'] ?? $application->bank_name ?? ''));
        $bankAccountName = trim((string) ($validated['bank_account_name'] ?? $application->bank_account_name ?? ''));
        $bankAccountNumber = trim((string) ($validated['bank_account_number'] ?? ''));

        $hasNewBankNumber = $bankAccountNumber !== '';
        $effectiveBankNumber = $hasNewBankNumber ? $bankAccountNumber : (string) ($application->bank_account_number ?? '');

        $hasAnyBank = $bankName !== '' || $bankAccountName !== '' || $effectiveBankNumber !== '';
        $hasCompleteBank = $bankName !== '' && $bankAccountName !== '' && $effectiveBankNumber !== '';

        if ($hasAnyBank && ! $hasCompleteBank) {
            throw ValidationException::withMessages([
                'bank_name' => ['Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'],
            ]);
        }

        $baseDirectory = "pendaftaran-tenant/{$application->kode_pendaftaran}";
        $documents = collect($application->documents ?? [])->keyBy('key');

        if ($request->hasFile('ktp_file')) {
            $oldKtp = $documents->get('ktp');
            if (is_array($oldKtp) && ! empty($oldKtp['path'])) {
                Storage::disk($oldKtp['disk'] ?? 'local')->delete((string) $oldKtp['path']);
            }

            $ktpPath = $this->storeFileOnDisk($request->file('ktp_file'), $baseDirectory, 'ktp', 'local');
            $documents->put('ktp', [
                'key' => 'ktp',
                'name' => 'KTP Pemilik',
                'disk' => 'local',
                'path' => $ktpPath,
            ]);
        }

        if ($request->hasFile('nib_file')) {
            $oldNib = $documents->get('nib');
            if (is_array($oldNib) && ! empty($oldNib['path'])) {
                Storage::disk($oldNib['disk'] ?? 'local')->delete((string) $oldNib['path']);
            }

            $nibPath = $this->storeFileOnDisk($request->file('nib_file'), $baseDirectory, 'nib', 'local');
            $documents->put('nib', [
                'key' => 'nib',
                'name' => 'NIB / Izin Usaha',
                'disk' => 'local',
                'path' => $nibPath,
            ]);
        }

        $logoPath = $application->logo_path;
        if ($request->hasFile('logo')) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->storeFileOnDisk($request->file('logo'), $baseDirectory, 'logo', 'public');
        }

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
                || ($hasNewBankNumber && $bankAccountNumber !== (string) ($application->bank_account_number ?? ''));

            if ($bankChanged || $application->bank_account_status === 'revisi') {
                $updateData['bank_name'] = $bankName;
                $updateData['bank_account_name'] = $bankAccountName;
                $updateData['bank_account_number'] = $effectiveBankNumber;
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

    protected function storeFileOnDisk(UploadedFile $file, string $directory, string $prefix, string $disk = 'local'): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $filename = "{$prefix}-" . Str::random(16) . ".{$extension}";

        return $file->storeAs($directory, $filename, $disk);
    }

    protected function generateKodePendaftaran(): string
    {
        do {
            $kode = 'REG-' . now()->format('Y') . '-' . strtoupper(Str::random(8));
        } while (PengajuanTenant::query()->where('kode_pendaftaran', $kode)->exists());

        return $kode;
    }

    protected function maskAccountNumber(?string $number): string
    {
        $clean = trim((string) $number);
        if ($clean === '') {
            return '';
        }

        $length = strlen($clean);
        if ($length <= 4) {
            return str_repeat('•', $length);
        }

        return str_repeat('•', $length - 4) . substr($clean, -4);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatApplication(PengajuanTenant $application): array
    {
        $sanitizedDocuments = collect($application->documents ?? [])
            ->map(fn(array $doc): array => [
                'key' => (string) ($doc['key'] ?? ''),
                'name' => (string) ($doc['name'] ?? 'Dokumen'),
                'uploaded' => ! empty($doc['path']),
            ])
            ->values()
            ->all();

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
            'bankAccountNumber' => $this->maskAccountNumber($application->bank_account_number),
            'bankStatus' => $application->bank_account_status ?? 'belum_diisi',
            'bankNote' => $application->bank_account_note ?? '',
            'documents' => $sanitizedDocuments,
            'createdAt' => $application->created_at?->translatedFormat('d F Y, H.i') ?? '-',
            'updatedAt' => $application->updated_at?->translatedFormat('d F Y, H.i') ?? '-',
        ];
    }
}
