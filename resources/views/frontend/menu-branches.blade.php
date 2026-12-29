@foreach($menuItemsByParent->get($parentId, []) as $link)
    @continue(!\App\Support\ContentPermalink::isUrlVisible($link->resolved_url))
    @if($isFooter)
        <li @if(!empty($link->css_class)) class="{{ $link->css_class }}" @endif>
            <a href="{{ $link->resolved_url }}" target="{{ $link->target }}" @if(!empty($link->css_class)) class="{{ $link->css_class }}" @endif>{{ $link->title }}</a>
            @if($menuItemsByParent->has($link->id))
                <ul class="footer-submenu">
                    @include('frontend.menu-branches', ['parentId' => $link->id, 'depth' => $depth + 1])
                </ul>
            @endif
        </li>
    @else
        @if($menuItemsByParent->has($link->id))
            <details class="nav-submenu{{ !empty($link->css_class) ? ' ' . $link->css_class : '' }}">
                <summary>{{ $link->title }}</summary>
                <div class="dropdown-sub">
                    @if($link->resolved_url !== '#')
                        <a href="{{ $link->resolved_url }}" target="{{ $link->target }}" @if(!empty($link->css_class)) class="{{ $link->css_class }}" @endif>{{ $link->title }}</a>
                    @endif
                    @include('frontend.menu-branches', ['parentId' => $link->id, 'depth' => $depth + 1])
                </div>
            </details>
        @else
            <a href="{{ $link->resolved_url }}" target="{{ $link->target }}" @if(!empty($link->css_class)) class="{{ $link->css_class }}" @endif>{{ $link->title }}</a>
        @endif
    @endif
@endforeach
