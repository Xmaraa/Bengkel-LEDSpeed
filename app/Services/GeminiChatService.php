<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiChatService
{
    /**
     * Kirim pesan pengguna beserta konteks bengkel asli ke Google Gemini API.
     * Mengembalikan teks balasan atau null bila API key kosong / terjadi kegagalan.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     */
    public function ask(string $message, array $history = []): ?string
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            return null;
        }

        $configuredModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $models = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-3.5-flash-lite',
            'gemini-2.5-flash',
        ])));

        $contents = [];
        foreach (array_slice($history, -6) as $turn) {
            $role = ($turn['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => mb_substr($text, 0, 600)]],
                ];
            }
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->buildSystemPrompt()]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 450,
            ],
        ];

        foreach ($models as $model) {
            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $payload);

                if ($response->successful()) {
                    $parts = data_get($response->json(), 'candidates.0.content.parts', []);
                    $chunks = [];
                    foreach (is_array($parts) ? $parts : [] as $part) {
                        if (! empty($part['thought'])) {
                            continue;
                        }
                        if (isset($part['text']) && is_string($part['text'])) {
                            $chunks[] = $part['text'];
                        }
                    }
                    $reply = trim(implode("\n", $chunks));
                    if ($reply !== '') {
                        return $this->cleanText($reply);
                    }
                }

                // Jika model tidak ditemukan (404), lanjut coba model cadangan berikutnya
                if ($response->status() === 404) {
                    continue;
                }

                Log::warning('Gemini API request failed', [
                    'model' => $model,
                    'status' => $response->status(),
                ]);

                return null;
            } catch (\Throwable $e) {
                Log::warning('Gemini API exception', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);

                return null;
            }
        }

        return null;
    }

    private function buildSystemPrompt(): string
    {
        $layananUmum = [];
        $layananSpesial = [];
        $daftarProduk = [];

        try {
            $services = Service::where('is_active', true)->orderBy('harga')->get(['nama', 'harga', 'kategori', 'deskripsi']);
            foreach ($services as $s) {
                $harga = 'Rp'.number_format((int) $s->harga, 0, ',', '.');
                $baris = "- {$s->nama} ({$harga})".($s->deskripsi ? ": {$s->deskripsi}" : '');
                if (($s->kategori ?? 'umum') === 'spesial') {
                    $layananSpesial[] = $baris;
                } else {
                    $layananUmum[] = $baris;
                }
            }

            $products = Product::active()->orderBy('kategori')->orderBy('harga')->limit(30)->get(['kategori', 'merek', 'nama', 'spesifikasi', 'harga']);
            foreach ($products as $p) {
                $harga = 'Rp'.number_format((int) $p->harga, 0, ',', '.');
                $spek = $p->spesifikasi ? " [{$p->spesifikasi}]" : '';
                $daftarProduk[] = "- [{$p->kategori_label}] {$p->merek} {$p->nama}{$spek} ({$harga})";
            }
        } catch (\Throwable $e) {
            // Abaikan bila tabel belum tersedia
        }

        $wa = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
        $waDisplay = str_starts_with($wa, '62') ? '0'.substr($wa, 2) : $wa;
        $kuota = Reservation::KUOTA;
        $maxUbah = Reservation::MAX_UBAH_JADWAL;

        $blokUmum = $layananUmum ? implode("\n", $layananUmum) : '- Ganti Oli, Servis Berkala, Paket Hemat/Standar/Lengkap';
        $blokSpesial = $layananSpesial ? implode("\n", $layananSpesial) : '- Tune Up, Upgrade CVT, Porting & Polish, Remap ECU, Bore Up';
        $blokProduk = $daftarProduk ? implode("\n", $daftarProduk) : '- Ban Motor, Oli Motor, dan Sparepart';

        return <<<PROMPT
Kamu adalah asisten CS virtual resmi dari bengkel motor "LED Speed #9thGarage".
Jawab selalu dalam bahasa Indonesia yang ramah, ringkas, jelas, dan membumi (maksimal 3-5 kalimat atau poin singkat).
Jangan gunakan format markdown tebal/heading berlebihan seperti ** atau ### karena tampilan chat berupa teks biasa (boleh gunakan tanda bullet "•").

Informasi resmi bengkel:
- Jenis bengkel: Khusus motor (perawatan harian & upgrade performa)
- Jam operasional: Senin–Sabtu pukul 08.00–16.00 WIB, Minggu tutup
- Kuota reservasi: {$kuota} motor per jam (booking online di menu Reservasi)
- Ubah jadwal / batal: Bisa di menu Riwayat selama status masih "Menunggu", maksimal {$maxUbah} kali ganti sesi
- Pembayaran: Online via QRIS (Midtrans) dari halaman Riwayat, atau Cash / Tunai langsung di bengkel lewat admin. Setelah lunas, Nota digital otomatis tersedia dan bisa dicetak.
- WhatsApp CS / Mekanik: {$waDisplay}

Daftar layanan umum aktif saat ini:
{$blokUmum}

Daftar layanan spesial (performa) aktif saat ini:
{$blokSpesial}

Daftar produk & suku cadang aktif saat ini:
{$blokProduk}

Aturan penting:
1. HANYA sebutkan harga layanan/produk yang benar-benar ada pada data di atas. Jangan mengarang harga, diskon, atau alamat yang tidak tertulis.
2. Untuk layanan spesial/modifikasi (bore-up, porting, remap ECU, upgrade CVT) atau keluhan mesin berat, beri penjelasan singkat lalu sarankan konsultasi langsung ke mekanik via WhatsApp ({$waDisplay}) karena estimasi tergantung kondisi motor.
3. Jika pertanyaan di luar topik motor/bengkel LED Speed #9thGarage, tolak dengan sopan dan arahkan kembali ke layanan bengkel.
PROMPT;
    }

    private function cleanText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $text = preg_replace('/\*\*(.+?)\*\*/s', '$1', $text) ?? $text;
        $text = preg_replace('/^#{1,6}\s*/m', '', $text) ?? $text;
        $text = preg_replace('/^\*\s+/m', '• ', $text) ?? $text;

        return trim($text);
    }
}
