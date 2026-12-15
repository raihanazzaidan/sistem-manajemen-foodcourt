<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    protected $table = 'pengumumans';

    protected $fillable = [
        'judul',
        'isi',
        'mulai',
        'selesai',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'selesai' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope pengumuman yang sedang aktif tayang hari ini.
     */
    public function scopeAktif(Builder $query): Builder
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $query
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('mulai')->orWhereDate('mulai', '<=', $today);
            })
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('selesai')->orWhereDate('selesai', '>=', $today);
            });
    }
}
