<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meja extends Model
{
    protected $fillable = [
        'nomor',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'nomor_meja',
    ];

    public function getNomorMejaAttribute(): string
    {
        return (string) $this->nomor;
    }
}
