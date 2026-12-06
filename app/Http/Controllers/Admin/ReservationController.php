<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReservationStatusChanged;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $methodFilter = $request->query('metode');
        if (! in_array($methodFilter, ['cash', 'qris'], true)) {
            $methodFilter = null;
        }

        $all = Reservation::all();
        $lunas = $all->where('payment_status', 'paid');
        $lunasCash = $lunas->filter(fn ($r) => $r->payment_method === 'cash');
        $lunasQris = $lunas->filter(fn ($r) => $r->payment_method !== 'cash');

        $ringkasan = [
            'hari_ini' => $all->filter(fn ($r) => $r->tanggal->isToday() && ! in_array($r->status, ['ditolak', 'dibatalkan'], true))->count(),
            'menunggu' => $all->where('status', 'menunggu')->count(),
            'pembayaran_masuk' => $lunas->sum(fn ($r) => $r->nominalBayar()),
            'transaksi_lunas' => $lunas->count(),
            'pendapatan_cash' => $lunasCash->sum(fn ($r) => $r->nominalBayar()),
            'transaksi_cash' => $lunasCash->count(),
            'pendapatan_qris' => $lunasQris->sum(fn ($r) => $r->nominalBayar()),
            'transaksi_qris' => $lunasQris->count(),
        ];

        $stats = [
            'total' => $all->count(),
            'dikonfirmasi' => $all->where('status', 'dikonfirmasi')->count(),
            'dikerjakan' => $all->where('status', 'dikerjakan')->count(),
            'selesai' => $all->where('status', 'selesai')->where('payment_status', 'paid')->count(),
            'belum_bayar' => $all->where('payment_status', '!=', 'paid')->count(),
        ];

        // Panel admin hanya menampilkan reservasi aktif yang sudah lunas (belum selesai).
        // Yang selesai (lunas) dan yang belum bayar (QRIS/Cash) dipindahkan ke halaman Riwayat.
        $aktifLunas = $lunas->where('status', '!=', 'selesai');

        $hitungMetode = [
            'all' => $aktifLunas->count(),
            'cash' => $aktifLunas->filter(fn ($r) => $r->payment_method === 'cash')->count(),
            'qris' => $aktifLunas->filter(fn ($r) => $r->payment_method !== 'cash')->count(),
        ];

        $query = Reservation::with(['user', 'vehicle', 'service'])
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'selesai')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam');

        if ($methodFilter === 'cash') {
            $query->where('payment_method', 'cash');
        } elseif ($methodFilter === 'qris') {
            $query->where(function ($q) {
                $q->where('payment_method', 'qris')
                    ->orWhereNull('payment_method');
            });
        }

        $reservations = $query->get();
        $reservationsCash = $reservations->filter(fn ($r) => $r->payment_method === 'cash')->values();
        $reservationsQris = $reservations->filter(fn ($r) => $r->payment_method !== 'cash')->values();
        $statuses = Reservation::STATUS;

        return view('admin.reservations', compact(
            'reservations',
            'reservationsCash',
            'reservationsQris',
            'ringkasan',
            'stats',
            'statuses',
            'methodFilter',
            'hitungMetode'
        ));
    }

    public function updateStatus(Request $request, Reservation $reservation)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Reservation::STATUS)]]);
        $statusLama = $reservation->status;
        $reservation->update($data);

        $pesan = "Status {$reservation->kode} diperbarui: {$data['status']}.";
        if ($data['status'] === 'selesai') {
            $pesan .= ' Reservasi dipindahkan ke halaman Riwayat.';
        }

        if ($statusLama !== $data['status'] && in_array($data['status'], ['dikonfirmasi', 'ditolak', 'selesai'], true)) {
            $reservation->load(['user', 'vehicle', 'service']);
            if (filled($reservation->user?->email)) {
                try {
                    Mail::to($reservation->user->email)->send(new ReservationStatusChanged($reservation));
                    $pesan .= " Notifikasi email dikirim ke {$reservation->user->email}.";
                } catch (\Throwable $e) {
                    report($e);
                    $pesan .= ' (Email notifikasi gagal dikirim.)';
                }
            }
        }

        return back()->with('ok', $pesan);
    }

    /** Tandai reservasi lunas dengan pembayaran Cash / Tunai langsung di bengkel. */
    public function markPaidCash(Reservation $reservation)
    {
        if ($reservation->payment_status === 'paid') {
            return back()->with('error', "Reservasi {$reservation->kode} sudah berstatus lunas.");
        }

        if (in_array($reservation->status, ['ditolak', 'dibatalkan'], true)) {
            return back()->with('error', 'Reservasi yang ditolak atau dibatalkan tidak bisa ditandai lunas.');
        }

        $reservation->update([
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'paid_at' => now(),
            'total_amount' => $reservation->total_amount ?: $reservation->harga_saat_booking,
            'snap_token' => null,
        ]);

        return back()->with('ok', "Pembayaran Cash untuk {$reservation->kode} berhasil dicatat (Lunas).");
    }

    public function destroy(Reservation $reservation)
    {
        $reservation->delete();

        return back()->with('ok', 'Reservasi dihapus.');
    }
}
