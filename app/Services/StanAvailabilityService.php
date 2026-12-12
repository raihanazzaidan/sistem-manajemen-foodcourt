<?php

namespace App\Services;

use App\Models\PengaturanStan;
use App\Models\Stan;
use Illuminate\Validation\ValidationException;

class StanAvailabilityService
{
    /** Return whether the outlet is currently open for at least one service type. */
    public function isCurrentlyOpen(Stan $stan): bool
    {
        if ($stan->status !== 'aktif') {
            return false;
        }

        $settings = $stan->relationLoaded('pengaturanOperasional') && $stan->pengaturanOperasional !== null
            ? $stan->pengaturanOperasional
            : PengaturanStan::query()->firstOrCreate(
                ['id_stan' => $stan->id],
                PengaturanStan::defaultsForStan((int) $stan->id)
            );

        if (! $settings->is_open || (! $settings->layanan_takeaway && ! $settings->layanan_dinein)) {
            return false;
        }

        $now = now();
        $today = $now->toDateString();
        $special = collect($settings->jadwal_khusus ?? [])->first(function (array $entry) use ($today): bool {
            $start = $entry['tanggal_mulai'] ?? null;
            $end = $entry['tanggal_selesai'] ?? $start;

            return $start && $end && $today >= $start && $today <= $end;
        });

        if ($special !== null) {
            return ($special['jenis'] ?? 'tutup') === 'jam_khusus'
                && $this->withinHours($now->format('H:i'), $special['jam_buka'] ?? null, $special['jam_tutup'] ?? null);
        }

        $dayKeys = [1 => 'sen', 2 => 'sel', 3 => 'rab', 4 => 'kam', 5 => 'jum', 6 => 'sab', 7 => 'min'];
        $day = collect($settings->jam_operasional ?? [])->firstWhere('hari', $dayKeys[(int) $now->isoWeekday()]);
        if (! $day || ! ($day['aktif'] ?? false)) {
            return false;
        }
        if (($day['buka_24_jam'] ?? false) === true) {
            return true;
        }

        return $this->withinHours($now->format('H:i'), $day['jam_buka'] ?? null, $day['jam_tutup'] ?? null);
    }

    /** Ensure the outlet can accept this order type at the current server time. */
    public function assertCanAcceptOrder(Stan $stan, string $orderType): void
    {
        if ($stan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang tidak aktif dan belum dapat menerima pesanan.'],
            ]);
        }

        $settings = $stan->relationLoaded('pengaturanOperasional') && $stan->pengaturanOperasional !== null
            ? $stan->pengaturanOperasional
            : PengaturanStan::query()->firstOrCreate(
                ['id_stan' => $stan->id],
                PengaturanStan::defaultsForStan((int) $stan->id)
            );

        if (! $settings->is_open) {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang tutup sementara dan belum menerima pesanan.'],
            ]);
        }

        $serviceEnabled = $orderType === 'dine-in'
            ? $settings->layanan_dinein
            : $settings->layanan_takeaway;

        if (! $serviceEnabled) {
            $label = $orderType === 'dine-in' ? 'Dine-In' : 'Take-Away';
            throw ValidationException::withMessages([
                'tipe_order' => ["Layanan {$label} sedang tidak tersedia di stan ini."],
            ]);
        }

        $now = now();
        $today = $now->toDateString();
        $special = collect($settings->jadwal_khusus ?? [])->first(function (array $entry) use ($today): bool {
            $start = $entry['tanggal_mulai'] ?? null;
            $end = $entry['tanggal_selesai'] ?? $start;

            return $start && $end && $today >= $start && $today <= $end;
        });

        if ($special !== null) {
            if (($special['jenis'] ?? 'tutup') === 'tutup') {
                throw ValidationException::withMessages([
                    'stan' => ['Stan sedang tutup sesuai jadwal khusus.'],
                ]);
            }

            if (! $this->withinHours($now->format('H:i'), $special['jam_buka'] ?? null, $special['jam_tutup'] ?? null)) {
                throw ValidationException::withMessages([
                    'stan' => ['Pesanan belum dapat diterima di luar jam operasional khusus hari ini.'],
                ]);
            }

            return;
        }

        $dayKeys = [1 => 'sen', 2 => 'sel', 3 => 'rab', 4 => 'kam', 5 => 'jum', 6 => 'sab', 7 => 'min'];
        $dayKey = $dayKeys[(int) $now->isoWeekday()];
        $day = collect($settings->jam_operasional ?? [])->firstWhere('hari', $dayKey);

        if (! $day || ! ($day['aktif'] ?? false)) {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang tutup sesuai jadwal operasional hari ini.'],
            ]);
        }

        if (($day['buka_24_jam'] ?? false) === true) {
            return;
        }

        if (! $this->withinHours($now->format('H:i'), $day['jam_buka'] ?? null, $day['jam_tutup'] ?? null)) {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang di luar jam operasional. Silakan pesan kembali pada jam buka.'],
            ]);
        }
    }

    private function withinHours(string $current, ?string $start, ?string $end): bool
    {
        if (! $start || ! $end) {
            return false;
        }
        if ($start === $end) {
            return false;
        }

        // Supports an overnight schedule such as 20:00–02:00.
        if ($start < $end) {
            return $current >= $start && $current < $end;
        }

        return $current >= $start || $current < $end;
    }
}
