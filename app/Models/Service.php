<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    public const KATEGORI = [
        'umum' => 'Layanan Umum',
        'spesial' => 'Layanan Spesial',
    ];

    protected $fillable = ['nama', 'kategori', 'harga', 'is_active', 'badge', 'deskripsi', 'fitur', 'populer', 'estimasi', 'rekomendasi_km', 'cocok_untuk'];

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori] ?? 'Layanan Umum';
    }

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

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Rata-rata rating dari ulasan yang tampil (null bila belum ada). Pakai withReviewStats() agar tidak N+1. */
    public function ratingRata(): ?float
    {
        $avg = $this->reviews_avg_rating ?? $this->reviews()->tampil()->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    public function jumlahUlasan(): int
    {
        return (int) ($this->reviews_count ?? $this->reviews()->tampil()->count());
    }

    /** Muat rata-rata & jumlah ulasan yang tampil dalam satu query. */
    public function scopeWithReviewStats($query)
    {
        return $query->withAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
                     ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)]);
    }
}