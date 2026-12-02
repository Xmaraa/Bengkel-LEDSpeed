<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#d81f26">
<title>@yield('title', 'Reservasi') – LED Speed #9thGarage</title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'light'}catch(e){}</script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;1,600;1,700&family=Barlow:wght@400;500;600&display=swap">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
@php
  $isAuth = auth()->check();
  $isAdmin = $isAuth && auth()->user()->isAdmin();
  $ic = [
    'home' => 'M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z',
    'bag' => 'M18 6h-2a4 4 0 00-8 0H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2zm-6-2a2 2 0 012 2h-4a2 2 0 012-2z',
    'cal' => 'M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm0 16H5V10h14v10z',
    'hist' => 'M13 3a9 9 0 00-9 9H1l3.9 3.9.1.1L9 12H6a7 7 0 117 7c-1.9 0-3.7-.8-4.9-2.1l-1.4 1.4A9 9 0 1013 3zm-1 5v5l4.3 2.5.7-1.2-3.5-2V8z',
    'build' => 'M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z',
    'shield' => 'M12 1L3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4z',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-2.7 0-8 1.3-8 4v2h16v-2c0-2.7-5.3-4-8-4z',
    'out' => 'M17 7l-1.4 1.4 2.6 2.6H9v2h9.2l-2.6 2.6L17 17l5-5-5-5zM4 5h8V3H4a2 2 0 00-2 2v14a2 2 0 002 2h8v-2H4V5z',
  ];
  $icon = fn ($n) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'.$ic[$n].'"/></svg>';

  // [label, ikon, route, pola aktif, label pendek]
  $nav = [['Beranda','home','home','home','Beranda'], ['Produk & Harga','bag','produk','produk','Produk'], ['Reservasi','cal','reservasi.create','reservasi.*','Reservasi']];
  if ($isAuth && ! $isAdmin) $nav[] = ['Riwayat','hist','riwayat','riwayat*','Riwayat'];
  if ($isAdmin) {
    $nav[] = ['Admin','shield','admin.reservasi','admin.reservasi*','Admin'];
    $nav[] = ['Layanan','build','admin.layanan','admin.layanan*','Layanan'];
    $nav[] = ['Kelola Produk','bag','admin.produk','admin.produk*','Produk'];
  }
  $bottom = collect($nav)->reject(fn ($i) => $isAdmin && in_array($i[2], ['produk', 'reservasi.create']))->values();
@endphp

<header class="top"><div class="bar">
  <a class="brand" href="{{ route('home') }}"><img src="{{ asset('assets/logo.jpg') }}" alt="LED Speed #9thGarage" width="686" height="176"></a>
  <nav class="dnav" aria-label="Menu utama">
    @foreach($nav as $i)
      <a href="{{ route($i[2]) }}" @if(request()->routeIs($i[3])) aria-current="page" @endif>{{ $i[0] }}</a>
    @endforeach
  </nav>
  <div class="hact">
    @auth
      <form class="desk" method="POST" action="{{ route('logout') }}">@csrf<button class="pill" type="submit">Keluar ({{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }})</button></form>
    @else
      <a class="pill desk" href="{{ route('login') }}">Masuk</a>
      <a class="pill solid desk" href="{{ route('register') }}">Daftar</a>
    @endauth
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
  <a class="brand" href="{{ route('home') }}"><img src="{{ asset('assets/logo.jpg') }}" alt="LED Speed #9thGarage" width="686" height="176"></a>
  <p>Senin–Sabtu, 08.00–16.00 WIB<br>Minggu tutup</p>
  <div class="foot-links"><a href="{{ route('produk') }}">Produk &amp; Harga</a><a href="{{ route('reservasi.create') }}">Reservasi</a></div>
</div></footer>

{{-- Navigasi bawah (HP) --}}
<nav class="bnav" aria-label="Menu bawah">
  @foreach($bottom as $i)
    <a href="{{ route($i[2]) }}" @if(request()->routeIs($i[3])) aria-current="page" @endif>{!! $icon($i[1]) !!}<span>{{ $i[4] }}</span></a>
  @endforeach
  @auth
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{!! $icon('out') !!}<span>Keluar</span></button></form>
  @else
    <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{!! $icon('user') !!}<span>Masuk</span></a>
  @endauth
</nav>

<script>document.getElementById('themeBtn').addEventListener('click',function(){var d=document.documentElement,n=d.dataset.theme==='dark'?'light':'dark';d.dataset.theme=n;try{localStorage.setItem('theme',n)}catch(e){}});</script>
@stack('scripts')
</body>
</html>
