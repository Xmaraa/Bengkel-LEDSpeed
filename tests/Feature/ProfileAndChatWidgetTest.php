<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileAndChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_widget_whatsapp_tampil_di_halaman_publik(): void
    {
        config()->set('services.whatsapp.number', '6281234567890');
        config()->set('services.whatsapp.cs_name', 'CS LED Speed');

        Service::create(['nama' => 'Ganti Oli Rutin', 'kategori' => 'umum', 'harga' => 85000, 'is_active' => true]);
        Service::create(['nama' => 'Bore Up Harian', 'kategori' => 'spesial', 'harga' => 1850000, 'is_active' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('CS LED Speed')
            ->assertSee('Siap membantu')
            ->assertSee('Halo! Ada yang bisa kami bantu?')
            ->assertSee('Layanan khusus (Bore-up)')
            ->assertSee('data-wa-number="6281234567890"', false)
            ->assertSee('Bore Up Harian')
            ->assertSee('Ganti Oli Rutin');
    }

    public function test_halaman_layanan_punya_popup_detail_untuk_umum_dan_spesial(): void
    {
        $umum = Service::create([
            'nama' => 'Ganti Oli Harian',
            'kategori' => 'umum',
            'harga' => 85000,
            'deskripsi' => 'Ganti oli mesin standar pabrik.',
            'is_active' => true,
        ]);
        $spesial = Service::create([
            'nama' => 'Bore Up 150cc',
            'kategori' => 'spesial',
            'harga' => 2200000,
            'deskripsi' => 'Upgrade kapasitas mesin harian aman.',
            'is_active' => true,
        ]);

        $this->get(route('layanan'))
            ->assertOk()
            ->assertSee('data-ly-modal="ly-modal-'.$umum->id.'"', false)
            ->assertSee('id="ly-modal-'.$umum->id.'"', false)
            ->assertSee('data-ly-modal="ly-modal-'.$spesial->id.'"', false)
            ->assertSee('id="ly-modal-'.$spesial->id.'"', false)
            ->assertSee('Klik untuk detail')
            ->assertSee('Konsultasi WA');
    }

    public function test_tamu_tidak_bisa_akses_pengaturan_akun(): void
    {
        $this->get(route('akun.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_bisa_ganti_username_dan_login_dengan_username_baru(): void
    {
        $user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'role' => 'pelanggan',
        ]);

        User::create([
            'name' => 'Andi',
            'username' => 'andi_terpakai',
            'email' => 'andi@example.test',
            'phone' => '081299999999',
            'password' => 'password123',
            'role' => 'pelanggan',
        ]);

        // Halaman pengaturan akun dapat diakses
        $this->actingAs($user)
            ->get(route('akun.edit'))
            ->assertOk()
            ->assertSee('Ganti Username')
            ->assertSee('Ganti Password');

        // Username duplikat ditolak
        $this->actingAs($user)
            ->patch(route('akun.profil'), [
                'name' => 'Budi Santoso',
                'username' => 'andi_terpakai',
                'phone' => '081234567890',
            ])
            ->assertSessionHasErrors('username', null, 'profile');

        // Username dengan spasi/karakter ilegal ditolak
        $this->actingAs($user)
            ->patch(route('akun.profil'), [
                'name' => 'Budi Santoso',
                'username' => 'budi santoso!',
                'phone' => '081234567890',
            ])
            ->assertSessionHasErrors('username', null, 'profile');

        // Update username & nama valid -> sukses (otomatis huruf kecil)
        $this->actingAs($user)
            ->patch(route('akun.profil'), [
                'name' => 'Budi LED Speed',
                'username' => 'Budi.Motor99',
                'phone' => '081234567891',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('ok');

        $user->refresh();
        $this->assertSame('budi.motor99', $user->username);
        $this->assertSame('Budi LED Speed', $user->name);
        $this->assertSame('081234567891', $user->phone);

        // Logout lalu login kembali memakai username baru
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.proses'), [
            'email' => 'Budi.Motor99',
            'password' => 'password123',
        ])->assertRedirect(route('reservasi.create'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_pengguna_bisa_ganti_password_dengan_validasi_password_lama(): void
    {
        $user = User::create([
            'name' => 'Admin Bengkel',
            'email' => 'admin@example.test',
            'phone' => '081200000000',
            'password' => 'rahasia123',
            'role' => 'admin',
        ]);

        // Password saat ini salah -> ditolak
        $this->actingAs($user)
            ->patch(route('akun.password'), [
                'current_password' => 'salahbanget',
                'password' => 'barubanget123',
                'password_confirmation' => 'barubanget123',
            ])
            ->assertSessionHasErrors('current_password', null, 'password');

        // Konfirmasi tidak cocok -> ditolak
        $this->actingAs($user)
            ->patch(route('akun.password'), [
                'current_password' => 'rahasia123',
                'password' => 'barubanget123',
                'password_confirmation' => 'tidaksama123',
            ])
            ->assertSessionHasErrors('password', null, 'password');

        // Berhasil ganti password
        $this->actingAs($user)
            ->patch(route('akun.password'), [
                'current_password' => 'rahasia123',
                'password' => 'barubanget123',
                'password_confirmation' => 'barubanget123',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('ok');

        $this->assertTrue(Hash::check('barubanget123', $user->fresh()->password));
    }

    public function test_pengguna_google_bisa_atur_password_baru_tanpa_password_lama(): void
    {
        $googleUser = User::create([
            'name' => 'User Google',
            'email' => 'googleuser@example.test',
            'google_id' => 'gid-123456789',
            'phone' => '081234567899',
            'password' => 'random-password-tidak-diketahui',
            'role' => 'pelanggan',
        ]);

        $this->actingAs($googleUser)
            ->patch(route('akun.password'), [
                'current_password' => '',
                'password' => 'passwordBaru88',
                'password_confirmation' => 'passwordBaru88',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('ok');

        $this->assertTrue(Hash::check('passwordBaru88', $googleUser->fresh()->password));
    }

    public function test_chatbot_gemini_api_bekerja_aman_dan_fallback_saat_gagal(): void
    {
        config()->set('services.gemini.api_key', 'test-secret-gemini-key-999');
        config()->set('services.gemini.model', 'gemini-2.5-flash');

        Service::create(['nama' => 'Ganti Oli Mesin', 'kategori' => 'umum', 'harga' => 85000, 'is_active' => true]);

        // Pastikan API key tidak pernah bocor ke HTML halaman publik
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('test-secret-gemini-key-999')
            ->assertSee('Gemini AI');

        // Mock respons sukses dari Gemini API
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '**Halo!** Harga Ganti Oli Mesin mulai Rp85.000. Silakan booking di menu Reservasi.',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $this->postJson(route('chat.ask'), [
            'message' => 'Berapa harga ganti oli?',
            'history' => [
                ['role' => 'user', 'text' => 'Halo'],
                ['role' => 'model', 'text' => 'Halo! Ada yang bisa dibantu?'],
            ],
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'source' => 'gemini',
                'reply' => 'Halo! Harga Ganti Oli Mesin mulai Rp85.000. Silakan booking di menu Reservasi.',
            ])
            ->assertJsonStructure(['actions' => [['label', 'href', 'kind']]]);

        Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'test-secret-gemini-key-999'));

        // Validasi pesan kosong ditolak
        $this->postJson(route('chat.ask'), ['message' => ''])
            ->assertUnprocessable();

        // Jika API key kosong -> kembalikan sinyal fallback aman
        config()->set('services.gemini.api_key', '');
        $this->postJson(route('chat.ask'), ['message' => 'Halo'])
            ->assertOk()
            ->assertJson(['ok' => false, 'fallback' => true]);
    }
}
