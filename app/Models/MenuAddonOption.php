<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuAddonOption extends Model
{
    protected $fillable = [
        'id_group',
        'nama_opsi',
        'harga_tambahan',
        'is_available',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_tambahan' => 'integer',
            'is_available' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(MenuAddonGroup::class, 'id_group');
    }
}
