<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const KATEGORI = [
        'ban' => 'Ban Motor',
        'oli' => 'Oli Motor',
        'sparepart' => 'Sparepart',
    ];

    protected $fillable = ['kategori', 'merek', 'nama', 'spesifikasi', 'harga', 'is_active', 'foto'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst($this->kategori);
    }
<<<<<<< HEAD
}
=======
}
>>>>>>> 373da9c5d0d241df8fc699ebd6636baa67f26013
