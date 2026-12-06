@extends('layouts.app')
@section('title', 'Pengaturan Akun')
@section('content')
<div class="akun-head">
  <div>
    <p class="eyebrow">Akun saya</p>
    <h2>Pengaturan Akun</h2>
    <p class="note" style="margin-top:.35rem">Kelola username, nama, nomor HP, dan keamanan password akun Anda.</p>
  </div>
  <div class="akun-badge-card">
    <span class="rv-avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
    <div>
      <b>{{ $user->name }} <span class="m-badge {{ $user->isOwner() ? 'm-qris' : 'm-cash' }}" style="font-size:.72rem;vertical-align:middle">{{ $user->roleLabel() }}</span></b>
      <small>{{ $user->username ? '@'.$user->username.' · ' : '' }}{{ $user->email }}</small>
    </div>
  </div>
</div>

<div class="akun-grid">
  <section class="card">
    <h3>Ganti Username &amp; Profil</h3>
    <p class="note" style="margin:.3rem 0 .9rem">Username bisa digunakan untuk masuk selain email (huruf, angka, titik, atau garis bawah).</p>

    <form method="POST" action="{{ route('akun.profil') }}">
      @csrf
      @method('PATCH')

      <label for="username">Username</label>
      <input
        id="username"
        name="username"
        type="text"
        value="{{ old('username', $user->username) }}"
        placeholder="contoh: budi.santoso"
        maxlength="30"
        autocomplete="username"
      >
      @if($errors->profile->has('username'))
        <p class="err" role="alert">{{ $errors->profile->first('username') }}</p>
      @endif

      <label for="name">Nama lengkap</label>
      <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $user->name) }}"
        required
        autocomplete="name"
      >
      @if($errors->profile->has('name'))
        <p class="err" role="alert">{{ $errors->profile->first('name') }}</p>
      @endif

      <label for="email_info">Email</label>
      <input id="email_info" type="email" value="{{ $user->email }}" disabled>

      <label for="phone">No. HP</label>
      <input
        id="phone"
        name="phone"
        inputmode="tel"
        value="{{ old('phone', $user->phone) }}"
        placeholder="08xxxxxxxxxx"
        autocomplete="tel"
      >
      @if($errors->profile->has('phone'))
        <p class="err" role="alert">{{ $errors->profile->first('phone') }}</p>
      @endif

      <button class="btn" type="submit">Simpan perubahan</button>
    </form>
  </section>

  <section class="card">
    <h3>Ganti Password</h3>
    <p class="note" style="margin:.3rem 0 .9rem">
      @if($user->google_id)
        Akun ini terhubung dengan Google. Anda dapat langsung membuat atau mengganti password baru (password saat ini boleh dikosongkan jika belum pernah dibuat).
      @else
        Gunakan password minimal 8 karakter untuk menjaga keamanan akun Anda.
      @endif
    </p>

    <form method="POST" action="{{ route('akun.password') }}">
      @csrf
      @method('PATCH')

      <label for="current_password">
        Password saat ini @if($user->google_id)<span style="font-weight:400;color:var(--muted)">(opsional untuk akun Google)</span>@endif
      </label>
      <div class="pw-wrap">
        <input
          id="current_password"
          name="current_password"
          type="password"
          @unless($user->google_id) required @endunless
          autocomplete="current-password"
        >
        @include('partials.pw-toggle')
      </div>
      @if($errors->password->has('current_password'))
        <p class="err" role="alert">{{ $errors->password->first('current_password') }}</p>
      @endif

      <label for="password">Password baru (min. 8 karakter)</label>
      <div class="pw-wrap">
        <input
          id="password"
          name="password"
          type="password"
          required
          minlength="8"
          autocomplete="new-password"
        >
        @include('partials.pw-toggle')
      </div>
      @if($errors->password->has('password'))
        <p class="err" role="alert">{{ $errors->password->first('password') }}</p>
      @endif

      <label for="password_confirmation">Ulangi password baru</label>
      <div class="pw-wrap">
        <input
          id="password_confirmation"
          name="password_confirmation"
          type="password"
          required
          minlength="8"
          autocomplete="new-password"
        >
        @include('partials.pw-toggle')
      </div>

      <button class="btn" type="submit">Ubah password</button>
    </form>
  </section>
</div>
@endsection
