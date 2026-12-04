<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->status !== 'selesai') {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah servis selesai.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'Pilih jumlah bintang terlebih dahulu.',
            'rating.between' => 'Rating harus 1 sampai 5.',
            'komentar.max' => 'Ulasan maksimal 500 karakter.',
        ]);

        $reservation->review()->updateOrCreate([], [
            'user_id' => $reservation->user_id,
            'service_id' => $reservation->service_id,
            'rating' => $data['rating'],
            'komentar' => filled($data['komentar'] ?? null) ? trim($data['komentar']) : null,
        ]);

        return back()->with('ok', 'Terima kasih! Ulasan Anda tersimpan.');
    }

    public function destroy(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        $reservation->review?->delete();

        return back()->with('ok', 'Ulasan dihapus.');
    }
}