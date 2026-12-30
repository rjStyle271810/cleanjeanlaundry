@if(session('clean_jean_success'))
    <div class="cj-notice" role="status">{{ session('clean_jean_success') }}</div>
@endif
@if(session('clean_jean_warning'))
    <div class="cj-notice cj-notice--warning" role="alert">{{ session('clean_jean_warning') }}</div>
@endif
@php
    $footErrors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $toastErrors = $footErrors->all();
    if (in_array(old('_form_type'), ['pickup', 'schedule', 'newsletter'], true)) {
        $toastErrors = $footErrors->get('cf-turnstile-response');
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
@foreach(['jquery.min.js','owl.carousel.min.js','owl.carousel2.thumbs.min.js','jquery-ui.min.js','fancybox.min.js','bootstrap.min.js','bootstrap-datetimepicker.min.js','custom.js'] as $script)
    @if($script === 'bootstrap-datetimepicker.min.js')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.19.1/moment.min.js" defer></script>
    @endif
    @if($script === 'custom.js')
        <script src="{{ asset('assets/admin/js/sticky-sidebar.min.js') }}?v={{ file_exists(public_path('assets/admin/js/sticky-sidebar.min.js')) ? filemtime(public_path('assets/admin/js/sticky-sidebar.min.js')) : 1 }}" defer></script>
    @endif
    <script src="{{ asset('assets/js/'.$script) }}?v={{ file_exists(public_path('assets/js/'.$script)) ? filemtime(public_path('assets/js/'.$script)) : 1 }}" defer></script>
@endforeach
@if(session('newsletter_warning') || (old('_form_type') === 'newsletter' && $errors->any()))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('newsletterwidget-2');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
</script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.StickySidebar !== 'function') return;

        const stickyInstances = [];
        const targets = new Set([
            ...document.querySelectorAll('[data-sticky-sidebar]'),
        ]);

        let uid = 0;
        targets.forEach((sidebarEl) => {
            const container = sidebarEl.closest('[data-sticky-container]') || sidebarEl.parentElement;
            if (!container || sidebarEl.dataset.stickyInit === '1') return;

            uid++;
            const cid = container.dataset.stickyContainer || `cj-sticky-${uid}`;
            container.dataset.stickyContainer = cid;
            sidebarEl.dataset.stickyInit = '1';
            sidebarEl.style.alignSelf = 'flex-start';

            if (!sidebarEl.querySelector(':scope > .inner-wrapper-sticky')) {
                const cs = window.getComputedStyle(sidebarEl);
                const inner = document.createElement('div');
                inner.className = 'inner-wrapper-sticky';
                if (cs.display === 'flex' || cs.display === 'grid') {
                    inner.style.display = cs.display;
                    if (cs.display === 'flex') inner.style.flexDirection = cs.flexDirection || 'column';
                    if (cs.gap && cs.gap !== 'normal') inner.style.gap = cs.gap;
                }
                while (sidebarEl.firstChild) {
                    inner.appendChild(sidebarEl.firstChild);
                }
                sidebarEl.appendChild(inner);
            }

            const instance = new window.StickySidebar(sidebarEl, {
                containerSelector: `[data-sticky-container="${cid}"]`,
                innerWrapperSelector: '.inner-wrapper-sticky',
                topSpacing: 84,
                bottomSpacing: 24,
                minWidth: 992,
                resizeSensor: true,
            });
            stickyInstances.push(instance);

            if (typeof ResizeObserver === 'function') {
                let roRaf = null;
                let lastH = 0;
                const ro = new ResizeObserver(() => {
                    const h = container.offsetHeight;
                    if (Math.abs(h - lastH) < 2) return;
                    lastH = h;
                    if (roRaf) cancelAnimationFrame(roRaf);
                    roRaf = requestAnimationFrame(() => {
                        if (sidebarEl.offsetHeight + 32 < container.offsetHeight) {
                            instance.updateSticky();
                        }
                    });
                });
                ro.observe(container);
            }
        });

        if (stickyInstances.length) {
            const refreshAll = () => stickyInstances.forEach(inst => inst.updateSticky());
            document.addEventListener('shown.bs.tab', () => setTimeout(refreshAll, 50));
            document.addEventListener('shown.bs.collapse', () => setTimeout(refreshAll, 50));
            document.addEventListener('hidden.bs.collapse', () => setTimeout(refreshAll, 50));
            window.addEventListener('load', refreshAll);
        }
    });
</script>
@if(old('_form_type') === 'schedule' && isset($errors) && $errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery) {
            jQuery('.rj_popupForm').show();
            jQuery('html').addClass('popupFormOpen');
        }
    });
</script>
@endif
@include('theme.whatsapp')
@if(\App\Models\Setting::get('accessibility_tools_enabled', '1') === '1')
@include('theme.accessibility')
<script>
    window.PojoA11yOptions = {focusable: '', remove_link_target: '', add_role_links: '', enable_save: '1', save_expiration: '24'};
</script>
<script src="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/js/app.min.js') }}" defer></script>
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
