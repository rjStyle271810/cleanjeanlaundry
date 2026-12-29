@extends('frontend.layout')
@section('meta_title', $article->title.' | Sayo Bright Future Support')
@section('meta_description', $article->excerpt ?? '')
@section('content')
@include('frontend.partials.inner-banner', [
    'page' => null,
    'crumb' => $article->title,
    'eyebrow' => implode(', ', $article->categoryNames()),
    'title' => $article->title,
    'subtitle' => $article->excerpt,
])
<article class="section">
    <div class="container prose stack">
        <p class="text-muted">
            @if($article->author) By {{ $article->author->display_name }} &middot; @endif
            {{ ($article->published_at ?? $article->created_at)->format('M j, Y') }}
        </p>
        @if($article->image)<img class="cms-public-image" src="{{ asset($article->image) }}" alt="{{ $article->title }}">@endif
        {!! \App\Support\RichText::render($article->content) !!}
        @if($article->tags)
            <nav class="actions" aria-label="Article tags">
                @foreach($article->tags as $tag)
                    <a class="button secondary" href="{{ route('blog.index', ['tag' => $tag]) }}">{{ $tag }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</article>
@endsection
