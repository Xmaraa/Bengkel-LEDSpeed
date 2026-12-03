<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['nama', 'harga', 'is_active', 'badge', 'deskripsi', 'fitur', 'populer', 'estimasi', 'rekomendasi_km', 'cocok_untuk'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'populer' => 'boolean'];
    }

    /** Daftar isi paket: satu baris di kolom "fitur" = satu poin. */
    public function fiturList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->fitur))));
    }

    /** Daftar "cocok untuk": satu baris = satu poin. */
    public function cocokList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->cocok_untuk))));
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}