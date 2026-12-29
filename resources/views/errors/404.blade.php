@php
    $services = \App\Support\ContentPermalink::isModuleEnabled('services');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Page not found | {{ \App\Models\Setting::get('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/frontend/css/not-found.css') }}">
</head>
<body>
    <header><a class="brand" href="{{ route('home') }}">{{ \App\Models\Setting::get('site_name') }}</a></header>
    <main>
        <section aria-labelledby="heading">
            <p class="code">404 &nbsp;/&nbsp; PAGE NOT FOUND</p>
            <h1 id="heading">Page not found</h1>
            <p class="message">The requested page could not be found.</p>
            <nav aria-label="Continue exploring">
                @if ($services)
                    <a class="button" href="{{ route('services.index') }}">Explore our services</a>
                @endif
                <a @class(['button' => !$services]) href="{{ route('home') }}">Back to home</a>
            </nav>
        </section>
        <img class="scene" src="{{ asset('assets/frontend/images/404-path.svg') }}" width="480" height="440" alt="">
    </main>
</body>
</html>

