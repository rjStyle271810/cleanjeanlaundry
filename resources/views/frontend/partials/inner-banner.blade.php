@php
    $bgPath = $page?->banner_image ?: option_field('common_banner');
    $hasBg = filled($bgPath);
@endphp
<section class="page-intro section {{ $hasBg ? 'page-intro--has-bg' : '' }}"
         @if($hasBg) style="background-image: linear-gradient(rgba(255, 63, 108, 0.72), rgba(255, 63, 108, 0.78)), url('{{ asset($bgPath) }}');" @endif>
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('home') }}">Home</a>
      <span aria-hidden="true">/</span>
      <span aria-current="page">{{ $crumb ?? $title }}</span>
    </nav>
    <div class="stack">
      @if(filled($eyebrow ?? null))<p class="eyebrow">{{ $eyebrow }}</p>@endif
      <h1>{{ $title }}</h1>
      @if(filled($subtitle ?? null))
        <div>{!! \App\Support\RichText::render($subtitle) !!}</div>
      @endif
    </div>
  </div>
</section>
