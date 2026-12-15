<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Menu extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'id_stan',
        'nama_menu',
        'deskripsi',
        'harga',
        'stok',
        'kategori',
        'foto',
        'deleted_by',
    ];

    protected $appends = [ // calvin : tambah status_ketersediaan ////////
        'status_ketersediaan',
    ];

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function addonGroups(): HasMany
    {
        return $this->hasMany(MenuAddonGroup::class, 'id_menu')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function getStatusKetersediaanAttribute(): string // calvin : tambah status_ketersediaan ///////////
    {
        return $this->stok > 0 ? 'tersedia' : 'habis';
    }

    /**
     * Dipakai saat checkout / pesanan walk-in agar stok tidak minus
     * ketika dua pembeli memesan menu yang sama secara bersamaan.
     */
    public static function kurangiStokAman(int $idMenu, int $jumlah): self
    {
        $menu = self::query()
            ->whereKey($idMenu)
            ->lockForUpdate()
            ->firstOrFail();

        if ($menu->stok < $jumlah) {
            throw ValidationException::withMessages([
                'stok' => ["Stok menu '{$menu->nama_menu}' tidak mencukupi (tersisa {$menu->stok})."],
            ]);
        }

        $menu->decrement('stok', $jumlah);

        return $menu->refresh();
    }
}
