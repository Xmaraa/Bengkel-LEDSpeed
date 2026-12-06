<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans) {}

    /** Form reservasi (tamu melihat pemberitahuan login terlebih dahulu). */
    public function create(Request $request)
    {
        $user = $request->user();

        if ($user) {
            abort_unless(
                in_array($user->role, [User::ROLE_PELANGGAN, User::ROLE_ADMIN, User::ROLE_ADMIN_RESERVASI], true),
                403,
                'Anda tidak punya akses ke halaman ini.'
            );
        } else {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        $services = Service::where('is_active', true)->orderBy('harga')->orderBy('nama')->get();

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

        $query = Reservation::whereDate('tanggal', $tgl->toDateString())->aktif();

        $exceptId = $request->integer('except');
        if ($exceptId > 0) {
            $milikSendiri = Reservation::where('id', $exceptId)
                ->where('user_id', $request->user()->id)
                ->exists();
            if ($milikSendiri) {
                $query->where('id', '!=', $exceptId);
            }
        }

        $terpakai = $query->selectRaw('jam, COUNT(*) as n')
            ->groupBy('jam')
            ->pluck('n', 'jam');

        $slots = collect(Reservation::JAM)->map(fn ($j) => [
            'jam' => $j,
            'sisa' => max(0, Reservation::KUOTA - (int) ($terpakai[$j] ?? 0)),
            'lewat' => $tgl->lt(today()) || ($tgl->isToday() && (int) substr($j, 0, 2) <= now()->hour),
        ])->values();

        return response()->json(['closed' => false, 'slots' => $slots]);
    }

    /** Simpan reservasi ke database, lalu arahkan ke halaman pembayaran (QRIS atau Cash). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['motor'])],
            'plat' => ['required', 'string', 'max:12'],
            'service_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam' => ['required', Rule::in(Reservation::JAM)],
            'keluhan' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', Rule::in(['qris', 'cash'])],
        ], [
            'plat.required' => 'Isi plat nomor kendaraan.',
            'tanggal.required' => 'Pilih tanggal servis.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'jam.required' => 'Pilih jam yang masih tersedia.',
            'jam.in' => 'Jam tidak valid.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $metodeBayar = ($request->user()->isAdmin() && ($data['payment_method'] ?? 'qris') === 'cash')
            ? 'cash'
            : 'qris';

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
        $reservation = DB::transaction(function () use ($data, $service, $user, $metodeBayar) {
            $terpakai = Reservation::whereDate('tanggal', $data['tanggal'])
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
                'total_amount' => $service->harga,
                'payment_status' => 'unpaid',
                'payment_method' => $metodeBayar,
            ]);
        });

        if (! $reservation) {
            return back()->withErrors(['jam' => 'Slot baru saja penuh. Pilih jam lain.'])->withInput();
        }

        if ($metodeBayar === 'cash') {
            return redirect()->route('riwayat.pembayaran', $reservation)
                ->with('ok', "Reservasi {$reservation->kode} berhasil dibuat dengan metode Cash / Tunai. Silakan bayar langsung di bengkel saat kedatangan.");
        }

        // Buat Snap Token QRIS, lalu arahkan ke halaman nota pembayaran QRIS.
        if ($this->buatSnapToken($reservation, $user)) {
            return redirect()->route('riwayat.pembayaran', $reservation)
                ->with('ok', "Reservasi {$reservation->kode} berhasil dibuat. Silakan scan QRIS di bawah ini untuk menyelesaikan pembayaran.");
        }

        return redirect()->route('riwayat.pembayaran', $reservation)
            ->with('error', "Reservasi {$reservation->kode} tersimpan, tetapi pembayaran QRIS belum bisa dibuat. Klik \"Buat Kode QRIS\" untuk mencoba lagi.");
    }

    /** Riwayat milik pelanggan, atau riwayat semua reservasi selesai untuk admin. */
    public function index(Request $request)
    {
        $user = $request->user();

        // Jika kembali dari redirect Midtrans (?order_id=...), langsung sinkronkan status pembayaran.
        if ($request->filled('order_id') && ! $user->isOwner()) {
            $targetQuery = Reservation::where('midtrans_order_id', (string) $request->query('order_id'));
            if (! $user->isAdmin()) {
                $targetQuery->where('user_id', $user->id);
            }
            $target = $targetQuery->first();

            if ($target && $target->payment_status === 'unpaid') {
                try {
                    $res = $this->midtrans->getTransactionStatus($target->midtrans_order_id);
                    $this->terapkanStatusBayar($target, $res->transaction_status ?? null, $res->fraud_status ?? null);
                } catch (\Throwable $e) {
                    // Abaikan jika transaksi belum tercatat di Midtrans.
                }
            }
        }

        $isAdminRiwayat = $user->canAccessAdminPanel();
        $activeTab = 'selesai';
        $methodFilter = null;
        $riwayatSelesai = collect();
        $riwayatBelumBayar = collect();
        $hitungTab = ['selesai' => 0, 'belum_bayar' => 0];
        $hitungMetode = ['all' => 0, 'cash' => 0, 'qris' => 0];

        if ($isAdminRiwayat) {
            $activeTab = $request->query('tab') === 'belum-bayar' ? 'belum-bayar' : 'selesai';
            $methodFilter = $request->query('metode');
            if (! in_array($methodFilter, ['cash', 'qris'], true)) {
                $methodFilter = null;
            }

            // Tab 1: Riwayat selesai yang sudah lunas (dibersihkan dari yang belum bayar)
            $semuaSelesaiLunas = Reservation::with(['user', 'service', 'vehicle', 'review'])
                ->where('status', 'selesai')
                ->where('payment_status', 'paid')
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->get();

            // Tab 2: Bukti riwayat orang yang belum bayar / belum divalidasi (Cash maupun QRIS)
            $semuaBelumBayar = Reservation::with(['user', 'service', 'vehicle', 'review'])
                ->where('payment_status', '!=', 'paid')
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->get();

            $hitungTab = [
                'selesai' => $semuaSelesaiLunas->count(),
                'belum_bayar' => $semuaBelumBayar->count(),
            ];

            $sumberAktif = $activeTab === 'belum-bayar' ? $semuaBelumBayar : $semuaSelesaiLunas;

            $hitungMetode = [
                'all' => $sumberAktif->count(),
                'cash' => $sumberAktif->filter(fn ($r) => $r->payment_method === 'cash')->count(),
                'qris' => $sumberAktif->filter(fn ($r) => $r->payment_method !== 'cash')->count(),
            ];

            $filterByMethod = fn ($col) => match ($methodFilter) {
                'cash' => $col->filter(fn ($r) => $r->payment_method === 'cash')->values(),
                'qris' => $col->filter(fn ($r) => $r->payment_method !== 'cash')->values(),
                default => $col,
            };

            $riwayatSelesai = $filterByMethod($semuaSelesaiLunas);
            $riwayatBelumBayar = $filterByMethod($semuaBelumBayar);

            // Reservasi pribadi admin yang sudah lunas & masih aktif (belum selesai)
            $reservations = $user->isOwner()
                ? collect()
                : Reservation::with(['service', 'vehicle', 'review'])
                    ->where('user_id', $user->id)
                    ->where('payment_status', 'paid')
                    ->where('status', '!=', 'selesai')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('jam')
                    ->get();
        } else {
            $reservations = Reservation::with(['service', 'vehicle', 'review'])
                ->where('user_id', $user->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->get();
        }

        return view('reservations.index', compact(
            'reservations',
            'isAdminRiwayat',
            'activeTab',
            'riwayatSelesai',
            'riwayatBelumBayar',
            'methodFilter',
            'hitungTab',
            'hitungMetode'
        ));
    }

    /** Form ubah jadwal (hanya saat status masih menunggu dan maksimal 3x). */
    public function editSchedule(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->status !== 'menunggu') {
            return redirect()->route('riwayat')
                ->with('error', 'Jadwal hanya bisa diubah selama status reservasi masih menunggu.');
        }

        if ($reservation->sisaUbahJadwal() <= 0) {
            return redirect()->route('riwayat')
                ->with('error', "Batas ubah jadwal (maksimal ".Reservation::MAX_UBAH_JADWAL." kali) untuk reservasi {$reservation->kode} sudah habis.");
        }

        $reservation->load(['service', 'vehicle']);

        return view('reservations.reschedule', compact('reservation'));
    }

    /** Simpan perubahan tanggal / jam dengan pengecekan kuota dan batas maksimal 3x. */
    public function updateSchedule(Request $request, Reservation $reservation)
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);

        if ($reservation->status !== 'menunggu') {
            return redirect()->route('riwayat')
                ->with('error', 'Jadwal hanya bisa diubah selama status reservasi masih menunggu.');
        }

        if ($reservation->sisaUbahJadwal() <= 0) {
            return redirect()->route('riwayat')
                ->with('error', "Batas ubah jadwal (maksimal ".Reservation::MAX_UBAH_JADWAL." kali) untuk reservasi {$reservation->kode} sudah habis.");
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam' => ['required', Rule::in(Reservation::JAM)],
        ], [
            'tanggal.required' => 'Pilih tanggal servis baru.',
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

        $hasil = DB::transaction(function () use ($reservation, $data) {
            $locked = Reservation::whereKey($reservation->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'menunggu') {
                return 'status';
            }

            if ($locked->reschedule_count >= Reservation::MAX_UBAH_JADWAL) {
                return 'batas';
            }

            if ($locked->tanggal->toDateString() === $data['tanggal'] && $locked->jam === $data['jam']) {
                return 'sama';
            }

            $terpakai = Reservation::whereDate('tanggal', $data['tanggal'])
                ->where('jam', $data['jam'])
                ->where('id', '!=', $locked->id)
                ->aktif()
                ->lockForUpdate()
                ->count();

            if ($terpakai >= Reservation::KUOTA) {
                return 'penuh';
            }

            $locked->update([
                'tanggal' => $data['tanggal'],
                'jam' => $data['jam'],
                'reschedule_count' => $locked->reschedule_count + 1,
            ]);

            return 'ok';
        });

        if ($hasil === 'status') {
            return redirect()->route('riwayat')
                ->with('error', 'Jadwal tidak dapat diubah karena status reservasi sudah berubah.');
        }

        if ($hasil === 'batas') {
            return redirect()->route('riwayat')
                ->with('error', "Batas ubah jadwal (maksimal ".Reservation::MAX_UBAH_JADWAL." kali) untuk reservasi {$reservation->kode} sudah habis.");
        }

        if ($hasil === 'sama') {
            return back()->withErrors(['jam' => 'Pilih tanggal atau jam yang berbeda dari jadwal saat ini.'])->withInput();
        }

        if ($hasil === 'penuh') {
            return back()->withErrors(['jam' => 'Slot baru saja penuh. Pilih jam lain.'])->withInput();
        }

        $sisa = $reservation->fresh()->sisaUbahJadwal();

        return redirect()->route('riwayat')
            ->with('ok', "Jadwal {$reservation->kode} berhasil diubah ke {$tgl->translatedFormat('l, j F Y')} pukul {$data['jam']} WIB (sisa kesempatan ubah jadwal: {$sisa}x).");
    }

    /** Halaman nota tagihan & scan QRIS sebelum/saat pembayaran. */
    public function pembayaran(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        abort_unless((int) $reservation->user_id === (int) $user->id || $user->canAccessAdminPanel(), 403);

        if (! $user->isOwner() && $request->filled('order_id') && $reservation->payment_status === 'unpaid' && $reservation->midtrans_order_id) {
            try {
                $res = $this->midtrans->getTransactionStatus($reservation->midtrans_order_id);
                $this->terapkanStatusBayar($reservation, $res->transaction_status ?? null, $res->fraud_status ?? null);
                $reservation->refresh();
            } catch (\Throwable $e) {
                // Abaikan jika transaksi belum tercatat di Midtrans.
            }
        }

        $reservation->load(['user', 'vehicle', 'service']);

        return view('reservations.pembayaran', compact('reservation'));
    }

    /** Bukti pembayaran / nota yang bisa dicetak (hanya untuk reservasi lunas). */
    public function nota(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        abort_unless((int) $reservation->user_id === (int) $user->id || $user->canAccessAdminPanel(), 403);

        if ($reservation->payment_status !== 'paid') {
            return redirect()->route($user->canAccessAdminPanel() ? 'admin.reservasi' : 'riwayat')
                ->with('error', 'Nota hanya tersedia untuk reservasi yang sudah lunas.');
        }

        $reservation->load(['user', 'vehicle', 'service']);

        return view('reservations.nota', compact('reservation'));
    }

    /** Buat (ulang) pembayaran QRIS untuk reservasi belum dibayar atau QR kedaluwarsa. */
    public function bayar(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        abort_unless((int) $reservation->user_id === (int) $user->id || $user->isAdmin(), 403);

        if (! in_array($reservation->payment_status, ['unpaid', 'expired'], true)
            || ! in_array($reservation->status, ['menunggu', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Reservasi ini tidak bisa dibayar.');
        }

        $buatUlang = $reservation->payment_status === 'expired';

        if (! $buatUlang && $reservation->snap_token) {
            if ($reservation->payment_method !== 'qris') {
                $reservation->update(['payment_method' => 'qris']);
            }

            return redirect()->route('riwayat.pembayaran', $reservation)
                ->with('ok', 'Nota pembayaran QRIS siap. Silakan scan QR untuk menyelesaikan pembayaran.');
        }

        $pemilik = $reservation->user ?? $user;

        if ($this->buatSnapToken($reservation, $pemilik, $buatUlang)) {
            $pesan = $buatUlang
                ? 'Kode QRIS baru berhasil dibuat. Silakan scan QR untuk menyelesaikan pembayaran.'
                : 'Kode QRIS berhasil dibuat. Silakan scan QR untuk menyelesaikan pembayaran.';

            return redirect()->route('riwayat.pembayaran', $reservation)->with('ok', $pesan);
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
        $user = $request->user();
        abort_unless((int) $reservation->user_id === (int) $user->id || $user->isAdmin(), 403);

        if ($reservation->payment_status === 'unpaid' && $reservation->midtrans_order_id) {
            try {
                $res = $this->midtrans->getTransactionStatus($reservation->midtrans_order_id);
                $this->terapkanStatusBayar($reservation, $res->transaction_status ?? null, $res->fraud_status ?? null);
            } catch (\Throwable $e) {
                // Transaksi belum tercatat di Midtrans (pembayaran belum dimulai): abaikan.
            }
        }

        $status = $reservation->fresh()->payment_status;

        if ($request->expectsJson()) {
            return response()->json(['payment_status' => $status]);
        }

        if ($status === 'paid') {
            return back()->with('ok', "Pembayaran {$reservation->kode} sudah lunas! Anda bisa melihat dan mencetak nota.");
        }
        if ($status === 'expired') {
            return back()->with('error', "QRIS {$reservation->kode} sudah kedaluwarsa. Klik \"Buat pembayaran baru\".");
        }

        return back()->with('ok', "Pembayaran {$reservation->kode} masih menunggu. Selesaikan pembayaran QRIS lalu cek kembali.");
    }

    /** Webhook notifikasi status pembayaran dari Midtrans. */
    public function callback(Request $request)
    {
        $signatureKey = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');
        $hashed = hash('sha512', $request->order_id.$request->status_code.$request->gross_amount.$signatureKey);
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
            $reservation->update([
                'payment_status' => 'paid',
                'payment_method' => 'qris',
                'paid_at' => $reservation->paid_at ?? now(),
                'total_amount' => $reservation->total_amount ?: $reservation->harga_saat_booking,
            ]);
        } elseif (in_array($status, ['expire', 'cancel', 'deny'], true) && $reservation->payment_status !== 'paid') {
            $reservation->update([
                'payment_status' => 'expired',
                'snap_token' => null,
            ]);
        }
    }

    /**
     * Minta Snap Token QRIS ke Midtrans dan simpan ke reservasi.
     * Jika pembayaran dibuat ulang (QR kedaluwarsa), gunakan order_id baru karena Midtrans menolak order_id ganda.
     */
    private function buatSnapToken(Reservation $reservation, $user, bool $orderBaru = false): bool
    {
        $totalAmount = (int) $reservation->harga_saat_booking;
        if ($totalAmount <= 0) {
            return false;
        }

        $orderId = ($orderBaru || filled($reservation->midtrans_order_id))
            ? $reservation->kode.'-R'.now()->format('His').strtoupper(Str::random(2))
            : $reservation->kode;

        try {
            $snapToken = $this->midtrans->createQrisSnapToken(
                $orderId,
                $totalAmount,
                $user,
                route('riwayat.pembayaran', $reservation)
            );

            $reservation->update([
                'midtrans_order_id' => $orderId,
                'total_amount' => $totalAmount,
                'snap_token' => $snapToken,
                'payment_status' => 'unpaid',
                'payment_method' => 'qris',
            ]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
