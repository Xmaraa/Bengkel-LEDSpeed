{{-- Bintang statis. Pakai: @include('partials.stars', ['rating' => 4.5]) --}}
@php $r = (float) ($rating ?? 0); @endphp
<span class="stars" role="img" aria-label="Rating {{ rtrim(rtrim(number_format($r, 1), '0'), '.') }} dari 5">
  @for($i = 1; $i <= 5; $i++)
    <span class="st {{ $r >= $i - 0.25 ? 'on' : ($r >= $i - 0.75 ? 'half' : '') }}" aria-hidden="true">★</span>
  @endfor
</span>