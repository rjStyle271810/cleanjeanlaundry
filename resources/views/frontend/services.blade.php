@extends('frontend.layout')

@section('meta_title', ($activeCategory ? $activeCategory->name . ' | Services' : 'Services') . ' | Sayo Bright Future Support')

@section('content')
@include('frontend.partials.inner-banner', [
    'page' => null,
    'crumb' => $activeCategory ? $activeCategory->name : 'Services',
    'title' => $activeCategory ? $activeCategory->name : 'Our Services',
    'subtitle' => $activeCategory?->description ?: 'Practical accommodation support and professional cleaning services.',
])

<section class="section">
  <div class="container">
    @if($services->isEmpty())
      <p class="text-muted">No services found in this category.</p>
    @else
      <div class="service-grid">
        @foreach($services as $service)
          <article class="service-card" data-reveal>
            @if(filled($service->image))
              <div class="service-photo">
                <img src="{{ asset($service->image) }}" alt="{{ $service->title }}" loading="lazy" decoding="async">
              </div>
            @endif
            <div class="service-copy">
              <h3>{{ $service->title }}</h3>
              @if(filled($service->short_description))
                <p>{{ $service->short_description }}</p>
              @endif
              <a class="text-link" href="{{ \App\Support\ContentPermalink::url($service) }}">Learn more &rarr;</a>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
@endsection
