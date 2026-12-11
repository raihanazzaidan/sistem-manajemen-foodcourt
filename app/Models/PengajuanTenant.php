<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanTenant extends Model
{
    protected $table = 'pengajuan_tenants';

    protected $fillable = [
        'kode_pendaftaran',
        'id_user',
        'id_stan',
        'owner_name',
        'business_name',
        'email',
        'password',
        'phone',
        'ktp_number',
        'category',
        'description',
        'logo_path',
        'status',
        'note',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'bank_account_status',
        'bank_account_note',
        'bank_account_verified_at',
        'documents',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'bank_account_verified_at' => 'datetime',
            'documents' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }
}
