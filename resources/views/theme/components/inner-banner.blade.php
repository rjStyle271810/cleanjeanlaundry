@php
    $bannerStyle = $bannerStyle ?? 'background: linear-gradient(135deg, #2d0b3a 0%, #6a1b5d 50%, #9b2c6f 100%) !important;';
    $bannerInner = $bannerInner ?? '';
    $crumbs = $crumbs ?? [];
@endphp
<div class="inner-banner" style="{{ $bannerStyle }}">
    <div class="bannerwrap">
        <div class="container">
            <div class="bannertext">{!! $bannerInner !!}</div>
        </div>
    </div>
</div>
<div class="breadcrumb">
    <div class="container">
        <ul>
            <li><a href="{{ route('home') }}">Home</a></li>
            @foreach($crumbs as $crumb)
                @if(!empty($crumb['url']))
                    <li><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                @else
                    <li class="current">{{ $crumb['label'] }}</li>
                @endif
            @endforeach
        </ul>
    </div>
</div>
