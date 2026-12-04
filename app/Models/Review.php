<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['user_id', 'reservation_id', 'service_id', 'rating', 'komentar', 'foto', 'is_visible', 'balasan_admin', 'balasan_at'];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'rating' => 'integer',
            'balasan_at' => 'datetime',
        ];
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** "Budi Santoso" -> "Budi S." */
    public function namaPublik(): string
    {
        $bagian = preg_split('/\s+/', trim((string) $this->user?->name)) ?: [];
        $depan = $bagian[0] ?? 'Pelanggan';

        return count($bagian) > 1
            ? $depan.' '.mb_strtoupper(mb_substr($bagian[1], 0, 1)).'.'
            : $depan;
    }
}