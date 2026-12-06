<?php

use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleController;
use App\Http\Middleware\EnsurePhone;

// Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/layanan', [HomeController::class, 'layanan'])->name('layanan');
Route::get('/produk', [HomeController::class, 'products'])->name('produk');
Route::get('/ulasan', [ReviewController::class, 'index'])->name('ulasan');
Route::get('/reservasi', [ReservationController::class, 'create'])->middleware(EnsurePhone::class)->name('reservasi.create');
Route::post('/chat/ask', [ChatController::class, 'ask'])->middleware('throttle:20,1')->name('chat.ask');

// Webhook Midtrans (dipanggil server Midtrans, bukan pengguna; bebas CSRF di bootstrap/app.php)
Route::post('/midtrans/callback', [ReservationController::class, 'callback'])->name('midtrans.callback');

// Tamu
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.proses');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.proses');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

// Pelanggan (sudah login)
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/akun', [ProfileController::class, 'edit'])->name('akun.edit');
    Route::patch('/akun/profil', [ProfileController::class, 'updateProfile'])->name('akun.profil');
    Route::patch('/akun/password', [ProfileController::class, 'updatePassword'])->name('akun.password');

    Route::get('/lengkapi-data', [AuthController::class, 'showPhone'])->name('phone.show');
    Route::post('/lengkapi-data', [AuthController::class, 'savePhone'])->name('phone.simpan');

    Route::middleware(EnsurePhone::class)->group(function () {
        // Riwayat, nota & detail pembayaran dapat dilihat juga oleh Owner (mode lihat saja)
        Route::get('/riwayat', [ReservationController::class, 'index'])->name('riwayat');
        Route::get('/riwayat/{reservation}/pembayaran', [ReservationController::class, 'pembayaran'])->name('riwayat.pembayaran');
        Route::get('/riwayat/{reservation}/nota', [ReservationController::class, 'nota'])->name('riwayat.nota');

        // Owner tidak boleh membuat/mengubah/membatalkan reservasi maupun mengirim ulasan
        Route::middleware(EnsureRole::class.':pelanggan,admin,admin_reservasi')->group(function () {
            Route::get('/reservasi/slots', [ReservationController::class, 'slots'])->name('reservasi.slots');
            Route::post('/reservasi', [ReservationController::class, 'store'])->name('reservasi.store');

            Route::get('/riwayat/{reservation}/ubah-jadwal', [ReservationController::class, 'editSchedule'])->name('riwayat.jadwal.edit');
            Route::patch('/riwayat/{reservation}/ubah-jadwal', [ReservationController::class, 'updateSchedule'])->name('riwayat.jadwal.update');
            Route::patch('/riwayat/{reservation}/batal', [ReservationController::class, 'cancel'])->name('riwayat.batal');
            Route::post('/riwayat/{reservation}/bayar', [ReservationController::class, 'bayar'])->name('riwayat.bayar');
            Route::post('/riwayat/{reservation}/cek-bayar', [ReservationController::class, 'cekBayar'])->name('riwayat.cek');
            Route::post('/ulasan', [ReviewController::class, 'storeFromPage'])->name('ulasan.kirim');
            Route::post('/riwayat/{reservation}/ulasan', [ReviewController::class, 'store'])->name('ulasan.simpan');
            Route::delete('/riwayat/{reservation}/ulasan', [ReviewController::class, 'destroy'])->name('ulasan.hapus');
        });
    });
});

// Panel Admin & Monitoring Owner
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // 1. Reservasi & Ulasan: bisa dilihat Admin Utama, Admin Reservasi, dan Owner (Owner hanya lihat)
    Route::middleware(EnsureRole::class.':admin,admin_reservasi,owner')->group(function () {
        Route::get('/reservasi', [AdminReservationController::class, 'index'])->name('reservasi');
        Route::get('/ulasan', [AdminReviewController::class, 'index'])->name('ulasan');
    });

    // Mutasi Reservasi & Ulasan: hanya Admin Utama & Admin Reservasi (Owner tidak bisa ubah/hapus)
    Route::middleware(EnsureRole::class.':admin,admin_reservasi')->group(function () {
        Route::patch('/reservasi/{reservation}/status', [AdminReservationController::class, 'updateStatus'])->name('reservasi.status');
        Route::patch('/reservasi/{reservation}/bayar-cash', [AdminReservationController::class, 'markPaidCash'])->name('reservasi.cash');
        Route::delete('/reservasi/{reservation}', [AdminReservationController::class, 'destroy'])->name('reservasi.hapus');

        Route::patch('/ulasan/{review}/balas', [AdminReviewController::class, 'reply'])->name('ulasan.balas');
        Route::patch('/ulasan/{review}', [AdminReviewController::class, 'toggle'])->name('ulasan.toggle');
        Route::delete('/ulasan/{review}', [AdminReviewController::class, 'destroy'])->name('ulasan.hapus');
    });

    // 2. Layanan & Produk: bisa dilihat Admin Utama & Owner (Admin Reservasi tidak bisa kelola produk/layanan)
    Route::middleware(EnsureRole::class.':admin,owner')->group(function () {
        Route::get('/layanan', [AdminServiceController::class, 'index'])->name('layanan');
        Route::get('/produk', [AdminProductController::class, 'index'])->name('produk');
    });

    // Mutasi Layanan & Produk: hanya Admin Utama (Admin Reservasi & Owner tidak bisa tambah/edit/hapus)
    Route::middleware(EnsureRole::class.':admin')->group(function () {
        Route::post('/layanan', [AdminServiceController::class, 'store'])->name('layanan.simpan');
        Route::get('/layanan/{service}/edit', [AdminServiceController::class, 'edit'])->name('layanan.edit');
        Route::put('/layanan/{service}', [AdminServiceController::class, 'update'])->name('layanan.update');
        Route::patch('/layanan/{service}', [AdminServiceController::class, 'toggle'])->name('layanan.toggle');
        Route::delete('/layanan/{service}', [AdminServiceController::class, 'destroy'])->name('layanan.hapus');

        Route::post('/produk', [AdminProductController::class, 'store'])->name('produk.simpan');
        Route::get('/produk/{product}/edit', [AdminProductController::class, 'edit'])->name('produk.edit');
        Route::put('/produk/{product}', [AdminProductController::class, 'updateFull'])->name('produk.update.full');
        Route::patch('/produk/{product}', [AdminProductController::class, 'update'])->name('produk.update');
        Route::patch('/produk/{product}/status', [AdminProductController::class, 'toggle'])->name('produk.toggle');
        Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('produk.hapus');
    });
});