@if(session('clean_jean_success'))
    <div class="cj-notice" role="status">{{ session('clean_jean_success') }}</div>
@endif
@if($errors->any())
    <div class="cj-notice cj-notice--error" role="alert">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@foreach(['jquery.min.js','owl.carousel.min.js','owl.carousel2.thumbs.min.js','jquery-ui.min.js','fancybox.min.js','bootstrap.min.js','bootstrap-datetimepicker.min.js','jquery.validate.min.js','custom.js'] as $script)
    @if($script === 'bootstrap-datetimepicker.min.js')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.19.1/moment.min.js"></script>
    @endif
    <script src="{{ asset('assets/js/'.$script) }}"></script>
@endforeach
@include('theme.whatsapp')
@if(\App\Models\Setting::get('accessibility_tools_enabled', '1') === '1')
@include('theme.accessibility')
<script>
    window.PojoA11yOptions = {focusable: '', remove_link_target: '', add_role_links: '', enable_save: '1', save_expiration: '24'};
</script>
<script src="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/js/app.min.js') }}"></script>
@endif
