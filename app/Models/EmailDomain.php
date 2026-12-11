<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailDomain extends Model
{
    protected $fillable = [
        'domain',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function normalize(string $domain): string
    {
        return ltrim(strtolower(trim($domain)), '@');
    }

    public static function ensureDefaults(): void
    {
        if (! Schema::hasTable('email_domains') || static::query()->exists()) {
            return;
        }

        static::query()->insert([
            [
                'domain' => 'mhs.unesa.ac.id',
                'keterangan' => 'Domain email resmi mahasiswa UNESA (default)',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'domain' => 'alumni.unesa.ac.id',
                'keterangan' => 'Domain email alumni (opsional)',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Daftar domain aktif yang diizinkan untuk login dan registrasi mahasiswa.
     *
     * @return array<int, string>
     */
    public static function allowedStudentDomains(): array
    {
        if (! Schema::hasTable('email_domains') || ! static::query()->exists()) {
            return ['mhs.unesa.ac.id'];
        }

        return static::query()
            ->where('is_active', true)
            ->orderBy('domain')
            ->pluck('domain')
            ->map(fn (string $domain): string => static::normalize($domain))
            ->values()
            ->all();
    }

    public static function isAllowedStudentEmail(string $email): bool
    {
        $normalizedEmail = strtolower(trim($email));

        foreach (static::allowedStudentDomains() as $domain) {
            if ($domain !== '' && str_ends_with($normalizedEmail, '@'.$domain)) {
                return true;
            }
        }

        return false;
    }

    public static function formattedDomainList(): string
    {
        $domains = array_map(
            fn (string $domain): string => '@'.$domain,
            static::allowedStudentDomains()
        );

        return $domains !== [] ? implode(', ', $domains) : '@mhs.unesa.ac.id';
    }
}
