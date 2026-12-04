<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $all = Service::where('is_active', true)->orderBy('harga')->get();
        $pakets = $all->filter(fn ($s) => filled($s->fitur))->values();
        $services = $all->reject(fn ($s) => filled($s->fitur))->values();

        $produk = Product::active()->orderBy('harga')->get()
            ->groupBy('kategori')
            ->map(fn ($items) => $items->take(3));

        $brands = Product::active()->whereNotNull('merek')->distinct()->orderBy('merek')->pluck('merek');

        return view('home', compact('services', 'pakets', 'produk', 'brands'));
    }

    /** Daftar layanan lengkap: paket dulu, lalu layanan satuan (masing-masing urut harga). */
    public function layanan()
    {
        $all = Service::where('is_active', true)->orderBy('harga')->get();
        $layanan = $all->filter(fn ($s) => filled($s->fitur))
            ->concat($all->reject(fn ($s) => filled($s->fitur)))
            ->values();

        return view('layanan', compact('layanan'));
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
