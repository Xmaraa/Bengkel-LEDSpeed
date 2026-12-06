<?php

namespace Tests\Feature;

use App\Mail\ReservationStatusChanged;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class WorkshopFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role = 'pelanggan', ?string $email = null): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Bengkel' : 'Budi Santoso',
            'email' => $email ?? ($role.uniqid().'@example.test'),
            'phone' => '081234567890',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function buatReservasi(User $user, Service $service, array $override = []): Reservation
    {
        $vehicle = Vehicle::firstOrCreate(
            ['user_id' => $user->id, 'plat_nomor' => 'L 1234 AB'],
            ['jenis' => 'motor']
        );

        $tanggalKerja = now()->addDay();
        if ($tanggalKerja->isSunday()) {
            $tanggalKerja->addDay();
        }

        return Reservation::create(array_merge([
            'kode' => 'RSV-TEST-'.strtoupper(substr(uniqid(), -4)),
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'service_id' => $service->id,
            'tanggal' => $tanggalKerja->toDateString(),
            'jam' => '09:00',
            'status' => 'menunggu',
            'harga_saat_booking' => $service->harga,
            'payment_status' => 'unpaid',
            'total_amount' => $service->harga,
        ], $override));
    }

    public function test_admin_dashboard_ringkasan_dan_filter_status_pembayaran(): void
    {
        $admin = $this->buatUser('admin', 'admin@test.local');
        $pelanggan = $this->buatUser('pelanggan', 'budi@test.local');
        $service = Service::create(['nama' => 'Servis Rutin', 'harga' => 150000, 'is_active' => true]);

        $rPaid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-PAID-01',
            'tanggal' => today()->toDateString(),
            'status' => 'dikonfirmasi',
            'payment_status' => 'paid',
            'total_amount' => 150000,
            'paid_at' => now(),
        ]);

        $rUnpaid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-UNPD-02',
            'tanggal' => today()->toDateString(),
            'status' => 'menunggu',
            'payment_status' => 'unpaid',
            'total_amount' => 150000,
        ]);

        $rExpired = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-EXPR-03',
            'tanggal' => today()->addDays(2)->toDateString(),
            'status' => 'menunggu',
            'payment_status' => 'expired',
            'total_amount' => 150000,
        ]);

        // Panel admin hanya menampilkan reservasi lunas yang aktif (yang belum bayar/kedaluwarsa dipindah ke Riwayat Belum Dibayar)
        $res = $this->actingAs($admin)->get(route('admin.reservasi'));
        $res->assertOk()
            ->assertSee($rPaid->kode)
            ->assertDontSee($rUnpaid->kode)
            ->assertDontSee($rExpired->kode)
            ->assertSee('Rp150.000')
            ->assertSee('1 transaksi lunas')
            ->assertSee('Lunas')
            ->assertSee('Belum dibayar');

        // Tab Riwayat Belum Dibayar menampilkan bukti transaksi unpaid & expired
        $this->actingAs($admin)->get(route('riwayat', ['tab' => 'belum-bayar']))
            ->assertOk()
            ->assertSee($rUnpaid->kode)
            ->assertSee($rExpired->kode)
            ->assertDontSee($rPaid->kode)
            ->assertSee('Validasi Cash')
            ->assertSee('Kedaluwarsa');
    }

    public function test_bayar_ulang_saat_qr_kedaluwarsa_memakai_order_id_baru(): void
    {
        $pelanggan = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Tune Up', 'harga' => 180000, 'is_active' => true]);

        $r = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-EXP-1001',
            'midtrans_order_id' => 'RSV-EXP-1001',
            'payment_status' => 'expired',
            'snap_token' => null,
        ]);

        // Halaman riwayat menampilkan tombol Buat pembayaran baru
        $this->actingAs($pelanggan)->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Buat pembayaran baru');

        // Mock MidtransService untuk memastikan order_id baru berbeda dari order_id lama
        $capturedOrderId = null;
        $mock = Mockery::mock(MidtransService::class);
        $mock->shouldReceive('createQrisSnapToken')
            ->once()
            ->andReturnUsing(function (string $orderId, int $amount) use (&$capturedOrderId) {
                $capturedOrderId = $orderId;
                $this->assertSame(180000, $amount);

                return 'snap-token-baru-123';
            });
        $this->app->instance(MidtransService::class, $mock);

        $this->actingAs($pelanggan)
            ->post(route('riwayat.bayar', $r))
            ->assertRedirect();

        $r->refresh();
        $this->assertNotNull($capturedOrderId);
        $this->assertNotSame('RSV-EXP-1001', $capturedOrderId);
        $this->assertSame($capturedOrderId, $r->midtrans_order_id);
        $this->assertSame('snap-token-baru-123', $r->snap_token);
        $this->assertSame('unpaid', $r->payment_status);
    }

    public function test_nota_hanya_bisa_diakses_setelah_lunas_dan_memuat_detail_lengkap(): void
    {
        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan');
        $orangLain = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Ganti Oli', 'harga' => 85000, 'is_active' => true]);

        $unpaid = $this->buatReservasi($pelanggan, $service, ['payment_status' => 'unpaid']);
        $paid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-NOTA-88',
            'payment_status' => 'paid',
            'total_amount' => 85000,
            'paid_at' => Carbon::create(2026, 12, 4, 14, 30, 0, 'Asia/Jakarta'),
        ]);

        // Belum lunas -> redirect dengan pesan error
        $this->actingAs($pelanggan)->get(route('riwayat.nota', $unpaid))
            ->assertRedirect(route('riwayat'))
            ->assertSessionHas('error');

        // Pelanggan lain -> 403
        $this->actingAs($orangLain)->get(route('riwayat.nota', $paid))
            ->assertForbidden();

        // Pemilik -> 200 & menampilkan info nota + tombol cetak
        $this->actingAs($pelanggan)->get(route('riwayat.nota', $paid))
            ->assertOk()
            ->assertSee('RSV-NOTA-88')
            ->assertSee('Ganti Oli')
            ->assertSee('Rp85.000')
            ->assertSee('LUNAS')
            ->assertSee('Cetak nota');

        // Admin juga bisa membuka nota
        $this->actingAs($admin)->get(route('riwayat.nota', $paid))
            ->assertOk()
            ->assertSee('RSV-NOTA-88');
    }

    public function test_notifikasi_email_terkirim_saat_status_dikonfirmasi_ditolak_selesai(): void
    {
        Mail::fake();

        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan', 'pelanggan@example.test');
        $service = Service::create(['nama' => 'Servis Rem', 'harga' => 120000, 'is_active' => true]);
        $r = $this->buatReservasi($pelanggan, $service, ['status' => 'menunggu']);

        // Ubah ke dikonfirmasi -> kirim email
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.status', $r), ['status' => 'dikonfirmasi'])
            ->assertRedirect();
        Mail::assertSent(ReservationStatusChanged::class, fn ($m) => $m->hasTo('pelanggan@example.test') && $m->reservation->status === 'dikonfirmasi');

        // Ubah ke dikerjakan -> tidak kirim email
        Mail::fake();
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.status', $r), ['status' => 'dikerjakan'])
            ->assertRedirect();
        Mail::assertNothingSent();

        // Ubah ke selesai -> kirim email
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.status', $r), ['status' => 'selesai'])
            ->assertRedirect();
        Mail::assertSent(ReservationStatusChanged::class, fn ($m) => $m->hasTo('pelanggan@example.test') && $m->reservation->status === 'selesai');

        // Reservasi lain diubah ke ditolak -> kirim email
        Mail::fake();
        $r2 = $this->buatReservasi($pelanggan, $service, ['status' => 'menunggu']);
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.status', $r2), ['status' => 'ditolak'])
            ->assertRedirect();
        Mail::assertSent(ReservationStatusChanged::class, fn ($m) => $m->hasTo('pelanggan@example.test') && $m->reservation->status === 'ditolak');
    }

    public function test_ubah_jadwal_hanya_saat_menunggu_dan_mematuhi_kuota(): void
    {
        $pelanggan = $this->buatUser('pelanggan');
        $lain = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Servis Berkala', 'harga' => 250000, 'is_active' => true]);

        // Cari hari kerja berikutnya yang bukan Minggu
        $besok = now()->addDay();
        while ($besok->isSunday()) {
            $besok->addDay();
        }
        $lusa = $besok->copy()->addDay();
        while ($lusa->isSunday()) {
            $lusa->addDay();
        }
        $minggu = now()->next(Carbon::SUNDAY);

        $r = $this->buatReservasi($pelanggan, $service, [
            'tanggal' => $besok->toDateString(),
            'jam' => '09:00',
            'status' => 'menunggu',
        ]);

        // Endpoint slots dengan ?except={id} mengecualikan reservasi milik sendiri
        $slotsRes = $this->actingAs($pelanggan)
            ->getJson(route('reservasi.slots', ['tanggal' => $besok->toDateString(), 'except' => $r->id]));
        $slotsRes->assertOk();
        $slot09 = collect($slotsRes->json('slots'))->firstWhere('jam', '09:00');
        $this->assertSame(Reservation::KUOTA, $slot09['sisa']);

        // Isi penuh slot lusa jam 11:00 (2 reservasi aktif)
        $this->buatReservasi($lain, $service, ['tanggal' => $lusa->toDateString(), 'jam' => '11:00', 'status' => 'dikonfirmasi']);
        $this->buatReservasi($lain, $service, ['tanggal' => $lusa->toDateString(), 'jam' => '11:00', 'status' => 'menunggu']);

        // Pindah ke slot penuh -> gagal validasi
        $this->actingAs($pelanggan)
            ->patch(route('riwayat.jadwal.update', $r), [
                'tanggal' => $lusa->toDateString(),
                'jam' => '11:00',
            ])
            ->assertSessionHasErrors('jam');

        // Pindah ke hari Minggu -> gagal validasi
        $this->actingAs($pelanggan)
            ->patch(route('riwayat.jadwal.update', $r), [
                'tanggal' => $minggu->toDateString(),
                'jam' => '10:00',
            ])
            ->assertSessionHasErrors('tanggal');

        // Pindah ke slot tersedia -> berhasil
        $this->actingAs($pelanggan)
            ->patch(route('riwayat.jadwal.update', $r), [
                'tanggal' => $lusa->toDateString(),
                'jam' => '14:00',
            ])
            ->assertRedirect(route('riwayat'))
            ->assertSessionHas('ok');

        $r->refresh();
        $this->assertSame($lusa->toDateString(), $r->tanggal->toDateString());
        $this->assertSame('14:00', $r->jam);

        // Setelah dikonfirmasi, tidak boleh ubah jadwal lagi
        $r->update(['status' => 'dikonfirmasi']);
        $this->actingAs($pelanggan)
            ->get(route('riwayat.jadwal.edit', $r))
            ->assertRedirect(route('riwayat'))
            ->assertSessionHas('error');
    }

    public function test_ulasan_setelah_selesai_tampil_di_halaman_layanan(): void
    {
        $pelanggan = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Paket Ganti Oli', 'harga' => 95000, 'is_active' => true]);
        $r = $this->buatReservasi($pelanggan, $service, ['status' => 'selesai']);

        $this->actingAs($pelanggan)
            ->post(route('ulasan.simpan', $r), [
                'rating' => 5,
                'komentar' => 'Pelayanan cepat dan mekanik ramah!',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->get(route('layanan'))
            ->assertOk()
            ->assertSee('Paket Ganti Oli')
            ->assertSee('Pelayanan cepat dan mekanik ramah!')
            ->assertSee('5,0');
    }

    public function test_halaman_layanan_terbagi_umum_dan_spesial_serta_bisa_dikelola_admin(): void
    {
        $admin = $this->buatUser('admin');
        Service::create(['nama' => 'Ganti Oli Rutin', 'kategori' => 'umum', 'harga' => 85000, 'is_active' => true]);
        Service::create(['nama' => 'Bore Up Harian', 'kategori' => 'spesial', 'harga' => 1850000, 'is_active' => true]);

        $this->get(route('layanan'))
            ->assertOk()
            ->assertSee('Layanan Umum')
            ->assertSee('Layanan Spesial')
            ->assertSee('Ganti Oli Rutin')
            ->assertSee('Bore Up Harian');

        $this->actingAs($admin)
            ->post(route('admin.layanan.simpan'), [
                'nama' => 'Porting Polish',
                'kategori' => 'spesial',
                'harga' => 650000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('services', [
            'nama' => 'Porting Polish',
            'kategori' => 'spesial',
            'harga' => 650000,
        ]);
    }

    public function test_ulasan_dengan_foto_bukti_dan_balasan_admin_tampil_di_halaman_ulasan(): void
    {
        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Tune up', 'kategori' => 'spesial', 'harga' => 180000, 'is_active' => true]);
        $r = $this->buatReservasi($pelanggan, $service, ['status' => 'selesai']);

        $foto = UploadedFile::fake()->image('bukti-servis.jpg', 400, 300);

        // Pelanggan mengirim rating, komentar, dan foto bukti dari halaman /ulasan
        $this->actingAs($pelanggan)
            ->post(route('ulasan.kirim'), [
                'reservation_id' => $r->id,
                'rating' => 5,
                'komentar' => 'Tarikan motor jadi jauh lebih enteng!',
                'foto' => $foto,
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $review = Review::where('reservation_id', $r->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertNotNull($review->foto);
        $this->assertFileExists(public_path($review->foto));

        // Admin membalas komentar pelanggan
        $this->actingAs($admin)
            ->patch(route('admin.ulasan.balas', $review), [
                'balasan_admin' => 'Terima kasih sudah servis di LED Speed #9thGarage!',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        // Halaman publik /ulasan menampilkan komentar, foto bukti, dan balasan admin
        $this->get(route('ulasan'))
            ->assertOk()
            ->assertSee('Tarikan motor jadi jauh lebih enteng!')
            ->assertSee($review->foto)
            ->assertSee('Terima kasih sudah servis di LED Speed #9thGarage!');

        // Hapus file uji agar folder uploads tetap bersih
        @unlink(public_path($review->foto));
    }

    public function test_admin_bayar_cash_dan_batas_maksimal_3x_ubah_jadwal(): void
    {
        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan');
        $service = Service::create(['nama' => 'Servis Berkala', 'harga' => 250000, 'is_active' => true]);

        // Cek peringatan tampil di halaman /reservasi
        $this->actingAs($pelanggan)
            ->get(route('reservasi.create'))
            ->assertOk()
            ->assertSee('Perhatian sebelum reservasi')
            ->assertSee('maksimal')
            ->assertSee('3 kali');

        $hariKerja = now()->addDay();
        while ($hariKerja->isSunday()) {
            $hariKerja->addDay();
        }

        $r = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-CASH-01',
            'tanggal' => $hariKerja->toDateString(),
            'jam' => '08:00',
            'status' => 'menunggu',
            'payment_status' => 'unpaid',
            'snap_token' => 'tok-lama',
        ]);

        // Admin menandai pembayaran Cash
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.cash', $r))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $r->refresh();
        $this->assertSame('paid', $r->payment_status);
        $this->assertSame('cash', $r->payment_method);
        $this->assertNotNull($r->paid_at);
        $this->assertNull($r->snap_token);

        // Nota menampilkan metode Cash / Tunai
        $this->actingAs($pelanggan)
            ->get(route('riwayat.nota', $r))
            ->assertOk()
            ->assertSee('Cash / Tunai (di Bengkel)');

        // Ganti sesi sama persis tidak mengurangi kuota ubah jadwal
        $this->actingAs($pelanggan)
            ->patch(route('riwayat.jadwal.update', $r), [
                'tanggal' => $hariKerja->toDateString(),
                'jam' => '08:00',
            ])
            ->assertSessionHasErrors('jam');
        $this->assertSame(0, $r->fresh()->reschedule_count);

        // Ubah jadwal 3 kali berturut-turut -> berhasil semua
        foreach (['09:00', '10:00', '11:00'] as $idx => $jamBaru) {
            $this->actingAs($pelanggan)
                ->patch(route('riwayat.jadwal.update', $r), [
                    'tanggal' => $hariKerja->toDateString(),
                    'jam' => $jamBaru,
                ])
                ->assertRedirect(route('riwayat'))
                ->assertSessionHas('ok');
            $this->assertSame($idx + 1, $r->fresh()->reschedule_count);
        }

        // Percobaan ke-4 ditolak (baik GET form maupun PATCH)
        $this->actingAs($pelanggan)
            ->get(route('riwayat.jadwal.edit', $r))
            ->assertRedirect(route('riwayat'))
            ->assertSessionHas('error');

        $this->actingAs($pelanggan)
            ->patch(route('riwayat.jadwal.update', $r), [
                'tanggal' => $hariKerja->toDateString(),
                'jam' => '13:00',
            ])
            ->assertRedirect(route('riwayat'))
            ->assertSessionHas('error');

        $this->assertSame('11:00', $r->fresh()->jam);
        $this->assertSame(3, $r->fresh()->reschedule_count);
    }

    public function test_konfirmasi_pesanan_dan_halaman_nota_pembayaran_qris(): void
    {
        $pelanggan = $this->buatUser('pelanggan', 'qris-user@example.test');
        $orangLain = $this->buatUser('pelanggan', 'other-user@example.test');
        $service = Service::create([
            'nama' => 'Tune Up Injeksi',
            'kategori' => 'spesial',
            'harga' => 175000,
            'is_active' => true,
        ]);

        // Halaman /reservasi memiliki modal konfirmasi pesanan sebelum lanjut bayar
        $this->actingAs($pelanggan)
            ->get(route('reservasi.create'))
            ->assertOk()
            ->assertSee('id="rsvConfirmModal"', false)
            ->assertSee('Buat Reservasi')
            ->assertSee('Pesan Sekarang!');

        // Mock Midtrans Snap token saat buat reservasi baru
        $mock = Mockery::mock(MidtransService::class);
        $mock->shouldReceive('createQrisSnapToken')
            ->once()
            ->andReturn('snap-token-nota-999');
        $this->app->instance(MidtransService::class, $mock);

        $hariKerja = now()->addDay();
        while ($hariKerja->isSunday()) {
            $hariKerja->addDay();
        }

        // Submit reservasi langsung mengarahkan ke halaman nota pembayaran QRIS
        $storeRes = $this->actingAs($pelanggan)->post(route('reservasi.store'), [
            'jenis' => 'motor',
            'plat' => 'L 9988 XY',
            'service_id' => $service->id,
            'tanggal' => $hariKerja->toDateString(),
            'jam' => '10:00',
            'keluhan' => 'Tarikan agak berat',
        ]);

        $r = Reservation::where('user_id', $pelanggan->id)->latest('id')->firstOrFail();
        $storeRes->assertRedirect(route('riwayat.pembayaran', $r));

        // Halaman riwayat mengarahkan tombol Bayar QRIS ke halaman nota pembayaran
        $this->actingAs($pelanggan)
            ->get(route('riwayat'))
            ->assertOk()
            ->assertSee(route('riwayat.pembayaran', $r), false)
            ->assertSee('Bayar QRIS');

        // Pelanggan lain tidak boleh membuka halaman pembayaran milik orang lain
        $this->actingAs($orangLain)
            ->get(route('riwayat.pembayaran', $r))
            ->assertForbidden();

        // Halaman nota pembayaran menampilkan detail lengkap + area embed QRIS
        $this->actingAs($pelanggan)
            ->get(route('riwayat.pembayaran', $r))
            ->assertOk()
            ->assertSee($r->kode)
            ->assertSee('Tune Up Injeksi')
            ->assertSee('L 9988 XY')
            ->assertSee('Rp175.000')
            ->assertSee('BELUM DIBAYAR')
            ->assertSee('Rincian Pembayaran')
            ->assertSee('Instruksi Pembayaran')
            ->assertSee('data-snap-token="snap-token-nota-999"', false)
            ->assertSee('Cek Status Pembayaran');

        // Setelah lunas, halaman pembayaran menampilkan status LUNAS dan tautan nota cetak
        $r->update([
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);

        $this->actingAs($pelanggan)
            ->get(route('riwayat.pembayaran', $r))
            ->assertOk()
            ->assertSee('LUNAS')
            ->assertSee('Pembayaran Lunas')
            ->assertSee(route('riwayat.nota', $r), false);
    }

    public function test_admin_menampilkan_total_pendapatan_cash_dan_qris_serta_filter_metode(): void
    {
        $admin = $this->buatUser('admin', 'admin-rev@test.local');
        $pelanggan = $this->buatUser('pelanggan', 'pelanggan-rev@test.local');
        $serviceA = Service::create(['nama' => 'Servis Ringan', 'harga' => 100000, 'is_active' => true]);
        $serviceB = Service::create(['nama' => 'Tune Up Pro', 'harga' => 250000, 'is_active' => true]);

        // Lunas via Cash
        $rCash = $this->buatReservasi($pelanggan, $serviceB, [
            'kode' => 'RSV-CASH-101',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 250000,
            'paid_at' => now(),
        ]);

        // Lunas via QRIS eksplisit
        $rQris = $this->buatReservasi($pelanggan, $serviceA, [
            'kode' => 'RSV-QRIS-102',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'total_amount' => 100000,
            'paid_at' => now(),
        ]);

        // Lunas data lama (payment_method null) -> dihitung QRIS
        $rQrisLama = $this->buatReservasi($pelanggan, $serviceA, [
            'kode' => 'RSV-QRIS-103',
            'payment_status' => 'paid',
            'payment_method' => null,
            'total_amount' => 125000,
            'paid_at' => now(),
        ]);

        // Belum dibayar & kedaluwarsa -> tidak masuk pendapatan
        $rUnpaid = $this->buatReservasi($pelanggan, $serviceB, [
            'kode' => 'RSV-UNPD-104',
            'payment_status' => 'unpaid',
            'total_amount' => 250000,
        ]);

        // Total pendapatan = 250.000 + 100.000 + 125.000 = Rp475.000 (3 transaksi lunas)
        // Cash = Rp250.000 (1 transaksi), QRIS = Rp225.000 (2 transaksi)
        // Transaksi belum bayar (RSV-UNPD-104) tidak tampil di Panel Admin
        $this->actingAs($admin)
            ->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('Total pendapatan')
            ->assertSee('Rp475.000')
            ->assertSee('3 transaksi lunas')
            ->assertSee('Pendapatan Cash / Tunai')
            ->assertSee('Rp250.000')
            ->assertSee('1 transaksi lunas via Cash')
            ->assertSee('Pendapatan QRIS')
            ->assertSee('Rp225.000')
            ->assertSee('2 transaksi lunas via QRIS')
            ->assertSee('Pembayaran Cash / Tunai')
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Cash / Tunai (1)')
            ->assertSee('QRIS (2)')
            ->assertDontSee($rUnpaid->kode);

        // Filter metode Cash hanya menampilkan transaksi Cash lunas
        $this->actingAs($admin)
            ->get(route('admin.reservasi', ['metode' => 'cash']))
            ->assertOk()
            ->assertSee($rCash->kode)
            ->assertDontSee($rQris->kode)
            ->assertDontSee($rQrisLama->kode)
            ->assertDontSee($rUnpaid->kode);

        // Filter metode QRIS hanya menampilkan transaksi QRIS lunas
        $this->actingAs($admin)
            ->get(route('admin.reservasi', ['metode' => 'qris']))
            ->assertOk()
            ->assertSee($rQris->kode)
            ->assertSee($rQrisLama->kode)
            ->assertDontSee($rCash->kode)
            ->assertDontSee($rUnpaid->kode);
    }

    public function test_reservasi_selesai_pindah_dari_panel_admin_ke_riwayat_dan_tidak_bisa_bayar_qris(): void
    {
        $admin = $this->buatUser('admin', 'admin-done@test.local');
        $pelanggan = $this->buatUser('pelanggan', 'pelanggan-done@test.local');
        $service = Service::create(['nama' => 'Ganti Oli', 'harga' => 90000, 'is_active' => true]);

        $rAktifLunas = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-AKTIF-01',
            'status' => 'dikonfirmasi',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'total_amount' => 90000,
            'paid_at' => now(),
        ]);

        $rSelesaiLunas = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-DONE-PAID',
            'status' => 'selesai',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 90000,
            'paid_at' => now(),
        ]);

        $rSelesaiUnpaid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-DONE-UNPD',
            'status' => 'selesai',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => 90000,
        ]);

        // Panel admin hanya menampilkan reservasi aktif yang sudah lunas (tidak tampil selesai maupun belum bayar)
        $this->actingAs($admin)
            ->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee($rAktifLunas->kode)
            ->assertDontSee($rSelesaiLunas->kode)
            ->assertDontSee($rSelesaiUnpaid->kode)
            ->assertSee('Rp180.000');

        // Tab Riwayat Selesai hanya menampilkan yang selesai & sudah lunas (yang belum bayar tidak tercampur)
        $this->actingAs($admin)
            ->get(route('riwayat', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Riwayat reservasi selesai')
            ->assertSee($rSelesaiLunas->kode)
            ->assertDontSee($rSelesaiUnpaid->kode)
            ->assertDontSee('Bayar QRIS');

        // Tab Riwayat Belum Dibayar menyimpan bukti transaksi belum bayar (mis. kasir teledor lupa validasi cash)
        $this->actingAs($admin)
            ->get(route('riwayat', ['tab' => 'belum-bayar']))
            ->assertOk()
            ->assertSee($rSelesaiUnpaid->kode)
            ->assertDontSee($rSelesaiLunas->kode)
            ->assertSee('Validasi Cash')
            ->assertDontSee('Bayar QRIS');

        // Setelah divalidasi Cash oleh admin, data berpindah dari Belum Dibayar ke Riwayat Selesai & Lunas
        $this->actingAs($admin)
            ->patch(route('admin.reservasi.cash', $rSelesaiUnpaid))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->actingAs($admin)
            ->get(route('riwayat', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee($rSelesaiUnpaid->kode);

        $this->actingAs($admin)
            ->get(route('riwayat', ['tab' => 'belum-bayar']))
            ->assertOk()
            ->assertDontSee($rSelesaiUnpaid->kode);
    }

    public function test_pilihan_metode_cash_saat_reservasi_dan_akses_pembayaran_admin(): void
    {
        $admin = $this->buatUser('admin', 'admin-pay@test.local');
        $pelanggan = $this->buatUser('pelanggan', 'pelanggan-pay@test.local');
        $service = Service::create(['nama' => 'Servis CVT', 'harga' => 120000, 'is_active' => true]);

        $hariKerja = now()->addDay();
        while ($hariKerja->isSunday()) {
            $hariKerja->addDay();
        }

        // Form reservasi menampilkan pilihan QRIS & Cash / Tunai khusus untuk admin
        $this->actingAs($admin)
            ->get(route('reservasi.create'))
            ->assertOk()
            ->assertSee('Metode pembayaran')
            ->assertSee('data-metode="cash"', false)
            ->assertSee('Cash / Tunai')
            ->assertSee(route('riwayat'), false); // Menu Riwayat kini tampil juga untuk admin

        // Pelanggan tidak memiliki tombol pilih Cash dan melihat informasi bayar Cash hanya lewat admin/di bengkel
        $this->actingAs($pelanggan)
            ->get(route('reservasi.create'))
            ->assertOk()
            ->assertDontSee('data-metode="cash"', false)
            ->assertSee('hanya bisa dilakukan melalui')
            ->assertSee('admin / langsung di bengkel');

        // Jika pelanggan memaksa kirim payment_method=cash via POST, backend tetap memproses sebagai QRIS
        $mock = Mockery::mock(MidtransService::class);
        $mock->shouldReceive('createQrisSnapToken')->once()->andReturn('snap-paksa-qris');
        $this->app->instance(MidtransService::class, $mock);

        $this->actingAs($pelanggan)->post(route('reservasi.store'), [
            'jenis' => 'motor',
            'plat' => 'L 7777 BB',
            'service_id' => $service->id,
            'tanggal' => $hariKerja->toDateString(),
            'jam' => '13:00',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $rPelangganPaksa = Reservation::where('user_id', $pelanggan->id)->latest('id')->firstOrFail();
        $this->assertSame('qris', $rPelangganPaksa->payment_method);
        $this->assertSame('snap-paksa-qris', $rPelangganPaksa->snap_token);

        // Admin membuat reservasi dengan metode Cash (tanpa perlu memanggil Midtrans)
        $resStore = $this->actingAs($admin)->post(route('reservasi.store'), [
            'jenis' => 'motor',
            'plat' => 'L 5555 AA',
            'service_id' => $service->id,
            'tanggal' => $hariKerja->toDateString(),
            'jam' => '11:00',
            'payment_method' => 'cash',
        ]);

        $rCash = Reservation::where('user_id', $admin->id)->latest('id')->firstOrFail();
        $resStore->assertRedirect(route('riwayat.pembayaran', $rCash));
        $this->assertSame('cash', $rCash->payment_method);
        $this->assertSame('unpaid', $rCash->payment_status);
        $this->assertNull($rCash->snap_token);

        // Halaman pembayaran menampilkan info Cash & tombol Tandai Lunas (Cash / Tunai) khusus admin
        $this->actingAs($admin)
            ->get(route('riwayat.pembayaran', $rCash))
            ->assertOk()
            ->assertSee('CASH / TUNAI (DI BENGKEL)')
            ->assertSee('Tandai Lunas (Cash / Tunai)')
            ->assertSee('Bayar via QRIS saja')
            ->assertSee(route('admin.reservasi'), false);

        // Reservasi belum dibayar tidak tampil di Panel Admin, tetapi tersimpan sebagai bukti di Riwayat -> Belum Dibayar
        $rPelanggan = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-PLG-UNPD',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'snap_token' => 'snap-plg-123',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reservasi'))
            ->assertOk()
            ->assertDontSee($rCash->kode)
            ->assertDontSee($rPelanggan->kode);

        $this->actingAs($admin)
            ->get(route('riwayat', ['tab' => 'belum-bayar']))
            ->assertOk()
            ->assertSee($rCash->kode)
            ->assertSee($rPelanggan->kode)
            ->assertSee(route('riwayat.pembayaran', $rCash), false)
            ->assertSee(route('riwayat.pembayaran', $rPelanggan), false)
            ->assertSee('Bayar QRIS')
            ->assertSee('Validasi Cash');

        // Admin bisa membuka halaman pembayaran milik pelanggan dan melihat tombol Tandai Lunas (Cash / Tunai)
        $this->actingAs($admin)
            ->get(route('riwayat.pembayaran', $rPelanggan))
            ->assertOk()
            ->assertSee('RSV-PLG-UNPD')
            ->assertSee('Tandai Lunas (Cash / Tunai)');
    }

    public function test_admin_bisa_tambah_dan_edit_deskripsi_produk_dan_layanan(): void
    {
        $admin = $this->buatUser('admin', 'admin-desc@test.local');

        // 1. Tambah produk dengan deskripsi
        $this->actingAs($admin)
            ->post(route('admin.produk.simpan'), [
                'kategori' => 'oli',
                'merek' => 'Motul',
                'nama' => 'Scooter Power LE',
                'spesifikasi' => '5W-40 0.8L',
                'deskripsi' => 'Oli full synthetic khusus skutik harian dan touring.',
                'harga' => 115000,
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $produk = \App\Models\Product::where('nama', 'Scooter Power LE')->firstOrFail();
        $this->assertSame('Oli full synthetic khusus skutik harian dan touring.', $produk->deskripsi);

        // Edit deskripsi produk
        $this->actingAs($admin)
            ->get(route('admin.produk.edit', $produk))
            ->assertOk()
            ->assertSee('Deskripsi produk')
            ->assertSee('Oli full synthetic khusus skutik harian dan touring.');

        $this->actingAs($admin)
            ->put(route('admin.produk.update.full', $produk), [
                'kategori' => 'oli',
                'merek' => 'Motul',
                'nama' => 'Scooter Power LE',
                'spesifikasi' => '5W-40 0.8L',
                'deskripsi' => 'Formula terbaru melindungi mesin skutik di suhu tinggi.',
                'harga' => 120000,
            ])
            ->assertRedirect(route('admin.produk'))
            ->assertSessionHas('ok');

        $this->assertSame('Formula terbaru melindungi mesin skutik di suhu tinggi.', $produk->fresh()->deskripsi);

        // Tampil di halaman katalog produk publik
        $this->get(route('produk'))
            ->assertOk()
            ->assertSee('Formula terbaru melindungi mesin skutik di suhu tinggi.');

        // 2. Tambah layanan dengan deskripsi
        $this->actingAs($admin)
            ->post(route('admin.layanan.simpan'), [
                'nama' => 'Servis Injeksi Lengkap',
                'kategori' => 'spesial',
                'harga' => 195000,
                'deskripsi' => 'Pembersihan throttle body, injector cleaner, dan reset ECU.',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $layanan = Service::where('nama', 'Servis Injeksi Lengkap')->firstOrFail();
        $this->assertSame('Pembersihan throttle body, injector cleaner, dan reset ECU.', $layanan->deskripsi);

        // Edit deskripsi layanan
        $this->actingAs($admin)
            ->get(route('admin.layanan.edit', $layanan))
            ->assertOk()
            ->assertSee('Deskripsi layanan')
            ->assertSee('Pembersihan throttle body, injector cleaner, dan reset ECU.');

        $this->actingAs($admin)
            ->put(route('admin.layanan.update', $layanan), [
                'nama' => 'Servis Injeksi Lengkap',
                'kategori' => 'spesial',
                'harga' => 210000,
                'deskripsi' => 'Pembersihan menyeluruh sistem injeksi beserta cek tekanan fuel pump.',
            ])
            ->assertRedirect(route('admin.layanan'))
            ->assertSessionHas('ok');

        $this->assertSame('Pembersihan menyeluruh sistem injeksi beserta cek tekanan fuel pump.', $layanan->fresh()->deskripsi);

        // Tampil di halaman layanan publik
        $this->get(route('layanan'))
            ->assertOk()
            ->assertSee('Pembersihan menyeluruh sistem injeksi beserta cek tekanan fuel pump.');
    }

    public function test_hak_akses_admin_utama_admin_reservasi_dan_owner(): void
    {
        $adminUtama = $this->buatUser(User::ROLE_ADMIN, 'utama@test.local');
        $adminReservasi = $this->buatUser(User::ROLE_ADMIN_RESERVASI, 'admres@test.local');
        $owner = $this->buatUser(User::ROLE_OWNER, 'owner@test.local');
        $pelanggan = $this->buatUser(User::ROLE_PELANGGAN, 'plg@test.local');

        $service = Service::create(['nama' => 'Ganti Oli', 'kategori' => 'umum', 'harga' => 85000, 'is_active' => true]);
        $product = \App\Models\Product::create([
            'kategori' => 'oli',
            'merek' => 'Motul',
            'nama' => 'Matic 10W-30',
            'harga' => 95000,
            'is_active' => true,
        ]);

        $rUnpaid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-ROLE-01',
            'status' => 'menunggu',
            'payment_status' => 'unpaid',
            'total_amount' => 85000,
        ]);
        $rPaid = $this->buatReservasi($pelanggan, $service, [
            'kode' => 'RSV-ROLE-02',
            'status' => 'dikonfirmasi',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 85000,
            'paid_at' => now(),
        ]);

        // --- 1. Admin Utama: akses keseluruhan (termasuk produk & layanan) ---
        $this->actingAs($adminUtama)->get(route('admin.produk'))->assertOk()->assertSee('Tambah produk');
        $this->actingAs($adminUtama)->get(route('admin.layanan'))->assertOk()->assertSee('Tambah layanan');
        $this->actingAs($adminUtama)->get(route('admin.produk.edit', $product))->assertOk();

        // --- 2. Admin Reservasi: bisa reservasi (Cash/QRIS) & edit di Panel Admin, TIDAK bisa kelola produk/layanan ---
        $this->actingAs($adminReservasi)
            ->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('Admin Reservasi')
            ->assertSee($rPaid->kode)
            ->assertDontSee(route('admin.produk'), false);

        $this->actingAs($adminReservasi)
            ->get(route('reservasi.create'))
            ->assertOk()
            ->assertSee('data-metode="cash"', false);

        $this->actingAs($adminReservasi)
            ->patch(route('admin.reservasi.cash', $rUnpaid))
            ->assertRedirect()
            ->assertSessionHas('ok');
        $this->assertSame('paid', $rUnpaid->fresh()->payment_status);

        $this->actingAs($adminReservasi)
            ->patch(route('admin.reservasi.status', $rPaid), ['status' => 'dikerjakan'])
            ->assertRedirect();
        $this->assertSame('dikerjakan', $rPaid->fresh()->status);

        // Admin Reservasi ditolak (403) pada semua rute produk & layanan admin
        $this->actingAs($adminReservasi)->get(route('admin.produk'))->assertForbidden();
        $this->actingAs($adminReservasi)->post(route('admin.produk.simpan'), [
            'kategori' => 'oli', 'merek' => 'Shell', 'nama' => 'AX7', 'harga' => 75000,
        ])->assertForbidden();
        $this->actingAs($adminReservasi)->get(route('admin.produk.edit', $product))->assertForbidden();
        $this->actingAs($adminReservasi)->put(route('admin.produk.update.full', $product), [
            'kategori' => 'oli', 'merek' => 'Motul', 'nama' => 'Edited', 'harga' => 99000,
        ])->assertForbidden();
        $this->actingAs($adminReservasi)->get(route('admin.layanan'))->assertForbidden();

        // --- 3. Owner: HANYA LIHAT semua halaman admin, ditolak (403) untuk semua aksi ubah/tambah/hapus/reservasi ---
        $this->actingAs($owner)
            ->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('Monitoring Owner')
            ->assertSee('Mode Owner (Hanya Lihat)')
            ->assertSee($rPaid->kode)
            ->assertDontSee('name="status"', false);

        $this->actingAs($owner)
            ->get(route('admin.produk'))
            ->assertOk()
            ->assertSee('Mode Owner · Hanya Lihat')
            ->assertSee('Matic 10W-30')
            ->assertDontSee('Tambah produk');

        $this->actingAs($owner)
            ->get(route('admin.layanan'))
            ->assertOk()
            ->assertSee('Mode Owner · Hanya Lihat')
            ->assertSee('Ganti Oli')
            ->assertDontSee('Tambah layanan');

        $this->actingAs($owner)
            ->get(route('admin.ulasan'))
            ->assertOk()
            ->assertSee('Mode Owner · Hanya Lihat')
            ->assertDontSee('Balas komentar');

        $this->actingAs($owner)
            ->get(route('riwayat', ['tab' => 'belum-bayar']))
            ->assertOk()
            ->assertDontSee('Validasi Cash');

        $this->actingAs($owner)->get(route('riwayat.nota', $rPaid))->assertOk();

        // Semua aksi tulis & buat reservasi oleh Owner -> 403
        $this->actingAs($owner)->get(route('reservasi.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('reservasi.store'), [])->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.reservasi.status', $rPaid), ['status' => 'selesai'])->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.reservasi.cash', $rPaid))->assertForbidden();
        $this->actingAs($owner)->delete(route('admin.reservasi.hapus', $rPaid))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.produk.simpan'), [
            'kategori' => 'oli', 'merek' => 'X', 'nama' => 'Y', 'harga' => 10000,
        ])->assertForbidden();
        $this->actingAs($owner)->post(route('admin.layanan.simpan'), [
            'nama' => 'X', 'kategori' => 'umum', 'harga' => 10000,
        ])->assertForbidden();
    }

    public function test_tamu_membuka_reservasi_melihat_peringatan_login_dan_kembali_setelah_masuk(): void
    {
        $service = Service::create(['nama' => 'Tune Up Harian', 'kategori' => 'umum', 'harga' => 150000, 'is_active' => true]);
        $pelanggan = $this->buatUser('pelanggan', 'tamu-rsv@example.test');

        $url = route('reservasi.create', ['service' => $service->id]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Peringatan · Login Diperlukan')
            ->assertSee('Silakan masuk akun terlebih dahulu')
            ->assertSee('Masuk ke Halaman Login')
            ->assertSee(route('login'), false)
            ->assertSee('Tune Up Harian')
            ->assertDontSee('Kirim reservasi');

        $this->post(route('login.proses'), [
            'email' => $pelanggan->email,
            'password' => 'password123',
        ])->assertRedirect($url);
    }

    public function test_konsistensi_navbar_untuk_keempat_aktor(): void
    {
        $pelanggan = $this->buatUser(User::ROLE_PELANGGAN, 'nav-plg@test.local');
        $adminUtama = $this->buatUser(User::ROLE_ADMIN, 'nav-adm@test.local');
        $adminRes = $this->buatUser(User::ROLE_ADMIN_RESERVASI, 'nav-admres@test.local');
        $owner = $this->buatUser(User::ROLE_OWNER, 'nav-own@test.local');

        // 1. Pelanggan: ada menu Produk di navbar utama, tanpa ikon keranjang duplikat
        $this->actingAs($pelanggan)->get(route('home'))
            ->assertOk()
            ->assertSee('>Produk</a>', false)
            ->assertSee('>Reservasi</a>', false)
            ->assertSee('>Riwayat</a>', false)
            ->assertDontSee('Katalog Produk Publik')
            ->assertDontSee('Panel Admin');

        // 2. Admin Utama: Panel Admin, Kelola Layanan, Kelola Produk, Reservasi, Riwayat, tanpa duplikasi Layanan publik di dnav
        $this->actingAs($adminUtama)->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('>Panel Admin</a>', false)
            ->assertSee('>Kelola Layanan</a>', false)
            ->assertSee('>Kelola Produk</a>', false)
            ->assertSee('>Reservasi</a>', false)
            ->assertSee('Katalog Produk Publik');

        // 3. Admin Reservasi: Panel Admin, Reservasi, Riwayat, Ulasan; tanpa Kelola Layanan/Produk
        $this->actingAs($adminRes)->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('>Panel Admin</a>', false)
            ->assertSee('>Reservasi</a>', false)
            ->assertSee('>Riwayat</a>', false)
            ->assertDontSee('Kelola Layanan')
            ->assertDontSee('Kelola Produk');

        // 4. Owner: Panel Owner, Data Layanan, Data Produk, Riwayat; tanpa tautan Reservasi di navbar maupun footer
        $this->actingAs($owner)->get(route('admin.reservasi'))
            ->assertOk()
            ->assertSee('>Panel Owner</a>', false)
            ->assertSee('>Data Layanan</a>', false)
            ->assertSee('>Data Produk</a>', false)
            ->assertSee('>Riwayat</a>', false)
            ->assertDontSee('>Reservasi</a>', false);
    }

    public function test_beranda_menampilkan_rekomendasi_berdasarkan_rating_dan_popularitas(): void
    {
        $pelanggan = $this->buatUser(User::ROLE_PELANGGAN, 'rec-plg@test.local');

        $svcBiasa = Service::create(['nama' => 'Layanan Biasa', 'kategori' => 'umum', 'harga' => 50000, 'is_active' => true]);
        $svcTopRating = Service::create(['nama' => 'Upgrade CVT Juara', 'kategori' => 'spesial', 'harga' => 450000, 'is_active' => true]);
        $svcPopuler = Service::create(['nama' => 'Ganti Oli Favorit', 'kategori' => 'umum', 'harga' => 85000, 'is_active' => true]);

        // Beri rating 5 pada Upgrade CVT Juara
        $r1 = $this->buatReservasi($pelanggan, $svcTopRating, ['status' => 'selesai', 'payment_status' => 'paid']);
        Review::create([
            'reservation_id' => $r1->id,
            'user_id' => $pelanggan->id,
            'service_id' => $svcTopRating->id,
            'rating' => 5,
            'komentar' => 'Tarikan jadi super enteng!',
            'is_visible' => true,
        ]);

        // Beri 2 booking pada Ganti Oli Favorit
        $this->buatReservasi($pelanggan, $svcPopuler, ['status' => 'selesai', 'payment_status' => 'paid', 'jam' => '09:00']);
        $this->buatReservasi($pelanggan, $svcPopuler, ['status' => 'dikonfirmasi', 'payment_status' => 'paid', 'jam' => '10:00']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="rekomendasi"', false)
            ->assertSee('Layanan terpopuler')
            ->assertSee('Upgrade CVT Juara')
            ->assertSee('Rating Tertinggi')
            ->assertSee('Ganti Oli Favorit')
            ->assertSee('2× dibooking');
    }
}
