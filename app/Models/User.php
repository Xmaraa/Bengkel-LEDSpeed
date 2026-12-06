<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_ADMIN_RESERVASI = 'admin_reservasi';
    public const ROLE_OWNER = 'owner';
    public const ROLE_PELANGGAN = 'pelanggan';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin Utama',
        self::ROLE_ADMIN_RESERVASI => 'Admin Reservasi',
        self::ROLE_OWNER => 'Owner (Hanya Lihat)',
        self::ROLE_PELANGGAN => 'Pelanggan',
    ];

    protected $fillable = ['name', 'username', 'email', 'phone', 'password', 'role', 'google_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** Admin utama dengan akses keseluruhan (reservasi, layanan, produk, ulasan). */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Admin operasional (Admin Utama atau Admin Reservasi). */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_ADMIN_RESERVASI], true);
    }

    /** Owner (hanya bisa memantau seluruh halaman admin, tidak bisa mengubah/menambah data). */
    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    /** Boleh membuka halaman-halaman panel admin (Admin Utama, Admin Reservasi, atau Owner). */
    public function canAccessAdminPanel(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_ADMIN_RESERVASI, self::ROLE_OWNER], true);
    }

    /** Boleh mengelola reservasi & validasi pembayaran. */
    public function canManageReservations(): bool
    {
        return $this->isAdmin();
    }

    /** Boleh menambah/mengedit/menghapus produk. */
    public function canManageProducts(): bool
    {
        return $this->isSuperAdmin();
    }

    /** Boleh menambah/mengedit/menghapus layanan. */
    public function canManageServices(): bool
    {
        return $this->isSuperAdmin();
    }

    /** Boleh membalas/menyembunyikan/menghapus ulasan. */
    public function canManageReviews(): bool
    {
        return $this->isAdmin();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}