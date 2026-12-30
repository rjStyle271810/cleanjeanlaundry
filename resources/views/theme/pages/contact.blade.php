@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
<section class="contactpage section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="form_wrap">
                    {!! $tokens['%%CJ_CONTACT_FORM_HEADER%%'] ?? '' !!}
                    @include('theme.components.pickup-form', [
                        'action' => 'pickup',
                        'idPrefix' => 'pickup',
                        'timePickerId' => 'time_picker',
                        'timeInputId' => 'timePicker',
                    ])
                </div>
            </div>
            {!! $tokens['%%CJ_CONTACT_SIDEBAR%%'] ?? '' !!}
        </div>
    </div>
</section>
@endsection
