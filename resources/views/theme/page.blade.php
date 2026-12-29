<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ ($page->meta_title ?? null) ?: $page->title }}</title>
    @if(filled($page->meta_description ?? null))
    <meta name="description" content="{{ $page->meta_description }}">
    @endif
    {!! $headHtml ?? '' !!}
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive.css') }}">
</head>
<body>
@if(is_string($cjBodyScript = option_field('body_script')) && trim($cjBodyScript) !== '')
{!! $cjBodyScript !!}
@endif
    <main class="container section">
        <a href="{{ route('home') }}">{{ \App\Models\Setting::get('site_name') }}</a>
        <h1 class="heading">{{ $page->title }}</h1>
        @if(isset($image))
            <img class="img-fluid" src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->title }}">
        @endif
        <div class="editor-text">{!! \App\Support\RichText::render($page->content ?? $page->full_description ?? '') !!}</div>
        {!! $listing ?? '' !!}
    </main>
    {!! \App\Support\Turnstile::scriptTag() !!}
</body>
</html>

