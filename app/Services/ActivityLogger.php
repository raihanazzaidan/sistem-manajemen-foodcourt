<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogger
{
    /**
     * Mencatat log aktivitas audit untuk Admin, Tenant, dan Mahasiswa.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function log(
        string $jenis,
        string $objek,
        string $aktivitas,
        ?User $user = null,
        array $metadata = []
    ): ActivityLog {
        $actor = $user ?? auth()->user();

        $peran = match ($actor?->role) {
            'admin' => 'Admin',
            'penjual' => 'Tenant',
            'mahasiswa' => 'Mahasiswa',
            default => 'Sistem',
        };

        return ActivityLog::query()->create([
            'id_user' => $actor?->id,
            'pengguna' => $actor?->name ?? 'Sistem',
            'peran' => $peran,
            'aktivitas' => $aktivitas,
            'objek' => $objek,
            'jenis' => $jenis,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);
    }
}
