<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Service;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class ReservationController extends Controller
{
    /** Form reservasi. */
    public function create()
    {
        $services = Service::where('is_active', true)->orderBy('nama')->get();

        return view('reservations.create', compact('services'));
    }

    /** JSON sisa kuota tiap jam pada satu tanggal (dipakai reservasi.js). */
    public function slots(Request $request)
    {
        $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);
        $tgl = Carbon::createFromFormat('Y-m-d', $request->tanggal)->startOfDay();

        if ($tgl->isSunday()) {
            return response()->json(['closed' => true, 'slots' => []]);
        }

        $terpakai = Reservation::where('tanggal', $tgl->toDateString())
            ->aktif()
            ->selectRaw('jam, COUNT(*) as n')
            ->groupBy('jam')
            ->pluck('n', 'jam');

        $slots = collect(Reservation::JAM)->map(fn ($j) => [
            'jam' => $j,
            'sisa' => max(0, Reservation::KUOTA - (int) ($terpakai[$j] ?? 0)),
            'lewat' => $tgl->lt(today()) || ($tgl->isToday() && (int) substr($j, 0, 2) <= now()->hour),
        ])->values();

        return response()->json(['closed' => false, 'slots' => $slots]);
    }

    /** Simpan reservasi ke database, lalu buat pembayaran QRIS. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['motor', 'mobil'])],
            'plat' => ['required', 'string', 'max:12'],
            'service_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam' => ['required', Rule::in(Reservation::JAM)],
            'keluhan' => ['nullable', 'string', 'max:500'],
        ], [
            'plat.required' => 'Isi plat nomor kendaraan.',
            'tanggal.required' => 'Pilih tanggal servis.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'jam.required' => 'Pilih jam yang masih tersedia.',
            'jam.in' => 'Jam tidak valid.',
        ]);

        $tgl = Carbon::createFromFormat('Y-m-d', $data['tanggal'])->startOfDay();

        if ($tgl->isSunday()) {
            return back()->withErrors(['tanggal' => 'Bengkel tutup hari Minggu.'])->withInput();
        }
        if ($tgl->isToday() && (int) substr($data['jam'], 0, 2) <= now()->hour) {
            return back()->withErrors(['jam' => 'Jam tersebut sudah lewat.'])->withInput();
        }

        $service = Service::where('is_active', true)->find($data['service_id']);
        if (! $service) {
            return back()->withErrors(['service_id' => 'Layanan tidak tersedia.'])->withInput();
        }

        $user = $request->user();

        // Transaksi + lock supaya kuota tidak terlampaui saat dua orang memesan bersamaan.
        $reservation = DB::transaction(function () use ($data, $service, $user) {
            $terpakai = Reservation::where('tanggal', $data['tanggal'])
                ->where('jam', $data['jam'])
                ->aktif()
                ->lockForUpdate()
                ->count();

            if ($terpakai >= Reservation::KUOTA) {
                return null;
            }

            $vehicle = Vehicle::firstOrCreate(
                ['user_id' => $user->id, 'plat_nomor' => strtoupper(trim($data['plat']))],
                ['jenis' => $data['jenis']]
            );

            return Reservation::create([
                'kode' => 'RSV-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'service_id' => $service->id,
                'tanggal' => $data['tanggal'],
                'jam' => $data['jam'],
                'keluhan' => $data['keluhan'] ?? null,
                'status' => 'menunggu',
                'harga_saat_booking' => $service->harga,
            ]);
        });

        if (! $reservation) {
            return back()->withErrors(['jam' => 'Slot baru saja penuh. Pilih jam lain.'])->withInput();
        }

        // Buat Snap Token QRIS. Kalau gagal, reservasi tetap tersimpan dan bisa dibayar nanti.
        if ($this->buatSnapToken($reservation, $user)) {
            return redirect()->route('riwayat')
                ->with('ok', "Reservasi {$reservation->kode} terkirim. Klik \"Bayar QRIS\" untuk menyelesaikan pembayaran.");
        }

        return redirect()->route('riwayat')
            ->with('error', "Reservasi {$reservation->kode} tersimpan, tetapi pembayaran QRIS belum bisa dibuat. Klik \"Buat pembayaran\" untuk mencoba lagi.");
    }

    /** Riwayat milik pelanggan yang sedang login. */
    public function index(Request $request)
    {
<<<<<<< HEAD
        $reservations = Reservation::with(['service', 'vehicle', 'review'])
=======
        $reservations = Reservation::with(['service', 'vehicle'])
>>>>>>> 373da9c5d0d241df8fc699ebd6636baa67f26013
            ->where('user_id', $request->user()->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->get();

        return view('reservations.index', compact('reservations'));
    }

    /** Buat (ulang) pembayaran QRIS untuk reservasi yang belum punya Snap Token. */
    public function bayar(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->payment_status !== 'unpaid' || ! in_array($reservation->status, ['menunggu', 'dikonfirmasi'])) {
            return back()->with('error', 'Reservasi ini tidak bisa dibayar.');
        }

        if ($reservation->snap_token) {
            return back()->with('ok', 'Pembayaran sudah dibuat. Klik "Bayar QRIS".');
        }

        if ($this->buatSnapToken($reservation, $request->user())) {
            return back()->with('ok', 'Pembayaran dibuat. Klik "Bayar QRIS".');
        }

        return back()->with('error', 'Pembayaran QRIS belum bisa dibuat. Coba lagi beberapa saat.');
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->status !== 'menunggu') {
            return back()->with('error', 'Hanya reservasi berstatus menunggu yang bisa dibatalkan.');
        }

        if ($reservation->payment_status === 'paid') {
            return back()->with('error', 'Reservasi yang sudah dibayar tidak bisa dibatalkan di sini. Hubungi bengkel.');
        }

        $reservation->update(['status' => 'dibatalkan']);

        return back()->with('ok', 'Reservasi dibatalkan.');
    }

    /** Cek status pembayaran langsung ke Midtrans (tanpa webhook, jadi jalan juga di localhost). */
    public function cekBayar(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->payment_status === 'unpaid' && $reservation->midtrans_order_id) {
            Config::$serverKey = config('services.midtrans.server_key');
            Config::$isProduction = (bool) config('services.midtrans.is_production');

            try {
                $res = Transaction::status($reservation->midtrans_order_id);
                $this->terapkanStatusBayar($reservation, $res->transaction_status ?? null, $res->fraud_status ?? null);
            } catch (\Throwable $e) {
                // Transaksi belum tercatat di Midtrans (pembayaran belum dimulai): abaikan.
            }
        }

        return response()->json(['payment_status' => $reservation->fresh()->payment_status]);
    }

    /** Webhook notifikasi status pembayaran dari Midtrans. */
    public function callback(Request $request)
    {
       $signatureKey = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');
       $hashed = hash('sha512', $request->order_id . $request->status_code . $request->gross_amount . $signatureKey);
            if (! hash_equals($hashed, (string) $request->signature_key)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $reservation = Reservation::where('midtrans_order_id', $request->order_id)->first();
        if ($reservation) {
            $this->terapkanStatusBayar($reservation, $request->transaction_status, $request->fraud_status);
        }

        return response()->json(['message' => 'OK']);
    }

    /** Ubah payment_status sesuai status transaksi Midtrans (dipakai webhook dan cekBayar). */
    private function terapkanStatusBayar(Reservation $reservation, ?string $status, ?string $fraud): void
    {
        if ($status === 'settlement' || ($status === 'capture' && $fraud !== 'challenge')) {
            $reservation->update(['payment_status' => 'paid']);
        } elseif (in_array($status, ['expire', 'cancel', 'deny'], true) && $reservation->payment_status !== 'paid') {
            $reservation->update(['payment_status' => 'expired']);
        }
    }

    /**
     * Minta Snap Token QRIS ke Midtrans dan simpan ke reservasi.
     * Mengembalikan true kalau berhasil, false kalau gagal (error dicatat di log).
     */
    private function buatSnapToken(Reservation $reservation, $user): bool
    {
        $totalAmount = (int) $reservation->harga_saat_booking;
        if ($totalAmount <= 0) {
            return false;
        }

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $params = [
            'transaction_details' => [
                'order_id' => $reservation->kode,
                'gross_amount' => $totalAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'enabled_payments' => ['other_qris'],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);

            $reservation->update([
                'midtrans_order_id' => $reservation->kode,
                'total_amount' => $totalAmount,
                'snap_token' => $snapToken,
            ]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}