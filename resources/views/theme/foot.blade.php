@if(session('clean_jean_success'))
    <div class="cj-notice" role="status">{{ session('clean_jean_success') }}</div>
@endif
@php
    $toastErrors = $errors->all();
    if (in_array(old('_form_type'), ['pickup', 'schedule'], true)) {
        $toastErrors = $errors->get('cf-turnstile-response');
    }
@endphp
@if(!empty($toastErrors))
    <div class="cj-notice cj-notice--error" role="alert">
        <ul>
            @foreach($toastErrors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@foreach(['jquery.min.js','owl.carousel.min.js','owl.carousel2.thumbs.min.js','jquery-ui.min.js','fancybox.min.js','bootstrap.min.js','bootstrap-datetimepicker.min.js','jquery.validate.min.js','custom.js'] as $script)
    @if($script === 'bootstrap-datetimepicker.min.js')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.19.1/moment.min.js"></script>
    @endif
    <script src="{{ asset('assets/js/'.$script) }}?v={{ file_exists(public_path('assets/js/'.$script)) ? filemtime(public_path('assets/js/'.$script)) : 1 }}"></script>
@endforeach
@if(old('_form_type') === 'schedule' && $errors->any())
<script>
    $(function () {
        $('.rj_popupForm').show();
        $('html').addClass('popupFormOpen');
    });
</script>
@endif
@include('theme.whatsapp')
@if(\App\Models\Setting::get('accessibility_tools_enabled', '1') === '1')
@include('theme.accessibility')
<script>
    window.PojoA11yOptions = {focusable: '', remove_link_target: '', add_role_links: '', enable_save: '1', save_expiration: '24'};
</script>
<script src="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/js/app.min.js') }}"></script>
@endif
@php
    $cjCustomJs = option_field('custom_javascript');
@endphp
@if(is_string($cjCustomJs) && trim($cjCustomJs) !== '')
    @if(preg_match('/<script\b/i', $cjCustomJs))
        {!! $cjCustomJs !!}
    @else
        <script>{!! $cjCustomJs !!}</script>
    @endif
@endif
