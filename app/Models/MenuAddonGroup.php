<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuAddonGroup extends Model
{
    protected $fillable = [
        'id_menu',
        'nama_grup',
        'is_required',
        'min_pilih',
        'max_pilih',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'min_pilih' => 'integer',
            'max_pilih' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }

    public function options(): HasMany
    {
        return $this->hasMany(MenuAddonOption::class, 'id_group')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
