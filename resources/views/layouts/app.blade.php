<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#9b0f17">
<title>@yield('title', 'Reservasi') – LED Speed #9thGarage</title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'light'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}?v=13">
</head>
<body class="@yield('body_class')">
@php
  $instagramUrl = 'https://www.instagram.com/ledspeed_9th?lqvp=dHhmY2N0YW5jOGQ5';
  $tiktokUrl = 'https://www.tiktok.com/@ledspeed9th?_r=1&_t=ZS-9BwlkJ0EBmC';
  $gmapsUrl = 'https://maps.app.goo.gl/5xihvaeztJssq1am6';
  $waFootNum = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($waFootNum, '0')) $waFootNum = '62'.substr($waFootNum, 1);
  $waFootDisplay = str_starts_with($waFootNum, '62') ? '0'.substr($waFootNum, 2) : $waFootNum;
  $waFootDisplay = preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $waFootDisplay);
  $isAuth = auth()->check();
  $authUser = auth()->user();
  $isStaff = $isAuth && $authUser->canAccessAdminPanel();
  $isSuperAdmin = $isAuth && $authUser->isSuperAdmin();
  $isOwner = $isAuth && $authUser->isOwner();
  $ic = [
    'home' => 'M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z',
    'bag' => 'M18 6h-2a4 4 0 00-8 0H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2zm-6-2a2 2 0 012 2h-4a2 2 0 012-2z',
    'cal' => 'M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm0 16H5V10h14v10z',
    'hist' => 'M13 3a9 9 0 00-9 9H1l3.9 3.9.1.1L9 12H6a7 7 0 117 7c-1.9 0-3.7-.8-4.9-2.1l-1.4 1.4A9 9 0 1013 3zm-1 5v5l4.3 2.5.7-1.2-3.5-2V8z',
    'build' => 'M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z',
    'shield' => 'M12 1L3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4z',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z',
    'list' => 'M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v-2zM7 7v2h14V7H7z',
    'star' => 'M12 17.3l6.2 3.7-1.6-7 5.4-4.7-7.2-.6L12 2 9.2 8.7 2 9.3l5.4 4.7-1.6 7z',
    'out' => 'M17 7l-1.4 1.4 2.6 2.6H9v2h9.2l-2.6 2.6L17 17l5-5-5-5zM4 5h8V3H4a2 2 0 00-2 2v14a2 2 0 002 2h8v-2H4V5z',
  ];
  $icon = fn ($n) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'.$ic[$n].'"/></svg>';

  // [label, ikon, route, pola aktif, label pendek]
  $nav = [['Beranda','home','home','home','Beranda']];
  if (! $isStaff) {
    $nav[] = ['Layanan','list','layanan','layanan','Layanan'];
    $nav[] = ['Produk','bag','produk','produk','Produk'];
    $nav[] = ['Reservasi','cal','reservasi.create','reservasi.*','Reservasi'];
    if ($isAuth) $nav[] = ['Riwayat','hist','riwayat','riwayat*','Riwayat'];
    $nav[] = ['Ulasan','star','ulasan','ulasan','Ulasan'];
  } else {
    if (! $isOwner) {
      $nav[] = ['Reservasi','cal','reservasi.create','reservasi.*','Reservasi'];
    }
    $nav[] = [$isOwner ? 'Panel Owner' : 'Panel Admin','shield','admin.reservasi','admin.reservasi*',$isOwner ? 'Owner' : 'Admin'];
    $nav[] = ['Riwayat','hist','riwayat','riwayat*','Riwayat'];
    if ($isSuperAdmin || $isOwner) {
      $nav[] = [$isOwner ? 'Data Layanan' : 'Kelola Layanan','build','admin.layanan','admin.layanan*','Layanan'];
      $nav[] = [$isOwner ? 'Data Produk' : 'Kelola Produk','bag','admin.produk','admin.produk*','Produk'];
    }
    $nav[] = ['Ulasan','star','admin.ulasan','admin.ulasan*','Ulasan'];
  }

  // Menu bawah HP dibatasi maks 6 item agar tetap lega (logo kiri atas selalu menuju Beranda)
  $bottom = collect($nav)
    ->reject(fn ($i) => $isSuperAdmin && $i[2] === 'home')
    ->values();
@endphp

<header class="top"><div class="bar">
  <a class="brand" href="{{ route('home') }}" aria-label="LED Speed #9thGarage">
    <img class="logo-l" src="{{ asset('assets/logo-light.png') }}?v=2" alt="LED Speed #9thGarage" width="843" height="160">
    <img class="logo-d" src="{{ asset('assets/logo-dark.png') }}?v=2" alt="" width="824" height="160">
  </a>
  <nav class="dnav" aria-label="Menu utama">
    @foreach($nav as $i)
      <a href="{{ route($i[2]) }}" @if(request()->routeIs($i[3])) aria-current="page" @endif>{{ $i[0] }}</a>
    @endforeach
  </nav>
  <div class="hact">
    @auth
      <a class="pill desk" href="{{ route('akun.edit') }}" @if(request()->routeIs('akun.*')) aria-current="page" @endif title="Pengaturan akun ({{ auth()->user()->username ? '@'.auth()->user()->username : auth()->user()->name }})">Akun</a>
      <a class="theme mob-only" href="{{ route('akun.edit') }}" @if(request()->routeIs('akun.*')) aria-current="page" @endif aria-label="Pengaturan Akun" title="Pengaturan Akun">{!! $icon('user') !!}</a>
      <form class="desk" method="POST" action="{{ route('logout') }}">@csrf<button class="pill" type="submit" title="{{ auth()->user()->name }}">Keluar</button></form>
      <form class="mob-only" method="POST" action="{{ route('logout') }}">@csrf<button class="theme" type="submit" aria-label="Keluar" title="Keluar ({{ auth()->user()->name }})">{!! $icon('out') !!}</button></form>
    @else
      <a class="pill desk" href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
      <a class="pill solid desk" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
    @endauth
    @if($isStaff)
      <a class="theme" href="{{ route('produk') }}" @if(request()->routeIs('produk')) aria-current="page" @endif aria-label="Katalog Produk Publik" title="Katalog Produk Publik">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1 1 0 0020 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
      </a>
    @endif
    <button class="theme" id="themeBtn" type="button" aria-label="Ganti mode gelap / terang">
      <svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 109 9c0-.5 0-1-.1-1.4A5.5 5.5 0 0113.4 3.1 9 9 0 0012 3z"/></svg>
      <svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7a5 5 0 100 10 5 5 0 000-10zM11 1h2v3h-2V1zm0 19h2v3h-2v-3zM1 11h3v2H1v-2zm19 0h3v2h-3v-2zM4.2 5.6l1.4-1.4 2.1 2.1-1.4 1.4-2.1-2.1zm12.1 12.1l1.4-1.4 2.1 2.1-1.4 1.4-2.1-2.1zM5.6 19.8l-1.4-1.4 2.1-2.1 1.4 1.4-2.1 2.1zM17.7 7.7l-1.4-1.4 2.1-2.1 1.4 1.4-2.1 2.1z"/></svg>
    </button>
  </div>
</div></header>

<main class="@yield('main_class')">
  @if(session('ok'))<div class="flash ok" role="status">{{ session('ok') }}</div>@endif
  @if(session('error'))<div class="flash bad" role="alert">{{ session('error') }}</div>@endif
  @yield('content')
</main>

<footer class="foot"><div class="foot-in">
  <div class="foot-brand">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('assets/logo-light.png') }}?v=2" alt="LED Speed #9thGarage" width="843" height="160"></a>
    <p class="foot-meta">Senin–Sabtu, 08.00–16.00 WIB · Minggu tutup<br>WhatsApp: <a href="https://wa.me/{{ $waFootNum }}" target="_blank" rel="noopener noreferrer">{{ $waFootDisplay }}</a> · <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer">Lihat rute di Google Maps</a></p>
  </div>
  <div class="foot-links">
    <a href="{{ route('layanan') }}">Layanan</a>
    <a href="{{ route('produk') }}">Produk</a>
    @unless($isOwner)
      <a href="{{ route('reservasi.create') }}">Reservasi</a>
    @endunless
    <a href="{{ route('ulasan') }}">Ulasan</a>
    <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer">Instagram</a>
    <a href="{{ $tiktokUrl }}" target="_blank" rel="noopener noreferrer">TikTok</a>
  </div>
</div></footer>

{{-- Navigasi bawah (HP) --}}
<nav class="bnav" aria-label="Menu bawah">
  @foreach($bottom as $i)
    <a href="{{ route($i[2]) }}" @if(request()->routeIs($i[3])) aria-current="page" @endif>{!! $icon($i[1]) !!}<span>{{ $i[4] }}</span></a>
  @endforeach
  @guest
    <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{!! $icon('user') !!}<span>Masuk</span></a>
  @endguest
</nav>

@include('partials.wa-widget')

<script>document.getElementById('themeBtn').addEventListener('click',function(){var d=document.documentElement,n=d.dataset.theme==='dark'?'light':'dark';d.dataset.theme=n;try{localStorage.setItem('theme',n)}catch(e){}});document.addEventListener('click',function(e){var b=e.target.closest('.pw-toggle');if(!b)return;var inp=b.parentElement&&b.parentElement.querySelector('input');if(!inp)return;var show=inp.type==='password';inp.type=show?'text':'password';b.setAttribute('aria-pressed',show?'true':'false');b.setAttribute('aria-label',show?'Sembunyikan password':'Lihat password');});</script>
@stack('scripts')
</body>
</html>