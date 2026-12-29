@php
    $orderedPostTypes = \Illuminate\Support\Facades\Schema::hasTable('acf_post_types')
        ? \App\Models\AcfPostType::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
        : collect();
    $defaultIcons = [
        'banners' => 'fa-solid fa-images',
        'blog' => 'fa-solid fa-newspaper',
        'services' => 'fa-solid fa-briefcase',
        'faqs' => 'fa-solid fa-circle-question',
        'testimonials' => 'fa-solid fa-quote-left',
    ];
@endphp

@foreach($orderedPostTypes as $pt)
    @php
        $key = $pt->post_type_key;
        $icon = $pt->menu_icon ?: ($defaultIcons[$key] ?? 'fa-solid fa-thumbtack');
    @endphp

    @if($pt->is_builtin && $key === 'banners' && $authUser?->canAccessModule('banners') && \App\Support\ContentPermalink::isModuleEnabled('banners'))
        @php $bannersActive = request()->routeIs('admin.banners.*'); @endphp
        <a class="sidebar-item has-submenu {{ $bannersActive ? 'active' : '' }}" href="{{ route('admin.banners.index') }}" aria-expanded="{{ $bannersActive ? 'true' : 'false' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $pt->plural_label ?: 'Banners' }}</span>
            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu {{ $bannersActive ? 'show' : '' }}" id="menuBanners">
            <ul class="sidebar-submenu-list">
                <li><a href="{{ route('admin.banners.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.banners.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label ?: 'Banners' }}</span></a></li>
                <li><a href="{{ route('admin.banners.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.banners.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label ?: 'Banner' }}</span></a></li>
            </ul>
        </div>
    @elseif($pt->is_builtin && $key === 'blog' && $authUser?->canAccessModule('blog') && \App\Support\ContentPermalink::isModuleEnabled('blog'))
        @php $blogActive = request()->routeIs('admin.blog.*'); @endphp
        <a class="sidebar-item has-submenu {{ $blogActive ? 'active' : '' }}" href="{{ route('admin.blog.index') }}" aria-expanded="{{ $blogActive ? 'true' : 'false' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $pt->plural_label ?: 'Blog' }}</span>
            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu {{ $blogActive ? 'show' : '' }}" id="menuBlog">
            <ul class="sidebar-submenu-list">
                <li><a href="{{ route('admin.blog.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.blog.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label ?: 'Blog' }}</span></a></li>
                <li><a href="{{ route('admin.blog.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.blog.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label ?: 'Blog' }}</span></a></li>
                @if(\App\Support\ContentPermalink::isBlogCategoryEnabled() && $authUser->canAccessModule('blog.categories'))
                    <li><a href="{{ route('admin.blog.categories') }}" class="sidebar-subitem {{ request()->routeIs('admin.blog.categories*') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Categories</span></a></li>
                @endif
                @if(\App\Support\ContentPermalink::isBlogTagEnabled() && $authUser->canAccessModule('blog.tags'))
                    <li><a href="{{ route('admin.blog.tags') }}" class="sidebar-subitem {{ request()->routeIs('admin.blog.tags*') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Tags</span></a></li>
                @endif
            </ul>
        </div>
    @elseif($pt->is_builtin && $key === 'services' && $authUser?->canAccessModule('services') && \App\Support\ContentPermalink::isModuleEnabled('services'))
        @php $servicesActive = request()->routeIs('admin.services.*'); @endphp
        <a class="sidebar-item has-submenu {{ $servicesActive ? 'active' : '' }}" href="{{ route('admin.services.index') }}" aria-expanded="{{ $servicesActive ? 'true' : 'false' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $pt->plural_label ?: 'Services' }}</span>
            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu {{ $servicesActive ? 'show' : '' }}" id="menuServices">
            <ul class="sidebar-submenu-list">
                <li><a href="{{ route('admin.services.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.services.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label ?: 'Services' }}</span></a></li>
                @if($authUser->role !== 'editor')
                    <li><a href="{{ route('admin.services.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.services.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label ?: 'Service' }}</span></a></li>
                @endif
                @if(\App\Support\ContentPermalink::isServicesCategoryEnabled() && $authUser->canAccessModule('services.categories'))
                    <li><a href="{{ route('admin.services.categories') }}" class="sidebar-subitem {{ request()->routeIs('admin.services.categories*') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Categories</span></a></li>
                @endif
            </ul>
        </div>
    @elseif($pt->is_builtin && $key === 'faqs' && $authUser?->canAccessModule('faqs') && \App\Support\ContentPermalink::isModuleEnabled('faqs'))
        @php $faqsActive = request()->routeIs('admin.faqs.*'); @endphp
        <a class="sidebar-item has-submenu {{ $faqsActive ? 'active' : '' }}" href="{{ route('admin.faqs.index') }}" aria-expanded="{{ $faqsActive ? 'true' : 'false' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $pt->plural_label ?: 'FAQs' }}</span>
            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu {{ $faqsActive ? 'show' : '' }}" id="menuFaqs">
            <ul class="sidebar-submenu-list">
                <li><a href="{{ route('admin.faqs.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.faqs.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label ?: 'FAQs' }}</span></a></li>
                <li><a href="{{ route('admin.faqs.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.faqs.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label ?: 'FAQ' }}</span></a></li>
                @if(\App\Support\ContentPermalink::isFaqCategoryEnabled() && $authUser->canAccessModule('faqs.categories'))
                    <li><a href="{{ route('admin.faqs.categories') }}" class="sidebar-subitem {{ request()->routeIs('admin.faqs.categories*') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Categories</span></a></li>
                @endif
            </ul>
        </div>
    @elseif($pt->is_builtin && $key === 'testimonials' && $authUser?->canAccessModule('testimonials') && \App\Support\ContentPermalink::isModuleEnabled('testimonials'))
        @php $testimonialsActive = request()->routeIs('admin.testimonials.*'); @endphp
        <a class="sidebar-item has-submenu {{ $testimonialsActive ? 'active' : '' }}" href="{{ route('admin.testimonials.index') }}" aria-expanded="{{ $testimonialsActive ? 'true' : 'false' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $pt->plural_label ?: 'Testimonials' }}</span>
            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu {{ $testimonialsActive ? 'show' : '' }}" id="menuTestimonials">
            <ul class="sidebar-submenu-list">
                <li><a href="{{ route('admin.testimonials.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.testimonials.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label ?: 'Testimonials' }}</span></a></li>
                <li><a href="{{ route('admin.testimonials.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.testimonials.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label ?: 'Testimonial' }}</span></a></li>
            </ul>
        </div>
    @elseif(!$pt->is_builtin && $pt->is_public)
        @php
            $cptModKey = 'cpt_' . $pt->post_type_key;
            $cptEnabled = \App\Models\Setting::get("module_enabled_{$cptModKey}", '1') === '1';
            $cptActive = request()->routeIs('admin.cpt.*') && request()->route('postType') === $pt->post_type_key;
            $cptTaxes = $pt->linkedTaxonomies();
            $cptCheckKeys = array_merge([$cptModKey], $cptTaxes->map(fn ($t) => "{$cptModKey}.{$t->taxonomy_key}")->all());
        @endphp
        @if($cptEnabled && $authUser?->canAccessAnyModule($cptCheckKeys))
            <a class="sidebar-item has-submenu {{ $cptActive ? 'active' : '' }}"
               href="{{ $authUser->canAccessModule($cptModKey) ? route('admin.cpt.index', $pt->post_type_key) : '#' }}"
               aria-expanded="{{ $cptActive ? 'true' : 'false' }}">
                <i class="{{ $icon }}"></i>
                <span>{{ $pt->plural_label }}</span>
                <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu {{ $cptActive ? 'show' : '' }}" id="menuCpt_{{ $pt->post_type_key }}">
                <ul class="sidebar-submenu-list">
                    @if($authUser->canAccessModule($cptModKey))
                        <li><a href="{{ route('admin.cpt.index', $pt->post_type_key) }}" class="sidebar-subitem {{ $cptActive && request()->routeIs('admin.cpt.index') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>All {{ $pt->plural_label }}</span></a></li>
                        <li><a href="{{ route('admin.cpt.create', $pt->post_type_key) }}" class="sidebar-subitem {{ $cptActive && request()->routeIs('admin.cpt.create') ? 'active' : '' }}"><span class="subitem-bullet"></span><span>Add New {{ $pt->singular_label }}</span></a></li>
                    @endif
                    @foreach($cptTaxes as $cptTax)
                        @if(\App\Models\Setting::get("{$cptModKey}_tax_{$cptTax->taxonomy_key}_enabled", '1') === '1' && $authUser->canAccessModule("{$cptModKey}.{$cptTax->taxonomy_key}"))
                            <li><a href="{{ route('admin.cpt.taxonomy', [$pt->post_type_key, $cptTax->taxonomy_key]) }}" class="sidebar-subitem {{ $cptActive && request()->route('taxonomy') === $cptTax->taxonomy_key ? 'active' : '' }}"><span class="subitem-bullet"></span><span>{{ $cptTax->plural_label }}</span></a></li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
@endforeach
