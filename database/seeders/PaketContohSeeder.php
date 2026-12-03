<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Tiga paket CONTOH yang disusun dari layanan yang sudah ada.
 * Harga = jumlah harga layanan di dalamnya. Ubah lewat menu Admin > Layanan.
 */
class PaketContohSeeder extends Seeder
{
    public function run(): void
    {
        $paket = [
            ['Paket Hemat', 265000, 'Hemat', false, 'Perawatan dasar untuk menjaga motor tetap sehat dipakai harian.', "Ganti oli\nTune up"],
            ['Paket Standar', 415000, 'Paling populer', true, 'Perawatan lebih lengkap dengan perhatian pada sistem pengereman.', "Semua layanan Paket Hemat\nGanti kampas rem"],
            ['Paket Lengkap', 665000, 'Paling lengkap', false, 'Perawatan menyeluruh untuk motor yang ingin kembali prima.', "Semua layanan Paket Standar\nServis berkala"],
        ];

        foreach ($paket as [$nama, $harga, $badge, $populer, $deskripsi, $fitur]) {
            Service::updateOrCreate(
                ['nama' => $nama],
                ['harga' => $harga, 'badge' => $badge, 'populer' => $populer, 'deskripsi' => $deskripsi, 'fitur' => $fitur, 'is_active' => true],
            );
        }
    }
}