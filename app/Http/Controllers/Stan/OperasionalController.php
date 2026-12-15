<?php

namespace App\Http\Controllers\Stan;

use App\Http\Controllers\Controller;
use App\Models\PengaturanStan;
use App\Models\Stan;
use App\Services\ActivityLogger;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperasionalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stan = $this->resolveStan($request);

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        $settings = PengaturanStan::query()->firstOrCreate(
            ['id_stan' => $stan->id],
            PengaturanStan::defaultsForStan((int) $stan->id)
        );
        $stan->setRelation('pengaturanOperasional', $settings);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan operasional stan berhasil diambil.',
            'data' => [
                'stan' => $stan,
                'pengaturan' => array_merge($settings->toArray(), [
                    'is_currently_open' => app(StanAvailabilityService::class)->isCurrentlyOpen($stan),
                ]),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $stan = $this->resolveStan($request);

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        $validated = $request->validate([
            'is_open' => ['required', 'boolean'],
            'jam_operasional' => ['required', 'array', 'size:7'],
            'jam_operasional.*.hari' => ['required', Rule::in(['sen', 'sel', 'rab', 'kam', 'jum', 'sab', 'min'])],
            'jam_operasional.*.label' => ['nullable', 'string', 'max:20'],
            'jam_operasional.*.aktif' => ['required', 'boolean'],
            'jam_operasional.*.buka_24_jam' => ['required', 'boolean'],
            'jam_operasional.*.jam_buka' => ['nullable', 'date_format:H:i'],
            'jam_operasional.*.jam_tutup' => ['nullable', 'date_format:H:i'],
            'jadwal_khusus' => ['nullable', 'array', 'max:10'],
            'jadwal_khusus.*.judul' => ['required', 'string', 'max:100'],
            'jadwal_khusus.*.tanggal_mulai' => ['required', 'date'],
            'jadwal_khusus.*.tanggal_selesai' => ['required', 'date'],
            'jadwal_khusus.*.jenis' => ['required', Rule::in(['tutup', 'jam_khusus'])],
            'jadwal_khusus.*.jam_buka' => ['nullable', 'date_format:H:i'],
            'jadwal_khusus.*.jam_tutup' => ['nullable', 'date_format:H:i'],
            'estimasi_siap' => ['required', Rule::in(['5-10 mnt', '10-15 mnt', '15-20 mnt', '20-30 mnt'])],
            'layanan_takeaway' => ['required', 'boolean'],
            'layanan_dinein' => ['required', 'boolean'],
            'suara_notif' => ['required', 'boolean'],
            'catatan_pembeli' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $validated['layanan_takeaway'] && ! $validated['layanan_dinein']) {
            throw ValidationException::withMessages([
                'layanan_takeaway' => ['Minimal salah satu layanan (Take-Away atau Dine-In) harus diaktifkan.'],
            ]);
        }

        $dayKeys = collect($validated['jam_operasional'])->pluck('hari')->unique();
        if ($dayKeys->count() !== 7) {
            throw ValidationException::withMessages([
                'jam_operasional' => ['Setiap hari dalam satu minggu harus diatur tepat satu kali.'],
            ]);
        }

        foreach ($validated['jam_operasional'] as $index => $day) {
            if ($day['aktif'] && ! $day['buka_24_jam']) {
                if (empty($day['jam_buka']) || empty($day['jam_tutup']) || $day['jam_buka'] === $day['jam_tutup']) {
                    throw ValidationException::withMessages([
                        "jam_operasional.{$index}.jam_buka" => ['Jam buka dan tutup harus diisi dan tidak boleh sama.'],
                    ]);
                }
            }
        }

        $existingSpecialKeys = collect(
            PengaturanStan::query()->where('id_stan', $stan->id)->value('jadwal_khusus') ?? []
        )->map(fn (array $item): string => implode('|', [
            (string) ($item['judul'] ?? ''),
            (string) ($item['tanggal_mulai'] ?? ''),
            (string) ($item['tanggal_selesai'] ?? ''),
            (string) ($item['jenis'] ?? ''),
            (string) ($item['jam_buka'] ?? ''),
            (string) ($item['jam_tutup'] ?? ''),
        ]))->all();

        $nowJakarta = now('Asia/Jakarta');
        $today = $nowJakarta->toDateString();
        $maxSpecialDate = $nowJakarta->copy()->addMonths(6)->toDateString();

        foreach ($validated['jadwal_khusus'] ?? [] as $index => $entry) {
            $entryKey = implode('|', [
                (string) ($entry['judul'] ?? ''),
                (string) ($entry['tanggal_mulai'] ?? ''),
                (string) ($entry['tanggal_selesai'] ?? ''),
                (string) ($entry['jenis'] ?? ''),
                (string) ($entry['jam_buka'] ?? ''),
                (string) ($entry['jam_tutup'] ?? ''),
            ]);

            if (! in_array($entryKey, $existingSpecialKeys, true) && $entry['tanggal_mulai'] < $today) {
                throw ValidationException::withMessages([
                    "jadwal_khusus.{$index}.tanggal_mulai" => ['Tanggal mulai jadwal khusus tidak boleh sebelum hari ini.'],
                ]);
            }

            if ($entry['tanggal_selesai'] < $entry['tanggal_mulai']) {
                throw ValidationException::withMessages([
                    "jadwal_khusus.{$index}.tanggal_selesai" => ['Tanggal selesai tidak boleh sebelum tanggal mulai.'],
                ]);
            }
            if ($entry['tanggal_selesai'] > $maxSpecialDate) {
                throw ValidationException::withMessages([
                    "jadwal_khusus.{$index}.tanggal_selesai" => ['Jadwal khusus hanya dapat dibuat sampai enam bulan ke depan.'],
                ]);
            }
            if ($entry['jenis'] === 'jam_khusus' && (empty($entry['jam_buka']) || empty($entry['jam_tutup']) || $entry['jam_buka'] === $entry['jam_tutup'])) {
                throw ValidationException::withMessages([
                    "jadwal_khusus.{$index}.jam_buka" => ['Jam khusus harus memiliki waktu buka dan tutup yang berbeda.'],
                ]);
            }
        }

        $settings = PengaturanStan::query()->updateOrCreate(
            ['id_stan' => $stan->id],
            $validated
        );
        $settings = $settings->fresh();
        $stan = $stan->fresh();
        $stan->setRelation('pengaturanOperasional', $settings);

        ActivityLogger::log(
            'Ubah',
            'Operasional Stan',
            "Memperbarui jadwal dan layanan stan {$stan->nama_stan}",
            $request->user(),
            ['stan_id' => $stan->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan operasional berhasil disimpan.',
            'data' => [
                'stan' => $stan,
                'pengaturan' => array_merge($settings->toArray(), [
                    'is_currently_open' => app(StanAvailabilityService::class)->isCurrentlyOpen($stan),
                ]),
            ],
        ]);
    }

    private function resolveStan(Request $request): ?Stan
    {
        $user = $request->user();
        if ($user?->role === 'admin' && $request->filled('id_stan')) {
            return Stan::query()->find($request->integer('id_stan'));
        }

        return $user?->stan()->first();
    }
}
