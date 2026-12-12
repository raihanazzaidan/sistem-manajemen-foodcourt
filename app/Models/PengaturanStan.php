<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanStan extends Model
{
    protected $table = 'pengaturan_stans';

    protected $fillable = [
        'id_stan',
        'is_open',
        'jam_operasional',
        'jadwal_khusus',
        'estimasi_siap',
        'layanan_takeaway',
        'layanan_dinein',
        'suara_notif',
        'catatan_pembeli',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'jam_operasional' => 'array',
            'jadwal_khusus' => 'array',
            'layanan_takeaway' => 'boolean',
            'layanan_dinein' => 'boolean',
            'suara_notif' => 'boolean',
        ];
    }

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }

    public static function defaultWeeklySchedule(): array
    {
        $days = [
            ['hari' => 'sen', 'label' => 'Senin'],
            ['hari' => 'sel', 'label' => 'Selasa'],
            ['hari' => 'rab', 'label' => 'Rabu'],
            ['hari' => 'kam', 'label' => 'Kamis'],
            ['hari' => 'jum', 'label' => 'Jumat'],
            ['hari' => 'sab', 'label' => 'Sabtu'],
            ['hari' => 'min', 'label' => 'Minggu'],
        ];

        return array_map(fn (array $day, int $index): array => [
            ...$day,
            'aktif' => $index < 6,
            'buka_24_jam' => false,
            'jam_buka' => '07:00',
            'jam_tutup' => '17:00',
        ], $days, array_keys($days));
    }

    public static function defaultsForStan(int $stanId): array
    {
        return [
            'id_stan' => $stanId,
            'is_open' => true,
            'jam_operasional' => self::defaultWeeklySchedule(),
            'jadwal_khusus' => [],
            'estimasi_siap' => '10-15 mnt',
            'layanan_takeaway' => true,
            'layanan_dinein' => true,
            'suara_notif' => true,
            'catatan_pembeli' => null,
        ];
    }
}
