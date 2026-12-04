<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Pembaruan Status Reservasi</title>
</head>
<body style="font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f4f5f7;color:#121214;margin:0;padding:24px;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #d5d9df;border-top:4px solid #b5121b;border-radius:10px;padding:24px;">
    <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#b5121b;">LED Speed #9thGarage</p>

    @if($reservation->status === 'dikonfirmasi')
      <h2 style="margin:0 0 12px;font-size:22px;">Reservasi Anda Dikonfirmasi</h2>
      <p style="margin:0 0 16px;line-height:1.6;">Halo <b>{{ $reservation->user->name }}</b>, reservasi servis Anda telah dikonfirmasi oleh bengkel. Silakan datang sesuai jadwal berikut dan tunjukkan kode reservasi Anda.</p>
    @elseif($reservation->status === 'ditolak')
      <h2 style="margin:0 0 12px;font-size:22px;">Reservasi Tidak Dapat Diproses</h2>
      <p style="margin:0 0 16px;line-height:1.6;">Halo <b>{{ $reservation->user->name }}</b>, mohon maaf reservasi Anda belum dapat kami proses saat ini. Anda dapat memilih jadwal lain melalui website atau menghubungi bengkel kami.</p>
    @elseif($reservation->status === 'selesai')
      <h2 style="margin:0 0 12px;font-size:22px;">Servis Kendaraan Anda Selesai</h2>
      <p style="margin:0 0 16px;line-height:1.6;">Halo <b>{{ $reservation->user->name }}</b>, pengerjaan servis kendaraan Anda sudah selesai. Terima kasih telah mempercayakan perawatan kendaraan Anda di LED Speed #9thGarage. Jangan lupa berikan ulasan melalui halaman Riwayat!</p>
    @else
      <h2 style="margin:0 0 12px;font-size:22px;">Pembaruan Status Reservasi</h2>
      <p style="margin:0 0 16px;line-height:1.6;">Halo <b>{{ $reservation->user->name }}</b>, status reservasi Anda telah diperbarui menjadi <b>{{ ucfirst($reservation->status) }}</b>.</p>
    @endif

    <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">
      <tr><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#5a5e66;">Kode Reservasi</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:700;">{{ $reservation->kode }}</td></tr>
      <tr><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#5a5e66;">Layanan</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;">{{ $reservation->service->nama }}</td></tr>
      <tr><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#5a5e66;">Kendaraan</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;">{{ ucfirst($reservation->vehicle->jenis) }} · {{ $reservation->vehicle->plat_nomor }}</td></tr>
      <tr><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#5a5e66;">Jadwal</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;">{{ $reservation->tanggal->translatedFormat('l, j F Y') }}, {{ $reservation->jam }} WIB</td></tr>
      <tr><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#5a5e66;">Nominal</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;">Rp{{ number_format($reservation->nominalBayar(), 0, ',', '.') }}</td></tr>
      <tr><td style="padding:8px 0;color:#5a5e66;">Status Pembayaran</td><td style="padding:8px 0;text-align:right;font-weight:600;">{{ $reservation->paymentLabel() }}</td></tr>
    </table>

    <p style="margin:20px 0 0;">
      <a href="{{ route('riwayat') }}" style="display:inline-block;background:#b5121b;color:#ffffff;text-decoration:none;font-weight:600;padding:10px 18px;border-radius:6px;">Lihat Riwayat Reservasi</a>
    </p>
    <p style="margin:20px 0 0;font-size:12px;color:#5a5e66;">LED Speed #9thGarage · Senin–Sabtu, 08.00–16.00 WIB</p>
  </div>
</body>
</html>
