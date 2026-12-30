@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
<section class="defaultpage section" style="padding: 64px 0; background: #f8fafc;">
    <div class="container">
        <div class="mx-auto text-center bg-white" style="max-width: 560px; padding: 44px 36px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 18px 45px rgba(19, 27, 25, 0.07); position: relative; overflow: hidden;">
            <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--primary-gradient, linear-gradient(90deg, #EF6D04 0%, #FFC700 100%));"></div>
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 68px; height: 68px; border-radius: 50%; background: rgba(239, 109, 4, 0.10); color: var(--secondary-color, #EF6D04); font-size: 26px;">
                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
            </div>
            <h2 class="heading mb-2" style="font-size: 26px;">Please select right template.</h2>
            <p class="text-muted mb-4" style="font-size: 15px; line-height: 1.6;">
                This page does not have the matching template assigned yet. Please choose the appropriate Page Template from the admin panel to display its content.
            </p>
            <a href="{{ route('home') }}" class="cj-btn-discover">Back to Home</a>
        </div>
    </div>
</section>
@endsection
