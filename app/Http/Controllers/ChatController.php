<?php

namespace App\Http\Controllers;

use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(private readonly GeminiChatService $gemini) {}

    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required_with:history', 'in:user,model'],
            'history.*.text' => ['required_with:history', 'string', 'max:600'],
        ]);

        $message = trim($data['message']);
        $history = $data['history'] ?? [];

        $reply = $this->gemini->ask($message, $history);

        if ($reply === null) {
            return response()->json([
                'ok' => false,
                'fallback' => true,
            ]);
        }

        return response()->json([
            'ok' => true,
            'source' => 'gemini',
            'reply' => $reply,
            'actions' => $this->suggestActions($message, $reply),
        ]);
    }

    /**
     * Tentukan tombol pintasan kontekstual berdasarkan topik pertanyaan & balasan AI.
     *
     * @return array<int, array{label: string, href: string, kind: string, external?: bool}>
     */
    private function suggestActions(string $message, string $reply): array
    {
        $haystack = mb_strtolower($message.' '.$reply);
        $actions = [];

        $waNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
        if (str_starts_with($waNumber, '0')) {
            $waNumber = '62'.substr($waNumber, 1);
        }
        $waUrl = 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo CS LED Speed, saya ingin konsultasi: '.$message);

        if (preg_match('/bore[\s-]?up|porting|remap|ecu|cvt|kirian|noken|spesial|khusus|modif|performa/', $haystack)) {
            $actions[] = ['label' => 'Konsultasi di WhatsApp', 'href' => $waUrl, 'kind' => 'wa'];
            $actions[] = ['label' => 'Lihat Layanan Spesial', 'href' => route('layanan').'#spesial', 'kind' => 'link'];
        } elseif (preg_match('/produk|sparepart|ban|oli|merek|merk|busi|aki|v-?belt|kampas|filter/', $haystack)) {
            $actions[] = ['label' => 'Lihat Katalog Produk', 'href' => route('produk'), 'kind' => 'link'];
            $actions[] = ['label' => 'Reservasi Pemasangan', 'href' => route('reservasi.create'), 'kind' => 'link'];
        } elseif (preg_match('/lokasi|alamat|maps|rute|jam buka|operasional/', $haystack)) {
            $actions[] = ['label' => 'Buka Google Maps', 'href' => 'https://maps.app.goo.gl/5xihvaeztJssq1am6', 'kind' => 'link', 'external' => true];
            $actions[] = ['label' => 'Reservasi Sekarang', 'href' => route('reservasi.create'), 'kind' => 'link'];
        } elseif (preg_match('/bayar|qris|nota|riwayat|ubah jadwal|reschedule|batal/', $haystack)) {
            $actions[] = ['label' => 'Buka Halaman Riwayat', 'href' => route('riwayat'), 'kind' => 'link'];
        } elseif (preg_match('/ulasan|review|rating|testimoni/', $haystack)) {
            $actions[] = ['label' => 'Lihat Ulasan', 'href' => route('ulasan'), 'kind' => 'link'];
        } elseif (preg_match('/reservasi|booking|slot|kuota|jadwal|servis|layanan|harga|paket/', $haystack)) {
            $actions[] = ['label' => 'Buat Reservasi', 'href' => route('reservasi.create'), 'kind' => 'link'];
            $actions[] = ['label' => 'Lihat Daftar Layanan', 'href' => route('layanan'), 'kind' => 'link'];
        } elseif (preg_match('/whatsapp|\bwa\b|kontak|hubungi|admin|mekanik/', $haystack)) {
            $actions[] = ['label' => 'Chat di WhatsApp', 'href' => $waUrl, 'kind' => 'wa'];
        }

        return array_slice($actions, 0, 2);
    }
}
