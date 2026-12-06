@php
  $heroVideo = file_exists(public_path('assets/hero.mp4'));
  $heroImg = collect(['hero.jpg', 'hero.jpeg', 'hero.webp', 'hero.png'])->first(fn ($f) => file_exists(public_path('assets/'.$f)));
@endphp
@if($heroImg || $heroVideo)
<div class="h-media" aria-hidden="true">
  @if($heroImg)<img src="{{ asset('assets/'.$heroImg) }}" alt="">@endif
  @if($heroVideo)<video autoplay muted loop playsinline @if($heroImg) poster="{{ asset('assets/'.$heroImg) }}" @endif><source src="{{ asset('assets/hero.mp4') }}" type="video/mp4"></video>@endif
</div>
@endif
