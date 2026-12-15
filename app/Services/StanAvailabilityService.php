<?php

namespace App\Services;

use App\Models\PengaturanStan;
use App\Models\Stan;
use Carbon\CarbonInterface;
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

        $now = now('Asia/Jakarta');

        if ($this->isWithinOvernightContinuation($settings, $now)) {
            return true;
        }

        $today = $now->toDateString();
        $special = $this->findSpecialSchedule($settings, $today);

        if ($special !== null) {
            return ($special['jenis'] ?? 'tutup') === 'jam_khusus'
                && $this->withinTodayHours($now->format('H:i'), $special['jam_buka'] ?? null, $special['jam_tutup'] ?? null);
        }

        $day = $this->findDaySchedule($settings, $now);
        if (! $day || ! ($day['aktif'] ?? false)) {
            return false;
        }
        if (($day['buka_24_jam'] ?? false) === true) {
            return true;
        }

        return $this->withinTodayHours($now->format('H:i'), $day['jam_buka'] ?? null, $day['jam_tutup'] ?? null);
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

        $now = now('Asia/Jakarta');

        if ($this->isWithinOvernightContinuation($settings, $now)) {
            return;
        }

        $today = $now->toDateString();
        $special = $this->findSpecialSchedule($settings, $today);

        if ($special !== null) {
            if (($special['jenis'] ?? 'tutup') === 'tutup') {
                throw ValidationException::withMessages([
                    'stan' => ['Stan sedang tutup sesuai jadwal khusus.'],
                ]);
            }

            if (! $this->withinTodayHours($now->format('H:i'), $special['jam_buka'] ?? null, $special['jam_tutup'] ?? null)) {
                throw ValidationException::withMessages([
                    'stan' => ['Pesanan belum dapat diterima di luar jam operasional khusus hari ini.'],
                ]);
            }

            return;
        }

        $day = $this->findDaySchedule($settings, $now);

        if (! $day || ! ($day['aktif'] ?? false)) {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang tutup sesuai jadwal operasional hari ini.'],
            ]);
        }

        if (($day['buka_24_jam'] ?? false) === true) {
            return;
        }

        if (! $this->withinTodayHours($now->format('H:i'), $day['jam_buka'] ?? null, $day['jam_tutup'] ?? null)) {
            throw ValidationException::withMessages([
                'stan' => ['Stan sedang di luar jam operasional. Silakan pesan kembali pada jam buka.'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSpecialSchedule(PengaturanStan $settings, string $dateString): ?array
    {
        return collect($settings->jadwal_khusus ?? [])->first(function (array $entry) use ($dateString): bool {
            $start = $entry['tanggal_mulai'] ?? null;
            $end = $entry['tanggal_selesai'] ?? $start;

            return $start && $end && $dateString >= $start && $dateString <= $end;
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findDaySchedule(PengaturanStan $settings, CarbonInterface $date): ?array
    {
        $dayKeys = [1 => 'sen', 2 => 'sel', 3 => 'rab', 4 => 'kam', 5 => 'jum', 6 => 'sab', 7 => 'min'];
        $dayKey = $dayKeys[(int) $date->isoWeekday()];

        return collect($settings->jam_operasional ?? [])->firstWhere('hari', $dayKey);
    }

    private function isWithinOvernightContinuation(PengaturanStan $settings, CarbonInterface $now): bool
    {
        $yesterday = $now->copy()->subDay();
        $currentTime = $now->format('H:i');

        $yesterdaySpecial = $this->findSpecialSchedule($settings, $yesterday->toDateString());
        if ($yesterdaySpecial !== null) {
            if (($yesterdaySpecial['jenis'] ?? 'tutup') !== 'jam_khusus') {
                return false;
            }

            return $this->isOvernightEndMatch(
                $currentTime,
                $yesterdaySpecial['jam_buka'] ?? null,
                $yesterdaySpecial['jam_tutup'] ?? null
            );
        }

        $yesterdayDay = $this->findDaySchedule($settings, $yesterday);
        if (! $yesterdayDay || ! ($yesterdayDay['aktif'] ?? false) || (($yesterdayDay['buka_24_jam'] ?? false) === true)) {
            return false;
        }

        return $this->isOvernightEndMatch(
            $currentTime,
            $yesterdayDay['jam_buka'] ?? null,
            $yesterdayDay['jam_tutup'] ?? null
        );
    }

    private function isOvernightEndMatch(string $current, ?string $start, ?string $end): bool
    {
        if (! $start || ! $end || $start <= $end) {
            return false;
        }

        return $current < $end;
    }

    private function withinTodayHours(string $current, ?string $start, ?string $end): bool
    {
        if (! $start || ! $end || $start === $end) {
            return false;
        }

        if ($start < $end) {
            return $current >= $start && $current < $end;
        }

        return $current >= $start;
    }
}
