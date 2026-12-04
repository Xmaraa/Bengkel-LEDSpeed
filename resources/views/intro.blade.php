<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>LED Speed #9thGarage – Bengkel Motor</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;1,600;1,700&family=Barlow:wght@400;500;600&display=swap">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<link rel="stylesheet" href="{{ asset('css/intro.css') }}">
</head>
<body class="intro-page">

<main class="intro">
  <div class="intro-inner">
    <img class="intro-logo" src="{{ asset('assets/logo.jpg') }}" alt="LED Speed #9thGarage" width="686" height="176">

    <p class="status {{ $buka ? 'on' : 'off' }}" role="status">
      <span class="dot" aria-hidden="true"></span>
      {{ $buka ? 'Buka sekarang' : 'Tutup saat ini' }}
      <span class="status-jam">· Senin–Sabtu 08.00–16.00 WIB</span>
    </p>

    <h1>Ganti ban, oli, dan <em>servis.</em></h1>
    <p class="intro-lead">
      Selamat datang di LED Speed #9thGarage. Lihat daftar harga ban, oli, dan sparepart,
      lalu pesan jam servis tanpa antre lama.
    </p>

    <div class="intro-cta">
      <a class="btn link" href="{{ route('home') }}">Masuk ke beranda</a>
      <a class="btn link ghost" href="{{ route('reservasi.create') }}">Reservasi sekarang</a>
    </div>

    <ul class="intro-facts">
      <li><b>2 kendaraan</b> per jam</li>
      <li><b>Minggu</b> tutup</li>
      <li>Harga <b>jelas</b> sebelum datang</li>
    </ul>
  </div>
</main>

</body>
</html>
