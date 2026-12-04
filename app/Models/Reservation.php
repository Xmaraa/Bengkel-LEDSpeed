<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const JAM = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'];
    public const KUOTA = 2; // kendaraan per jam
    public const MAX_UBAH_JADWAL = 3; // maksimal ganti tanggal/sesi
    public const STATUS = ['menunggu', 'dikonfirmasi', 'dikerjakan', 'selesai', 'ditolak', 'dibatalkan'];
    public const PAYMENT_STATUS = [
        'paid' => 'Lunas',
        'unpaid' => 'Belum dibayar',
        'expired' => 'Kedaluwarsa',
    ];
    public const PAYMENT_METHOD = [
        'qris' => 'QRIS (Midtrans)',
        'cash' => 'Cash / Tunai (di Bengkel)',
    ];

    protected $fillable = [
        'kode', 'user_id', 'vehicle_id', 'service_id',
        'tanggal', 'jam', 'keluhan', 'status', 'harga_saat_booking',
        'midtrans_order_id',
        'total_amount',
        'snap_token',
        'payment_status',
        'payment_method',
        'paid_at',
        'reschedule_count',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'paid_at' => 'datetime',
            'reschedule_count' => 'integer',
        ];
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_STATUS[$this->payment_status] ?? (string) $this->payment_status;
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHOD[$this->payment_method] ?? 'QRIS (Midtrans)';
    }

    public function sisaUbahJadwal(): int
    {
        return max(0, self::MAX_UBAH_JADWAL - (int) $this->reschedule_count);
    }

    public function nominalBayar(): int
    {
        return (int) ($this->total_amount ?: $this->harga_saat_booking);
    }

    /** Reservasi yang masih memakai kuota (bukan ditolak / dibatalkan). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['ditolak', 'dibatalkan']);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}