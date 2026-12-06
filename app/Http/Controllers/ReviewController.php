<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ReviewController extends Controller
{
    /** Halaman publik Rating & Ulasan pelanggan. */
    public function index(Request $request)
    {
        $bintang = $request->integer('bintang');
        if ($bintang < 1 || $bintang > 5) {
            $bintang = null;
        }
        $hanyaFoto = $request->boolean('foto');
        $serviceId = $request->integer('layanan') ?: null;

        $allVisible = Review::tampil()->get(['rating', 'foto', 'service_id']);
        $total = $allVisible->count();
        $rata = $total > 0 ? round((float) $allVisible->avg('rating'), 1) : null;
        $denganFoto = $allVisible->filter(fn ($r) => filled($r->foto))->count();

        $distribusi = [];
        for ($i = 5; $i >= 1; $i--) {
            $distribusi[$i] = $allVisible->where('rating', $i)->count();
        }

        $query = Review::with(['user', 'service'])
            ->tampil()
            ->latest();

        if ($bintang) {
            $query->where('rating', $bintang);
        }
        if ($hanyaFoto) {
            $query->whereNotNull('foto');
        }
        if ($serviceId) {
            $query->where('service_id', $serviceId);
        }

        $reviews = $query->paginate(12)->withQueryString();
        $services = Service::where('is_active', true)->orderBy('nama')->get(['id', 'nama']);

        $selesaiReservations = collect();
        if ($request->user() && ! $request->user()->canAccessAdminPanel()) {
            $selesaiReservations = Reservation::with(['service', 'vehicle', 'review'])
                ->where('user_id', $request->user()->id)
                ->where('status', 'selesai')
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->get();
        }

        $selectedReservasiId = $request->integer('reservasi') ?: null;

        return view('reviews.index', compact(
            'reviews',
            'total',
            'rata',
            'denganFoto',
            'distribusi',
            'bintang',
            'hanyaFoto',
            'serviceId',
            'services',
            'selesaiReservations',
            'selectedReservasiId'
        ));
    }

    /** Kirim ulasan dari halaman /ulasan (memilih reservasi berstatus selesai). */
    public function storeFromPage(Request $request)
    {
        $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
        ], [
            'reservation_id.required' => 'Pilih reservasi yang sudah selesai terlebih dahulu.',
        ]);

        $reservation = Reservation::findOrFail($request->integer('reservation_id'));

        return $this->simpanUlasan($request, $reservation);
    }

    /** Kirim / ubah ulasan dari halaman /riwayat. */
    public function store(Request $request, Reservation $reservation)
    {
        return $this->simpanUlasan($request, $reservation);
    }

    public function destroy(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->review) {
            $this->hapusFoto($reservation->review);
            $reservation->review->delete();
        }

        return back()->with('ok', 'Ulasan dihapus.');
    }

    private function simpanUlasan(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->status !== 'selesai') {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah servis selesai.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'rating.required' => 'Pilih jumlah bintang terlebih dahulu.',
            'rating.between' => 'Rating harus 1 sampai 5.',
            'komentar.max' => 'Ulasan maksimal 500 karakter.',
            'foto.image' => 'File bukti harus berupa gambar.',
            'foto.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto bukti maksimal 2 MB.',
        ]);

        $existing = $reservation->review;
        $fotoPath = $existing?->foto;

        if ($request->hasFile('foto')) {
            if ($existing) {
                $this->hapusFoto($existing);
            }
            $dir = public_path('uploads/ulasan');
            File::ensureDirectoryExists($dir);
            $file = $request->file('foto');
            $nama = uniqid('rv'.$reservation->id.'_').'.'.$file->extension();
            $file->move($dir, $nama);
            $fotoPath = 'uploads/ulasan/'.$nama;
        } elseif ($request->boolean('hapus_foto') && $existing) {
            $this->hapusFoto($existing);
            $fotoPath = null;
        }

        $reservation->review()->updateOrCreate([], [
            'user_id' => $reservation->user_id,
            'service_id' => $reservation->service_id,
            'rating' => $data['rating'],
            'komentar' => filled($data['komentar'] ?? null) ? trim($data['komentar']) : null,
            'foto' => $fotoPath,
        ]);

        return back()->with('ok', 'Terima kasih! Ulasan Anda tersimpan.');
    }

    private function hapusFoto(Review $review): void
    {
        if ($review->foto && is_file(public_path($review->foto))) {
            @unlink(public_path($review->foto));
        }
    }
}
