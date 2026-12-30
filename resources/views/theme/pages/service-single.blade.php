@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [
        ['label' => $servicesLabel ?? 'Services', 'url' => route('services.index')],
        ['label' => $page->title],
    ],
])
@endsection

@section('content')
<section class="service_details section">
    <div class="container">
        <div class="row gx-xl-5" data-sticky-container>
            @php
                $serviceBody = (string) ($page->full_description ?: ($page->content ?? ''));
                $serviceBody = str_replace('http://localhost/cleanjeanlaundry_laravel/', rtrim(url('/'), '/') . '/', $serviceBody);
                $serviceBody = preg_replace('~<h2(?![^>]*\bclass=)~i', '<h2 class="heading"', $serviceBody);
                $serviceBody = preg_replace('~<ul(?![^>]*\bclass=)~i', '<ul class="listofservice"', $serviceBody);
                $serviceHeading = trim((string) ($resolved['service_heading'] ?? ''));
                $otherServicesTitle = trim((string) ($resolved['other_services_title'] ?? ''));
                $otherServicesItems = is_array($resolved['other_services_items'] ?? null) ? $resolved['other_services_items'] : [];
            @endphp
            <article class="col-lg-8">
                @if($serviceHeading !== '')
                    <h1 class="heading">{{ $serviceHeading }}</h1>
                @endif
                <div class="editor-text">{!! $serviceBody !!}</div>
                @if($otherServicesTitle !== '')
                    <p class="mt-4" style="text-align: center; font-size: 1.5em;"><strong>{{ $otherServicesTitle }}</strong></p>
                @endif
                @if(!empty($otherServicesItems))
                    <ul class="listofservice">
                        @foreach($otherServicesItems as $item)
                            @if(filled($item['title'] ?? null))
                                <li>{{ $item['title'] }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </article>
            <aside class="col-lg-4" style="align-self: flex-start;">
                <div class="stickycontent" data-sticky-sidebar>
                    @if(!empty($relatedServices) && $relatedServices->isNotEmpty())
                        <div class="linkbox">
                            <div class="title">Related Services</div>
                            <ul>
                                @foreach($relatedServices as $rel)
                                    <li>
                                        <a href="{{ \App\Support\ContentPermalink::url($rel) }}">{{ $rel->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    {!! $serviceCtaHtml ?? '' !!}
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
