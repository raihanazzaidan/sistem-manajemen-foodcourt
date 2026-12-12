<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    protected $fillable = [
        'id_user',
        'nim',
        'prodi',
        'fakultas',
        'status',
        'preferensi_notifikasi',
    ];

    protected function casts(): array
    {
        return [
            'preferensi_notifikasi' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
