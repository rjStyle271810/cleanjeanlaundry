<ul @if($id) id="{{ $id }}" @endif class="{{ $class }}">
@foreach($rows->get($parent ?? '', []) as $item)
    @php($hasChildren = $rows->has($item->id))
    <li class="{{ $item->css_class }} {{ $hasChildren ? 'menu-item-has-children' : '' }}">
        <a href="{{ $resolve($item->resolved_url) }}" @if($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif>{{ $item->title }}</a>
        @if($hasChildren)
            <i class="bx bx-chevron-down sub-menu-toggle"></i>
            @include('theme.menu', ['id' => null, 'class' => 'sub-menu', 'parent' => $item->id])
        @endif
    </li>
@endforeach
</ul>
