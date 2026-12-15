<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailDomain;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InertiaDomainEmailController extends Controller
{
    public function index(): Response
    {
        EmailDomain::ensureDefaults();

        $domains = EmailDomain::query()
            ->orderByDesc('is_active')
            ->orderBy('domain')
            ->get()
            ->map(fn (EmailDomain $item): array => [
                'id' => $item->id,
                'domain' => $item->domain,
                'keterangan' => $item->keterangan ?? '',
                'is_active' => (bool) $item->is_active,
                'updated_at' => $item->updated_at
                    ? $item->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'
                    : '-',
            ])
            ->values();

        return Inertia::render('Admin/DomainEmail', [
            'domains' => $domains,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        EmailDomain::ensureDefaults();

        if ($request->has('domain')) {
            $request->merge([
                'domain' => EmailDomain::normalize((string) $request->input('domain')),
            ]);
        }

        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:150',
                'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/',
                'unique:email_domains,domain',
            ],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'domain.required' => 'Nama domain wajib diisi.',
            'domain.regex' => 'Format domain tidak valid (contoh: mhs.unesa.ac.id).',
            'domain.unique' => 'Domain tersebut sudah terdaftar.',
        ]);

        $emailDomain = EmailDomain::query()->create([
            'domain' => $validated['domain'],
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            'Tambah',
            'Domain Email',
            "Menambahkan domain email @{$emailDomain->domain}",
            $request->user(),
            ['email_domain_id' => $emailDomain->id]
        );

        return back()->with('success', "Domain @{$emailDomain->domain} berhasil ditambahkan.");
    }

    public function update(Request $request, EmailDomain $domainEmail): RedirectResponse
    {
        if ($request->has('domain')) {
            $request->merge([
                'domain' => EmailDomain::normalize((string) $request->input('domain')),
            ]);
        }

        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:150',
                'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/',
                Rule::unique('email_domains', 'domain')->ignore($domainEmail->id),
            ],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'domain.required' => 'Nama domain wajib diisi.',
            'domain.regex' => 'Format domain tidak valid (contoh: mhs.unesa.ac.id).',
            'domain.unique' => 'Domain tersebut sudah terdaftar.',
        ]);

        $nextActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : (bool) $domainEmail->is_active;

        if ($domainEmail->is_active && ! $nextActive && $this->countOtherActiveDomains($domainEmail->id) === 0) {
            return back()->withErrors([
                'domain' => 'Minimal harus ada satu domain aktif untuk login mahasiswa.',
            ]);
        }

        $domainEmail->update([
            'domain' => $validated['domain'],
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
            'is_active' => $nextActive,
        ]);

        ActivityLogger::log(
            'Ubah',
            'Domain Email',
            "Memperbarui domain email @{$domainEmail->domain}",
            $request->user(),
            ['email_domain_id' => $domainEmail->id]
        );

        return back()->with('success', "Domain @{$domainEmail->domain} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, EmailDomain $domainEmail): RedirectResponse
    {
        $nextActive = ! $domainEmail->is_active;

        if (! $nextActive && $this->countOtherActiveDomains($domainEmail->id) === 0) {
            return back()->withErrors([
                'domain' => 'Minimal harus ada satu domain aktif untuk login mahasiswa.',
            ]);
        }

        $domainEmail->update(['is_active' => $nextActive]);
        $statusLabel = $nextActive ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLogger::log(
            'Ubah',
            'Domain Email',
            "Mengubah status domain @{$domainEmail->domain} menjadi {$statusLabel}",
            $request->user(),
            ['email_domain_id' => $domainEmail->id, 'is_active' => $nextActive]
        );

        return back()->with('success', "Domain @{$domainEmail->domain} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, EmailDomain $domainEmail): RedirectResponse
    {
        if ($domainEmail->is_active && $this->countOtherActiveDomains($domainEmail->id) === 0) {
            return back()->withErrors([
                'domain' => 'Domain aktif terakhir tidak dapat dihapus.',
            ]);
        }

        $name = $domainEmail->domain;
        $id = $domainEmail->id;
        $domainEmail->delete();

        ActivityLogger::log(
            'Hapus',
            'Domain Email',
            "Menghapus domain email @{$name}",
            $request->user(),
            ['email_domain_id' => $id]
        );

        return back()->with('success', "Domain @{$name} berhasil dihapus.");
    }

    protected function countOtherActiveDomains(int $excludeId): int
    {
        return EmailDomain::query()
            ->where('is_active', true)
            ->where('id', '!=', $excludeId)
            ->count();
    }
}
