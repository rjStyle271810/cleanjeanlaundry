<div class="row rowGap g-4">
@foreach($posts as $post)
    <?php
        $image = $images->get($post->image);
        $url = \App\Support\ContentPermalink::blogUrl($post);
        $shortDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($post->excerpt ?: $post->content))));
        $btnLabel = filled($label ?? null) ? $label : 'View Details';
    ?>
    <div class="col-lg-6">
        <div class="rj_box blogBox">
            @if($image)
                <figure class="rj_img">
                    <a href="{{ $url }}" class="d-block">
                        <img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->title }}">
                    </a>
                </figure>
            @endif
            <div class="rj_text">
                <div class="bloginfo d-flex align-items-center">
                    @if($post->published_at)<div class="blogdate">{{ $post->published_at->format('j M, Y') }}</div>@endif
                    <span class="author-name">{{ $byline }}</span>
                </div>
                <a href="{{ $url }}" class="subheading">{{ $post->title }}</a>
                @if($shortDesc !== '')
                    <p class="mt-2 mb-0">{{ \Illuminate\Support\Str::limit($shortDesc, 120) }}</p>
                @endif
            </div>
            <a href="{{ $url }}" class="cj-btn-more">{{ $btnLabel }}</a>
        </div>
    </div>
@endforeach
</div>
@if($posts->hasPages())
    <?php
        $current = $posts->currentPage();
        $last = $posts->lastPage();
        $start = max(2, $current - 1);
        $end = min($last - 1, $current + 1);
    ?>
    <div class="pagination" aria-label="Blog pages">
        @if($posts->onFirstPage())
            <span class="prev page-numbers disabled" aria-disabled="true" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></span>
        @else
            <a class="prev page-numbers" href="{{ $posts->previousPageUrl() }}" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></a>
        @endif

        @if($current === 1)
            <span aria-current="page" class="page-numbers current">1</span>
        @else
            <a class="page-numbers" href="{{ $posts->url(1) }}">1</a>
        @endif

        @if($start > 2)
            <span class="page-numbers dots">&hellip;</span>
        @endif

        @for($i = $start; $i <= $end; $i++)
            @if($i === $current)
                <span aria-current="page" class="page-numbers current">{{ $i }}</span>
            @else
                <a class="page-numbers" href="{{ $posts->url($i) }}">{{ $i }}</a>
            @endif
        @endfor

        @if($end < $last - 1)
            <span class="page-numbers dots">&hellip;</span>
        @endif

        @if($last > 1)
            @if($current === $last)
                <span aria-current="page" class="page-numbers current">{{ $last }}</span>
            @else
                <a class="page-numbers" href="{{ $posts->url($last) }}">{{ $last }}</a>
            @endif
        @endif

        @if($posts->hasMorePages())
            <a class="next page-numbers" href="{{ $posts->nextPageUrl() }}" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></a>
        @else
            <span class="next page-numbers disabled" aria-disabled="true" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></span>
        @endif
    </div>
@endif
