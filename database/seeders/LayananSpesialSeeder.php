<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class LayananSpesialSeeder extends Seeder
{
    public function run(): void
    {
        $spesial = [
            [
                'nama' => 'Tune up',
                'harga' => 180000,
                'badge' => 'Performa',
                'populer' => false,
                'deskripsi' => 'Penyetelan mesin menyeluruh agar pembakaran optimal, tarikan responsif, dan konsumsi BBM tetap irit.',
                'fitur' => "Pembersihan throttle body / karburator\nSetel celah klep & cek kompresi\nPembersihan filter udara & cek busi\nReset ECU / setting langsam",
                'estimasi' => '60–90 menit',
                'rekomendasi_km' => 'Setiap 4.000 km',
                'cocok_untuk' => "Motor tarikan terasa berat atau brebet\nPerawatan rutin sebelum touring",
            ],
            [
                'nama' => 'Remap ECU & Setting Injeksi',
                'harga' => 350000,
                'badge' => 'Injeksi',
                'populer' => false,
                'deskripsi' => 'Optimasi mapping pengapian dan debit bahan bakar sesuai karakter mesin untuk akselerasi lebih halus dan bertenaga.',
                'fitur' => "Pembacaan sensor TPS, O2, dan AFR\nPenyesuaian kurva pengapian & bahan bakar\nBuka limiter RPM dalam batas aman\nUji performa & fine tuning",
                'estimasi' => '1–1,5 jam',
                'rekomendasi_km' => 'Setelah ganti knalpot / upgrade mesin',
                'cocok_untuk' => "Motor injeksi standar maupun bore up\nPengendara yang ingin respons gas lebih spontan",
            ],
            [
                'nama' => 'Upgrade & Setting CVT Kirian',
                'harga' => 450000,
                'badge' => 'Matic',
                'populer' => false,
                'deskripsi' => 'Optimalisasi sektor CVT motor matic agar akselerasi bawah lebih enteng dan top speed makin maksimal.',
                'fitur' => "Bubut derajat pulley & jalur roller\nPenyesuaian bobot roller, per CVT, dan per sentri\nPembersihan & cek kampas ganda / mangkok\nTest ride penyetelan akhir",
                'estimasi' => '1,5–2 jam',
                'rekomendasi_km' => 'Setiap 8.000–10.000 km',
                'cocok_untuk' => "Motor matic harian & touring\nMengatasi gredek dan tarikan bawah lemot",
            ],
            [
                'nama' => 'Porting & Polish Head Silinder',
                'harga' => 650000,
                'badge' => 'Performa',
                'populer' => false,
                'deskripsi' => 'Memperlancar aliran udara dan bahan bakar pada lubang intake & exhaust agar efisiensi volumetrik mesin meningkat.',
                'fitur' => "Porting intake & exhaust presisi\nPolish ruang bakar & lubang buang\nSkir klep ulang & cek seal klep\nCek kompresi dan setel ulang klep",
                'estimasi' => '4–6 jam',
                'rekomendasi_km' => 'Opsional saat upgrade performa',
                'cocok_untuk' => "Motor yang ingin naik tenaga tanpa ubah kapasitas CC\nPelengkap paket bore up",
            ],
            [
                'nama' => 'Bore Up Harian / Touring',
                'harga' => 1850000,
                'badge' => 'Spesial',
                'populer' => true,
                'deskripsi' => 'Peningkatan kapasitas silinder mesin dengan racikan aman dan tahan panas untuk kebutuhan harian maupun touring.',
                'fitur' => "Pemasangan blok & piston kit oversize\nPenyesuaian rasio kompresi aman BBM harian\nSetel klep & penyesuaian suplai bahan bakar\nCek sistem pendinginan & uji jalan",
                'estimasi' => '1–2 hari kerja',
                'rekomendasi_km' => 'Garansi setting ulang 500 km pertama',
                'cocok_untuk' => "Motor matic & sport untuk harian kencang\nTouring jarak jauh & tanjakan berboncengan",
            ],
        ];

        foreach ($spesial as $item) {
            Service::updateOrCreate(
                ['nama' => $item['nama']],
                array_merge($item, [
                    'kategori' => 'spesial',
                    'is_active' => true,
                ])
            );
        }
    }
}
