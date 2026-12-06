<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $all = Service::where('is_active', true)
            ->withReviewStats()
            ->withCount([
                'reservations as total_booking' => fn ($q) => $q->whereNotIn('status', ['ditolak', 'dibatalkan']),
            ])
            ->orderBy('harga')
            ->get();

        $pakets = $all->filter(fn ($s) => ($s->kategori ?? 'umum') === 'umum' && filled($s->fitur))->values();
        $services = $all->reject(fn ($s) => ($s->kategori ?? 'umum') === 'umum' && filled($s->fitur))->values();

        // Rekomendasi dinamis berdasarkan top rating ulasan & popularitas jumlah booking
        $rekomendasi = $all
            ->sortByDesc(function (Service $s) {
                $avg = (float) ($s->reviews_avg_rating ?? 0);
                $revCount = (int) ($s->reviews_count ?? 0);
                $bookings = (int) ($s->total_booking ?? 0);
                $hasActivity = ($revCount > 0 || $bookings > 0) ? 1000 : 0;

                return $hasActivity + ($avg * 25) + ($revCount * 8) + ($bookings * 6) + ($s->populer ? 15 : 0);
            })
            ->take(3)
            ->values();

        $allProduk = Product::active()->orderBy('harga')->get();
        $produkCount = $allProduk->groupBy('kategori')->map->count();
        $produk = $allProduk->groupBy('kategori')->map(fn ($items) => $items->take(4));

        $brands = Product::active()->whereNotNull('merek')->distinct()->orderBy('merek')->pluck('merek');

        return view('home', compact('services', 'pakets', 'rekomendasi', 'produk', 'produkCount', 'brands'));
    }

    /** Daftar layanan lengkap terbagi 2 bagian: Layanan Umum dan Layanan Spesial. */
    public function layanan()
    {
        $all = Service::where('is_active', true)->withReviewStats()->orderBy('harga')->get();

        $umumAll = $all->filter(fn ($s) => ($s->kategori ?? 'umum') !== 'spesial');
        $layananUmum = $umumAll->filter(fn ($s) => filled($s->fitur))
            ->concat($umumAll->reject(fn ($s) => filled($s->fitur)))
            ->values();

        $layananSpesial = $all->filter(fn ($s) => $s->kategori === 'spesial')->values();

        // 3 ulasan terbaru per layanan (hanya yang tampil).
        $ulasan = Review::with('user')->tampil()
            ->whereIn('service_id', $all->pluck('id'))
            ->latest()->get()
            ->groupBy('service_id')
            ->map(fn ($items) => $items->take(3));

        return view('layanan', compact('layananUmum', 'layananSpesial', 'ulasan'));
    }

    public function products(Request $request)
    {
        $kategori = $request->query('kategori');
        if (! array_key_exists((string) $kategori, Product::KATEGORI)) {
            $kategori = null;
        }
        $q = trim((string) $request->query('q', ''));

        $query = Product::active();
        if ($kategori) {
            $query->where('kategori', $kategori);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('merek', 'like', "%{$q}%")
                  ->orWhere('spesifikasi', 'like', "%{$q}%");
            });
        }

        $produk = $query->orderBy('merek')->orderBy('harga')->paginate(12)->withQueryString();
        $hitung = Product::active()->selectRaw('kategori, count(*) as n')->groupBy('kategori')->pluck('n', 'kategori');

        return view('produk.index', compact('produk', 'kategori', 'q', 'hitung'));
    }
}