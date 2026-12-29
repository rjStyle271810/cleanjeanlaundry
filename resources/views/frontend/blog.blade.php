@extends('frontend.layout')
@section('meta_title', 'Blog | Sayo Bright Future Support')
@section('content')
@include('frontend.partials.inner-banner', [
    'page' => null,
    'crumb' => 'Blog',
    'title' => 'Blog',
    'subtitle' => 'Practical guides for a comfortable home and everyday living.',
])
<section class="section">
    <div class="container stack">
        <nav class="actions" aria-label="Article categories">
            <a class="button secondary" href="{{ route('blog.index') }}">All articles</a>
            @foreach($categories as $key => $label)
                <a class="button secondary" href="{{ route('blog.index', ['category' => $key]) }}" @if($category === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <div class="container blog-article-grid" style="margin-top: 1.5rem;">
        @forelse($articles as $article)
            <article class="blog-article-card">
                @if($article->image)<img src="{{ asset($article->image) }}" alt="" loading="lazy">@endif
                <div class="stack">
                    <p class="eyebrow">{{ implode(', ', $article->categoryNames()) }}</p>
                    <h2><a href="{{ \App\Support\ContentPermalink::blogUrl($article) }}">{{ $article->title }}</a></h2>
                    @if($article->excerpt)<p>{{ $article->excerpt }}</p>@endif
                </div>
            </article>
        @empty
            <p>No articles found.</p>
        @endforelse
    </div>
    @if($articles->hasPages())
        <nav class="container actions" aria-label="Article pages">
            @if($articles->previousPageUrl())<a class="button secondary" href="{{ $articles->previousPageUrl() }}">Previous</a>@endif
            @if($articles->nextPageUrl())<a class="button secondary" href="{{ $articles->nextPageUrl() }}">Next</a>@endif
        </nav>
    @endif
</section>
@endsection
