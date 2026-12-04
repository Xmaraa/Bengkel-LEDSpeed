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
        $paymentFilter = $request->query('pembayaran');
        if (! array_key_exists((string) $paymentFilter, Reservation::PAYMENT_STATUS)) {
            $paymentFilter = null;
        }

        $all = Reservation::all();

        $ringkasan = [
            'hari_ini' => $all->filter(fn ($r) => $r->tanggal->isToday() && ! in_array($r->status, ['ditolak', 'dibatalkan'], true))->count(),
            'menunggu' => $all->where('status', 'menunggu')->count(),
            'pembayaran_masuk' => $all->where('payment_status', 'paid')->sum(fn ($r) => $r->nominalBayar()),
            'transaksi_lunas' => $all->where('payment_status', 'paid')->count(),
        ];

        $stats = ['total' => $all->count()];
        foreach (['dikonfirmasi', 'dikerjakan', 'selesai'] as $s) {
            $stats[$s] = $all->where('status', $s)->count();
        }

        $hitungBayar = [
            'all' => $all->count(),
            'paid' => $all->where('payment_status', 'paid')->count(),
            'unpaid' => $all->where('payment_status', 'unpaid')->count(),
            'expired' => $all->where('payment_status', 'expired')->count(),
        ];

        $query = Reservation::with(['user', 'vehicle', 'service'])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam');

        if ($paymentFilter) {
            $query->where('payment_status', $paymentFilter);
        }

        $reservations = $query->get();
        $statuses = Reservation::STATUS;
        $paymentStatuses = Reservation::PAYMENT_STATUS;

        return view('admin.reservations', compact(
            'reservations',
            'ringkasan',
            'stats',
            'statuses',
            'paymentFilter',
            'paymentStatuses',
            'hitungBayar'
        ));
    }

    public function updateStatus(Request $request, Reservation $reservation)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Reservation::STATUS)]]);
        $statusLama = $reservation->status;
        $reservation->update($data);

        $pesan = "Status {$reservation->kode} diperbarui: {$data['status']}.";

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
