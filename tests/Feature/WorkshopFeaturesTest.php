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

        // Tanpa filter: tampil semua + ringkasan (2 hari ini, 2 menunggu, Rp150.000 masuk)
        $res = $this->actingAs($admin)->get(route('admin.reservasi'));
        $res->assertOk()
            ->assertSee('RSV-PAID-01')
            ->assertSee('RSV-UNPD-02')
            ->assertSee('RSV-EXPR-03')
            ->assertSee('Rp150.000')
            ->assertSee('1 transaksi lunas')
            ->assertSee('Lunas')
            ->assertSee('Belum dibayar')
            ->assertSee('Kedaluwarsa');

        // Filter Lunas
        $this->actingAs($admin)->get(route('admin.reservasi', ['pembayaran' => 'paid']))
            ->assertOk()
            ->assertSee($rPaid->kode)
            ->assertDontSee($rUnpaid->kode)
            ->assertDontSee($rExpired->kode);

        // Filter Kedaluwarsa
        $this->actingAs($admin)->get(route('admin.reservasi', ['pembayaran' => 'expired']))
            ->assertOk()
            ->assertSee($rExpired->kode)
            ->assertDontSee($rPaid->kode)
            ->assertDontSee($rUnpaid->kode);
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
}
