@php
    $currentPath = trim((string) parse_url(url()->current(), PHP_URL_PATH), '/');
    $normalizePath = fn (string $u) => preg_replace('~^service/~', \App\Support\ContentPermalink::baseSlug('services') . '/', trim((string) parse_url($u, PHP_URL_PATH), '/'));
@endphp
<ul @if($id) id="{{ $id }}" @endif class="{{ $class }}">
@foreach($rows->get($parent ?? '', []) as $item)
    @php
        $hasChildren = $rows->has($item->id);
        $itemUrl = $resolve($item->resolved_url);
        $isCurrent = $normalizePath($itemUrl) === $normalizePath(url()->current());
        $hasActiveChild = false;
        if ($hasChildren) {
            foreach ($rows->get($item->id, []) as $child) {
                if ($normalizePath($resolve($child->resolved_url)) === $normalizePath(url()->current())) {
                    $hasActiveChild = true;
                    break;
                }
            }
        }
    @endphp
    <li class="{{ $item->css_class }} {{ $hasChildren ? 'menu-item-has-children' : '' }} {{ $isCurrent ? 'current-menu-item current_page_item' : '' }} {{ $hasActiveChild ? 'current-menu-ancestor' : '' }}">
        <a href="{{ $itemUrl }}" @if($isCurrent) aria-current="page" @endif @if($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif>{{ $item->title }}</a>
        @if($hasChildren)
            <i class="fa-solid fa-chevron-down sub-menu-toggle" aria-hidden="true"></i>
            @include('theme.menu', ['id' => null, 'class' => 'sub-menu', 'parent' => $item->id])
        @endif
    </li>
@endforeach
</ul>
