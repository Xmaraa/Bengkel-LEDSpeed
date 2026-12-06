@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="card auth">
  <h2>Daftar akun</h2>
  <form method="POST" action="{{ route('register.proses') }}">
    @csrf
    <label for="name">Nama lengkap</label>
    <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
    <label for="phone">No. HP</label>
    <input id="phone" name="phone" inputmode="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required autocomplete="tel">
    <label for="password">Password (min. 8 karakter)</label>
    <div class="pw-wrap">
      <input id="password" name="password" type="password" required autocomplete="new-password">
      @include('partials.pw-toggle')
    </div>
    <label for="password_confirmation">Ulangi password</label>
    <div class="pw-wrap">
      <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
      @include('partials.pw-toggle')
    </div>
    @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
    <button class="btn" type="submit">Daftar</button>
  </form>
  <div class="or">ATAU</div>
  <a class="btn-google" href="{{ route('google.redirect') }}">
    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 01-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/><path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.9l-3.88-3c-1.07.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.26v3.1A12 12 0 0012 24z"/><path fill="#FBBC05" d="M5.27 14.29A7.2 7.2 0 014.9 12c0-.79.14-1.56.37-2.29V6.61H1.26A12 12 0 000 12c0 1.94.46 3.77 1.26 5.39l4.01-3.1z"/><path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 001.26 6.61l4.01 3.1C6.22 6.86 8.87 4.75 12 4.75z"/></svg>
    <span>Daftar dengan Google</span>
  </a>
  <p class="note">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
