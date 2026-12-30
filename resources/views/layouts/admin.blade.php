<!doctype html>
@php
    $account = auth()->user();
    $themeKey = $account->adminTheme();
    $displayMode = $account->display_mode === 'dark' ? 'dark' : 'light';
    $themePresets = array_merge(...array_values(config('admin-themes')));
    $palette = $themePresets[$themeKey] ?? [];
    $custom = $themeKey === 'custom' ? $account->custom_admin_colors : [];
    $accent = $custom['button'] ?? ($palette[1] ?? '#ff3f6c');
    $channels = array_map(fn ($channel) => hexdec($channel) / 255, str_split(substr($accent, 1), 2));
    $linear = array_map(fn ($channel) => $channel <= .04045 ? $channel / 12.92 : (($channel + .055) / 1.055) ** 2.4, $channels);
    $accentLuminance = .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2];
    $accentText = $custom && $accentLuminance > .179 ? '#000000' : '#ffffff';
    $headerFill = isset($palette[2]) ? 'linear-gradient(105deg, '.$accent.', '.$palette[2].')' : $accent;
@endphp
<html lang="en" data-bs-theme="{{ $displayMode }}" data-admin-theme="{{ $themeKey }}" data-display-mode="{{ $account->display_mode }}">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="admin-user-id" content="{{ auth()->id() }}">
    @if($account->display_mode === 'system')
        <script>
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
            const applySystemTheme = () => {
                if (document.documentElement.dataset.displayMode === 'system') {
                    document.documentElement.dataset.bsTheme = systemTheme.matches ? 'dark' : 'light';
                }
            };
            applySystemTheme();
            systemTheme.addEventListener('change', applySystemTheme);
        </script>
    @endif
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CMS &amp; Administration') | {{ \App\Models\Setting::get('site_name', 'Sayo Bright Future Support') }}</title>
    @php $adminSiteIcon = \App\Models\Setting::get('site_icon'); @endphp
    @if(!empty($adminSiteIcon))
        <link rel="icon" href="{{ \Illuminate\Support\Str::startsWith($adminSiteIcon, ['http://', 'https://']) ? $adminSiteIcon : asset($adminSiteIcon) }}">
    @endif
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/solid.min.css') }}">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Apex Shadcn + ACF Admin CSS -->
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
    @if ($themeKey !== 'default')
        <style>
            :root {
                --admin-header-fill: {{ $headerFill }};
                --brand-ink: {{ $accent }};
                --admin-header-foreground: {{ $accentText }};
                --brand-ink-hover: color-mix(in srgb, {{ $accent }}, black 16%);
                --brand-ink-subtle: color-mix(in srgb, {{ $accent }} 12%, transparent);
            }
            :root[data-bs-theme="light"] {
                --apex-bg: {{ $custom['body'] ?? "color-mix(in srgb, $accent 8%, #f8fafc)" }};
                --apex-card-bg: {{ $custom['surface'] ?? '#ffffff' }};
                --apex-text-main: {{ $custom['text'] ?? '#0f172a' }};
                --bs-body-color: var(--apex-text-main);
                --bs-body-bg: var(--apex-card-bg);
            }
        </style>
    @endif
    @stack('styles')
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar Backdrop for Mobile -->
        <div class="sidebar-backdrop d-none" id="sidebarBackdrop"></div>

        <!-- Sidebar: Vuexy Style Vertical Sidebar (Image 3) -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-brand-box">
                @php
                    $adminBrandLogo = \App\Models\Setting::get('website_logo');
                    $adminSiteTitle = \App\Models\Setting::get('site_name', 'Sayo Bright Future Support');
                    $adminBrandLogoUrl = !empty($adminBrandLogo)
                        ? (\Illuminate\Support\Str::startsWith($adminBrandLogo, ['http://', 'https://']) ? $adminBrandLogo : asset($adminBrandLogo))
                        : null;
                @endphp
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="sidebar-brand-link d-flex flex-column align-items-start text-decoration-none gap-1" title="Visit Live Site">
                    @if($adminBrandLogoUrl)
                        <img class="admin-brand-logo brand-mark" src="{{ $adminBrandLogoUrl }}" alt="{{ $adminSiteTitle }}">
                    @else
                        <span class="brand-name">{{ $adminSiteTitle }}</span>
                    @endif
                    <!-- <span class="sidebar-visit-pill">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <span>visit site</span>
                    </span> -->
                </a>
                <button type="button" id="sidebarCollapseToggle" class="sidebar-collapse-pin d-none d-lg-flex" title="Collapse Sidebar" aria-label="Collapse Sidebar" aria-pressed="false">
                    <svg data-collapse-icon width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M9 3v18"/>
                    </svg>
                    <svg data-expand-icon width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" hidden>
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M9 3v18"/>
                        <path d="m14 9 3 3-3 3"/>
                    </svg>
                </button>
            </div>

            <div class="sidebar-scrollable" id="adminSidebarAccordion">
                <div class="sidebar-category">Overview</div>
                <a href="{{ route('admin.dashboard') }}" class="sidebar-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span>Dashboard</span>
                </a>
                @php $authUser = auth()->user(); @endphp

                @if($authUser?->canAccessModule('media'))
                    <div class="sidebar-category">Assets &amp; Media</div>
                    <a href="{{ route('admin.media.index') }}" class="sidebar-item {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>Media Library</span>
                    </a>
                @endif

                @php
                    $optionsActive = request()->routeIs('admin.options.*');
                    $sidebarOptionsPages = \Illuminate\Support\Facades\Schema::hasTable('acf_options_pages')
                        ? \App\Models\AcfOptionsPage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
                        : collect();
                @endphp
                @if($sidebarOptionsPages->isNotEmpty())
                    @if($sidebarOptionsPages->count() > 1)
                        <a class="sidebar-item has-submenu {{ $optionsActive ? 'active' : '' }}"
                           href="{{ route('admin.options.index', ['slug' => $sidebarOptionsPages->first()->slug]) }}"
                           aria-expanded="{{ $optionsActive ? 'true' : 'false' }}">
                            <i class="fa-solid fa-sliders"></i>
                            <span>General Settings</span>
                            <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                        </a>
                        <div class="collapse sidebar-submenu {{ $optionsActive ? 'show' : '' }}" id="menuGeneralOptions">
                            <ul class="sidebar-submenu-list">
                                @foreach($sidebarOptionsPages as $optPage)
                                    @php $isThisOpt = $optionsActive && (request()->route('slug') === $optPage->slug || (!request()->route('slug') && $loop->first)); @endphp
                                    <li>
                                        <a href="{{ route('admin.options.index', ['slug' => $optPage->slug]) }}" class="sidebar-subitem {{ $isThisOpt ? 'active' : '' }}">
                                            <span class="subitem-bullet"></span>
                                            <span>{{ $optPage->menu_title ?: $optPage->title }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('admin.options.index', ['slug' => $sidebarOptionsPages->first()->slug]) }}" class="sidebar-item {{ $optionsActive ? 'active' : '' }}">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                            <span>General Settings</span>
                        </a>
                    @endif
                @endif

                <div class="sidebar-category">Content Architecture</div>
                @if($authUser?->canAccessModule('menus') && \App\Support\ContentPermalink::isModuleEnabled('menus'))
                    <a class="sidebar-item {{ request()->routeIs('admin.menus.*') ? 'active' : '' }}" href="{{ route('admin.menus.index') }}">
                        <i class="fa-solid fa-bars"></i>
                        <span>Navigation Menus</span>
                    </a>
                @endif

                @if($authUser?->canAccessModule('pages') && \App\Support\ContentPermalink::isModuleEnabled('pages'))
                    @php $pagesActive = request()->routeIs('admin.pages.*'); @endphp
                    <a class="sidebar-item has-submenu {{ $pagesActive ? 'active' : '' }}"
                       href="{{ route('admin.pages.index') }}"
                       aria-expanded="{{ $pagesActive ? 'true' : 'false' }}">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Pages</span>
                        <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                    </a>
                    <div class="collapse sidebar-submenu {{ $pagesActive ? 'show' : '' }}" id="menuPages">
                        <ul class="sidebar-submenu-list">
                            <li>
                                <a href="{{ route('admin.pages.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.pages.index') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>All Pages</span>
                                </a>
                            </li>
                            @if($authUser->role !== 'editor')
                                <li>
                                    <a href="{{ route('admin.pages.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.pages.create') ? 'active' : '' }}">
                                        <span class="subitem-bullet"></span>
                                        <span>Add New Page</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif

                @include('admin.partials.sidebar-post-types')

                @if($authUser?->isSuperAdmin())
                    <div class="sidebar-category">Custom Fields</div>
                    @php $acfActive = request()->routeIs('admin.acf.*'); @endphp
                    <a class="sidebar-item has-submenu {{ $acfActive ? 'active' : '' }}"
                       href="{{ route('admin.acf.index') }}"
                       aria-expanded="{{ $acfActive ? 'true' : 'false' }}">
                        <i class="fa-solid fa-sliders"></i>
                        <span>ACF</span>
                        <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                    </a>
                    <div class="collapse sidebar-submenu {{ $acfActive ? 'show' : '' }}" id="menuAcf">
                        <ul class="sidebar-submenu-list">
                            <li>
                                <a href="{{ route('admin.acf.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.acf.index', 'admin.acf.create', 'admin.acf.edit') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Field Groups</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.acf.post-types.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.acf.post-types.*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Post Types</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.acf.taxonomies.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.acf.taxonomies.*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Taxonomies</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.options.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.options.*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Options Pages</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.acf.tools.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.acf.tools.*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Tools</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                @if($authUser?->canAccessModule('inquiries') && \App\Support\ContentPermalink::isModuleEnabled('inquiries'))
                    <div class="sidebar-category">Communications</div>
                    <a class="sidebar-item {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}" href="{{ route('admin.inquiries.index') }}">
                        <i class="fa-solid fa-envelope"></i>
                        <span>Leads</span>
                    </a>
                @endif

                <div class="sidebar-category">System Settings</div>
                @if($authUser?->canAccessModule('settings'))
                    @php $settingsActive = request()->routeIs('admin.settings.*') || request()->routeIs('admin.redirects.*'); @endphp
                    <a class="sidebar-item has-submenu {{ $settingsActive ? 'active' : '' }}"
                       href="{{ route('admin.settings.index') }}"
                       aria-expanded="{{ $settingsActive ? 'true' : 'false' }}">
                        <i class="fa-solid fa-gear"></i>
                        <span>Settings &amp; Info</span>
                        <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                    </a>
                    <div class="collapse sidebar-submenu {{ $settingsActive ? 'show' : '' }}" id="menuSettings">
                        <ul class="sidebar-submenu-list">
                            <li>
                                <a href="{{ route('admin.settings.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.settings.index') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.settings.whatsapp') }}" class="sidebar-subitem {{ request()->routeIs('admin.settings.whatsapp*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>WhatsApp Chat</span>
                                </a>
                            </li>
                            @if($authUser?->isSuperAdmin())
                            <li>
                                <a href="{{ route('admin.settings.auth') }}" class="sidebar-subitem {{ request()->routeIs('admin.settings.auth*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Auth Settings</span>
                                </a>
                            </li>
                            @endif
                            <li>
                                <a href="{{ route('admin.redirects.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.redirects.*') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>301 Redirects</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                @if($authUser?->isSuperAdmin())
                    <a class="sidebar-item {{ request()->routeIs('admin.smtp.*') ? 'active' : '' }}" href="{{ route('admin.smtp.index') }}">
                        <i class="fa-solid fa-envelope-circle-check"></i>
                        <span>SMTP Configuration</span>
                    </a>

                    <a class="sidebar-item {{ request()->routeIs('admin.modules.website*') ? 'active' : '' }}" href="{{ route('admin.modules.website') }}">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span>Website Modules</span>
                    </a>
                @endif

                @php $usersActive = request()->routeIs('admin.users.*') || request()->routeIs('admin.profile.*') || request()->routeIs('admin.modules.index', 'admin.modules.edit'); @endphp
                <a class="sidebar-item has-submenu {{ $usersActive ? 'active' : '' }}"
                   href="{{ $authUser?->isSuperAdmin() ? route('admin.users.index') : route('admin.profile.show') }}"
                   aria-expanded="{{ $usersActive ? 'true' : 'false' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Users &amp; Roles</span>
                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                </a>
                <div class="collapse sidebar-submenu {{ $usersActive ? 'show' : '' }}" id="menuUsers">
                    <ul class="sidebar-submenu-list">
                        <li>
                            <a href="{{ route('admin.profile.show') }}" class="sidebar-subitem {{ request()->routeIs('admin.profile.show') ? 'active' : '' }}">
                                <span class="subitem-bullet"></span>
                                <span>My Profile</span>
                            </a>
                        </li>
                        @if($authUser?->isSuperAdmin())
                            <li>
                                <a href="{{ route('admin.users.index') }}" class="sidebar-subitem {{ request()->routeIs('admin.users.index', 'admin.users.edit', 'admin.modules.index', 'admin.modules.edit') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>All Users</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.users.create') }}" class="sidebar-subitem {{ request()->routeIs('admin.users.create') ? 'active' : '' }}">
                                    <span class="subitem-bullet"></span>
                                    <span>Add New User</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="sidebar-footer d-flex flex-column gap-2">
                <div class="d-flex align-items-center justify-content-between gap-2 px-1">
                    <a href="{{ route('admin.profile.show') }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0 flex-grow-1" title="My Profile">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle overflow-hidden flex-shrink-0 fw-bold text-white"
                              style="width: 36px; height: 36px; background: var(--brand-ink, #ff3f6c); font-size: 0.85rem;">
                            @if(auth()->user()->avatar)
                                <img src="{{ auth()->user()->avatar_url }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-dark text-truncate">{{ auth()->user()->name }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ ucfirst(auth()->user()->role) }}</div>
                        </div>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 px-2 py-1 flex-shrink-0"
                            data-bs-toggle="modal" data-bs-target="#logoutConfirmModal"
                            title="Sign Out" aria-label="Sign Out">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Body -->
        <div class="admin-main">
            <!-- Topbar -->
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle navigation" aria-controls="adminSidebar">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="m-0 fw-bold">@yield('page-title', 'Overview')</h5>
                        @yield('page-title-actions')
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn admin-toolbar-button" aria-label="Clear Laravel Cache" title="Clear Laravel Cache"
                            onclick="document.getElementById('adminCacheClearForm').submit();">
                        @include('admin.partials.toolbar-icon', ['icon' => 'refresh'])
                    </button>
                    <form id="adminCacheClearForm" method="POST" action="{{ route('admin.cache.clear') }}" class="d-none">
                        @csrf
                    </form>
                    <button type="button" class="btn admin-toolbar-button" aria-label="Search CMS" title="Search CMS (Ctrl+K)"
                            data-bs-toggle="modal" data-bs-target="#adminSearchModal">
                        @include('admin.partials.toolbar-icon', ['icon' => 'search'])
                    </button>
                    <button type="button" class="btn admin-toolbar-button" id="themeToggle" title="Toggle dark mode"
                            aria-label="Toggle dark mode" aria-pressed="{{ $displayMode === 'dark' ? 'true' : 'false' }}">
                        <span data-theme-icon="light" @if($displayMode === 'dark') hidden @endif>@include('admin.partials.toolbar-icon', ['icon' => 'sun'])</span>
                        <span data-theme-icon="dark" @if($displayMode === 'light') hidden @endif>@include('admin.partials.toolbar-icon', ['icon' => 'moon'])</span>
                    </button>
                    <a href="{{ route('admin.profile.show', ['tab' => 'appearance']) }}" class="btn admin-toolbar-button"
                       aria-label="Appearance" title="Appearance">
                        @include('admin.partials.toolbar-icon', ['icon' => 'palette'])
                    </a>

                    <!-- Vuexy-Style Notification Dropdown -->
                    @php
                        $unreadNotificationsCount = $account->notify_inquiries === false ? 0 : \App\Models\Inquiry::where('status', 'new')->count();
                        $notificationInquiries = $account->notify_inquiries === false ? collect() : \App\Models\Inquiry::latest()->take(5)->get();
                    @endphp
                    <div class="dropdown">
                        <button class="btn admin-toolbar-button admin-notification-toggle position-relative d-inline-flex align-items-center justify-content-center" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false"
                                title="Notifications" aria-label="Notifications">
                            <svg width="24" height="24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            @if($unreadNotificationsCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                                    {{ $unreadNotificationsCount }}
                                </span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-lg p-0 vuexy-notification-dropdown" style="width: 340px; border-radius: 10px; border: 1px solid var(--apex-card-border);">
                            <div class="d-flex align-items-center justify-content-between p-3 border-bottom bg-light-subtle rounded-top">
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="m-0 fw-bold">Notification</h6>
                                    <span class="badge bg-danger-subtle text-danger rounded-pill fw-semibold" style="font-size: 0.72rem;">{{ $unreadNotificationsCount }} New</span>
                                </div>
                                <form method="POST" action="{{ route('admin.inquiries.mark-all-read') }}" class="m-0" onclick="event.stopPropagation();">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-link p-0 text-primary text-decoration-none fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;" title="Mark all as read" @disabled($unreadNotificationsCount === 0)>
                                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                        <span>Mark all read</span>
                                    </button>
                                </form>
                            </div>
                            <div class="notification-list" style="max-height: 290px; overflow-y: auto;">
                                @forelse($notificationInquiries as $inq)
                                    <a href="{{ route('admin.inquiries.show', $inq->id) }}" class="d-flex align-items-start gap-3 p-3 border-bottom text-decoration-none text-dark notification-item {{ $inq->status === 'new' ? 'bg-light' : '' }}">
                                        <div class="notification-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white shadow-sm" 
                                             style="width: 36px; height: 36px; font-size: 0.8rem; background: {{ $inq->status === 'new' ? 'linear-gradient(135deg, #ff3f6c, #2a6f65)' : '#6c757d' }};">
                                            {{ strtoupper(substr($inq->name, 0, 2)) }}
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="fw-semibold small text-truncate" style="max-width: 170px;">{{ $inq->name }}</div>
                                                <small class="text-muted" style="font-size: 0.7rem;">{{ $inq->created_at->diffForHumans(null, true) }}</small>
                                            </div>
                                            <div class="text-muted small text-truncate mt-1" style="font-size: 0.75rem;">
                                                {{ $inq->service_requested ?? Str::limit($inq->message, 35) }}
                                            </div>
                                        </div>
                                        @if($inq->status === 'new')
                                            <span class="rounded-circle bg-primary flex-shrink-0 align-self-center" style="width: 7px; height: 7px;"></span>
                                        @endif
                                    </a>
                                @empty
                                    <div class="p-4 text-center text-muted small">
                                        {{ $account->notify_inquiries === false ? 'Lead alerts are off' : 'No recent inquiries' }}
                                    </div>
                                @endforelse
                            </div>
                            <div class="p-2 border-top bg-light-subtle rounded-bottom">
                                <a href="{{ route('admin.inquiries.index') }}" class="btn btn-sm btn-brand w-100 py-2 fw-semibold" style="border-radius: 6px;">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </div>

                    @include('admin.partials.account-menu')
                </div>
            </header>

            <!-- Page Content View -->
            @yield('page-banner')
            <main class="p-3 p-md-4 @yield('main-class')">
                @yield('content')
            </main>
        </div>
    </div>

    @include('admin.partials.modals')
    @include('admin.partials.search')

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Sticky Sidebar -->
    <script src="{{ asset('assets/admin/js/sticky-sidebar.min.js') }}"></script>
    <script>
        // Sidebar Toggle for Mobile
        const sidebar = document.getElementById('adminSidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const backdrop = document.getElementById('sidebarBackdrop');

        if (sidebarToggle && sidebar && backdrop) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
                backdrop.classList.toggle('d-none');
            });
            backdrop.addEventListener('click', () => {
                sidebar.classList.remove('show');
                backdrop.classList.add('d-none');
            });
        }

        // Dark/Light Mode Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        themeToggle?.addEventListener('click', async () => {
            const root = document.documentElement;
            const displayMode = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';

            themeToggle.disabled = true;
            try {
                const response = await fetch(@json(route('admin.profile.appearance')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                    body: JSON.stringify({ display_mode: displayMode }),
                });

                if (!response.ok) {
                    throw new Error('Unable to save display mode');
                }

                root.dataset.displayMode = displayMode;
                root.dataset.bsTheme = displayMode;
                themeToggle.querySelectorAll('[data-theme-icon]').forEach(icon => {
                    icon.hidden = icon.dataset.themeIcon !== displayMode;
                });
                themeToggle.setAttribute('aria-pressed', String(displayMode === 'dark'));
                const modeInput = document.querySelector(`[name="display_mode"][value="${displayMode}"]`);
                if (modeInput) modeInput.checked = true;
            } catch {
                showAdminToast('Unable to save display mode.', 'danger');
            } finally {
                themeToggle.disabled = false;
            }
        });

        // Clicking chevron arrow toggles submenu without navigating; clicking label/icon opens link
        document.querySelectorAll('.sidebar-item.has-submenu .sidebar-chevron').forEach(chevron => {
            chevron.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const trigger = this.closest('.sidebar-item.has-submenu');
                const submenu = trigger?.nextElementSibling;
                if (submenu && submenu.classList.contains('sidebar-submenu')) {
                    hideFlyout();
                    bootstrap.Collapse.getOrCreateInstance(submenu, { toggle: false }).toggle();
                }
            });
        });

        // Desktop Hover Flyout on Right Side for Non-Active, Non-Expanded Submenus
        const sidebarFlyout = document.createElement('div');
        sidebarFlyout.className = 'sidebar-flyout';
        sidebarFlyout.id = 'sidebarFlyout';
        document.body.appendChild(sidebarFlyout);

        let flyoutHideTimer = null;
        let flyoutClearTimer = null;
        function hideFlyout() {
            clearTimeout(flyoutHideTimer);
            sidebarFlyout.classList.remove('is-open');
            clearTimeout(flyoutClearTimer);
            flyoutClearTimer = setTimeout(() => {
                if (!sidebarFlyout.classList.contains('is-open')) {
                    sidebarFlyout.innerHTML = '';
                }
            }, 220);
        }
        function scheduleHideFlyout() {
            clearTimeout(flyoutHideTimer);
            flyoutHideTimer = setTimeout(hideFlyout, 140);
        }

        document.querySelectorAll('.sidebar-item').forEach(item => {
            item.addEventListener('mouseenter', () => {
                if (window.innerWidth <= 992) {
                    hideFlyout();
                    return;
                }
                const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                const hasSubmenu = item.classList.contains('has-submenu');
                const submenu = hasSubmenu ? item.nextElementSibling : null;
                const list = submenu?.querySelector('.sidebar-submenu-list');

                if (!isCollapsed && (!hasSubmenu || item.classList.contains('active') || item.classList.contains('expanded') || !list)) {
                    hideFlyout();
                    return;
                }

                const labelText = item.querySelector(':scope > span')?.textContent?.trim() || item.getAttribute('aria-label') || '';
                if (!labelText && !list) {
                    hideFlyout();
                    return;
                }

                clearTimeout(flyoutHideTimer);
                clearTimeout(flyoutClearTimer);
                sidebarFlyout.innerHTML = '';

                if (isCollapsed && labelText) {
                    const header = document.createElement('div');
                    header.className = 'px-3 py-1 fw-bold small text-dark' + (list ? ' border-bottom mb-1 pb-2' : '');
                    header.textContent = labelText;
                    sidebarFlyout.appendChild(header);
                }

                if (list) {
                    sidebarFlyout.appendChild(list.cloneNode(true));
                }

                const sidebarRect = document.getElementById('adminSidebar').getBoundingClientRect();
                const itemRect = item.getBoundingClientRect();
                const flyoutHeight = sidebarFlyout.offsetHeight || 44;
                const topPos = Math.max(10, Math.min(itemRect.top, window.innerHeight - flyoutHeight - 12));
                sidebarFlyout.style.left = `${sidebarRect.right + 6}px`;
                sidebarFlyout.style.top = `${topPos}px`;
                requestAnimationFrame(() => sidebarFlyout.classList.add('is-open'));
            });

            item.addEventListener('mouseleave', scheduleHideFlyout);
        });

        sidebarFlyout.addEventListener('mouseenter', () => clearTimeout(flyoutHideTimer));
        sidebarFlyout.addEventListener('mouseleave', scheduleHideFlyout);
        document.querySelector('.sidebar-scrollable')?.addEventListener('scroll', hideFlyout);
        window.addEventListener('resize', () => {
            if (window.innerWidth <= 992) hideFlyout();
        });

        // Sync Collapsible Menu Chevrons
        document.querySelectorAll('.sidebar-submenu').forEach(collapseEl => {
            const findTrigger = () => {
                const prev = collapseEl.previousElementSibling;
                return (prev && prev.classList.contains('has-submenu')) ? prev : document.querySelector(`[href="#${collapseEl.id}"]`);
            };
            collapseEl.addEventListener('show.bs.collapse', function () {
                const trigger = findTrigger();
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'true');
                    trigger.classList.add('expanded');
                }
            });
            collapseEl.addEventListener('hide.bs.collapse', function () {
                const trigger = findTrigger();
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.classList.remove('expanded');
                }
            });
        });
    </script>
    @stack('scripts')
    <script src="{{ asset('assets/admin/js/admin-table-reorder.js') }}?v={{ filemtime(public_path('assets/admin/js/admin-table-reorder.js')) }}" defer></script>
    <script src="{{ asset('assets/admin/js/classic-editor.js') }}?v={{ filemtime(public_path('assets/admin/js/classic-editor.js')) }}" defer></script>
    <script>
        // Global AJAX Pagination for Admin Tables (preserves URL via pushState so refresh keeps page)
        document.addEventListener('click', async function (e) {
            const link = e.target.closest('.apex-card .pagination a.page-link');
            if (!link || link.closest('#mediaPaginationWrap')) return;
            const card = link.closest('.apex-card');
            if (!card) return;

            e.preventDefault();
            const url = link.href;
            card.style.opacity = '0.6';
            try {
                const res = await fetch(url, { headers: { 'Accept': 'text/html' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const cards = Array.from(document.querySelectorAll('main .apex-card'));
                const idx = cards.indexOf(card);
                const nextCards = Array.from(doc.querySelectorAll('main .apex-card'));
                if (idx >= 0 && nextCards[idx]) {
                    card.innerHTML = nextCards[idx].innerHTML;
                    window.history.pushState({ adminAjaxPage: url }, '', url);
                    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    window.location.href = url;
                }
            } catch {
                window.location.href = url;
            } finally {
                card.style.opacity = '1';
            }
        });
    </script>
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
                const cid = container.dataset.stickyContainer || `admin-sticky-${uid}`;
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

            // Auto-generate URL-safe permalink from Title/Name until manually set or saved
            window.cmsSlugify = function (value) {
                return String(value || '')
                    .toLowerCase()
                    .normalize('NFKD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/[\s_-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            };

            document.querySelectorAll('form:not([data-no-auto-slug])').forEach(form => {
                const slugInput = form.querySelector('input[name="slug"]');
                const titleInput = form.querySelector('input[name="title"], input[name="name"]');
                if (!slugInput || !titleInput) return;

                let slugLocked = slugInput.value.trim() !== '';
                const widget = slugInput.closest('[data-permalink-widget]');
                const displayWrap = widget?.querySelector('[data-permalink-display]');
                const editorWrap = widget?.querySelector('[data-permalink-editor]');
                const slugTextEl = widget?.querySelector('[data-permalink-slug-text]');
                const linkEl = widget?.querySelector('[data-permalink-link]');
                const editBtn = widget?.querySelector('[data-permalink-edit]');
                const okBtn = widget?.querySelector('[data-permalink-ok]');
                const cancelBtn = widget?.querySelector('[data-permalink-cancel]');
                const prefix = widget?.dataset.prefix || '';
                let prevSlug = slugInput.value;

                const syncDisplay = (val) => {
                    if (slugTextEl) slugTextEl.textContent = val || 'auto-slug';
                    if (linkEl && linkEl.tagName === 'A' && val) {
                        linkEl.setAttribute('href', prefix + val);
                    }
                };

                titleInput.addEventListener('input', () => {
                    if (!slugLocked) {
                        const generated = window.cmsSlugify(titleInput.value);
                        slugInput.value = generated;
                        syncDisplay(generated);
                    }
                });

                slugInput.addEventListener('input', () => {
                    slugLocked = slugInput.value.trim() !== '';
                });

                const commitSlug = () => {
                    const raw = slugInput.value.trim();
                    if (raw === '') {
                        slugInput.value = window.cmsSlugify(titleInput.value);
                        slugLocked = false;
                    } else {
                        slugInput.value = window.cmsSlugify(raw);
                        slugLocked = slugInput.value !== '';
                    }
                    syncDisplay(slugInput.value);
                    if (displayWrap && editorWrap) {
                        displayWrap.classList.remove('d-none');
                        editorWrap.classList.add('d-none');
                    }
                };

                editBtn?.addEventListener('click', () => {
                    prevSlug = slugInput.value;
                    displayWrap?.classList.add('d-none');
                    editorWrap?.classList.remove('d-none');
                    slugInput.focus();
                    slugInput.select();
                });

                okBtn?.addEventListener('click', commitSlug);
                cancelBtn?.addEventListener('click', () => {
                    slugInput.value = prevSlug;
                    slugLocked = prevSlug.trim() !== '';
                    syncDisplay(prevSlug);
                    editorWrap?.classList.add('d-none');
                    displayWrap?.classList.remove('d-none');
                });

                slugInput.addEventListener('keydown', (e) => {
                    if (widget && e.key === 'Enter') {
                        e.preventDefault();
                        commitSlug();
                    } else if (widget && e.key === 'Escape') {
                        cancelBtn?.click();
                    }
                });

                slugInput.addEventListener('blur', () => {
                    if (!widget) {
                        const raw = slugInput.value.trim();
                        if (raw === '') {
                            slugInput.value = window.cmsSlugify(titleInput.value);
                            slugLocked = false;
                        } else {
                            slugInput.value = window.cmsSlugify(raw);
                            slugLocked = slugInput.value !== '';
                        }
                    }
                });

                form.addEventListener('submit', () => {
                    const raw = slugInput.value.trim();
                    slugInput.value = raw === ''
                        ? window.cmsSlugify(titleInput.value)
                        : window.cmsSlugify(raw);
                });
            });
        });
    </script>
    @if(session('success') || session('error') || session('warning') || session('info') || session('status') || $errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.showAdminToast !== 'function') return;

                const escapeToastHtml = (str) => {
                    const div = document.createElement('div');
                    div.textContent = str ?? '';
                    return div.innerHTML;
                };

                @if(session('success'))
                    window.showAdminToast(escapeToastHtml(@json(session('success'))), 'success');
                @endif
                @if(session('error'))
                    window.showAdminToast(escapeToastHtml(@json(session('error'))), 'danger');
                @endif
                @if(session('warning'))
                    window.showAdminToast(escapeToastHtml(@json(session('warning'))), 'warning');
                @endif
                @if(session('info') || session('status'))
                    window.showAdminToast(escapeToastHtml(@json(session('info') ?? session('status'))), 'info');
                @endif
                @if($errors->any())
                    const validationErrors = @json($errors->all());
                    if (validationErrors.length === 1) {
                        window.showAdminToast(escapeToastHtml(validationErrors[0]), 'danger');
                    } else if (validationErrors.length > 1) {
                        const listHtml = '<ul class="mb-0 ps-3">' + validationErrors.map(e => `<li>${escapeToastHtml(e)}</li>`).join('') + '</ul>';
                        window.showAdminToast(listHtml, 'danger');
                    }
                @endif
            });
        </script>
    @endif
    <script>
        (function () {
            const KEY = 'admin_sidebar_scroll_top';
            const sidebar = document.getElementById('adminSidebarAccordion');
            if (!sidebar) return;

            const saved = sessionStorage.getItem(KEY);
            if (saved !== null && !Number.isNaN(parseInt(saved, 10))) {
                sidebar.scrollTop = parseInt(saved, 10);
            }

            const saveScroll = () => {
                sessionStorage.setItem(KEY, String(sidebar.scrollTop));
            };

            sidebar.addEventListener('click', (e) => {
                if (e.target.closest('a[href]')) {
                    saveScroll();
                }
            });

            window.addEventListener('beforeunload', saveScroll);

            document.addEventListener('DOMContentLoaded', () => {
                const activeLink = sidebar.querySelector('.sidebar-subitem.active, .sidebar-item.active');
                if (activeLink) {
                    const collapseParent = activeLink.closest('.collapse');
                    if (collapseParent && !collapseParent.classList.contains('show')) {
                        collapseParent.classList.add('show');
                    }
                }
                if (saved !== null && !Number.isNaN(parseInt(saved, 10))) {
                    sidebar.scrollTop = parseInt(saved, 10);
                    requestAnimationFrame(() => {
                        sidebar.scrollTop = parseInt(saved, 10);
                    });
                } else if (activeLink) {
                    activeLink.scrollIntoView({ block: 'nearest' });
                }
            });
        })();

        (function () {
            const COLLAPSE_KEY = 'admin_sidebar_collapsed';
            const toggleBtn = document.getElementById('sidebarCollapseToggle');
            const applyCollapsed = (collapsed) => {
                document.body.classList.toggle('sidebar-collapsed', collapsed);
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
                    toggleBtn.setAttribute('title', collapsed ? 'Expand Sidebar' : 'Collapse Sidebar');
                    toggleBtn.setAttribute('aria-label', collapsed ? 'Expand Sidebar' : 'Collapse Sidebar');
                    const collapseIcon = toggleBtn.querySelector('[data-collapse-icon]');
                    const expandIcon = toggleBtn.querySelector('[data-expand-icon]');
                    if (collapseIcon) collapseIcon.hidden = collapsed;
                    if (expandIcon) expandIcon.hidden = !collapsed;
                }
            };
            if (localStorage.getItem(COLLAPSE_KEY) === '1') {
                applyCollapsed(true);
            }
            toggleBtn?.addEventListener('click', () => {
                const next = !document.body.classList.contains('sidebar-collapsed');
                applyCollapsed(next);
                localStorage.setItem(COLLAPSE_KEY, next ? '1' : '0');
            });
        })();
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });

        // Global Bootstrap 5 inline form validation (replaces native browser tooltips)
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form:not([data-native-validation])').forEach(function (form) {
                form.setAttribute('novalidate', 'novalidate');

                const clearFieldError = (el) => {
                    if (el.checkValidity()) {
                        el.classList.remove('is-invalid');
                        const container = el.closest('.input-group')?.parentElement || el.parentElement;
                        const autoFb = container?.querySelector('.invalid-feedback[data-bs-auto-feedback]');
                        if (autoFb) autoFb.remove();
                    }
                };

                form.querySelectorAll('input, select, textarea').forEach(function (el) {
                    el.addEventListener('input', () => clearFieldError(el));
                    el.addEventListener('change', () => clearFieldError(el));
                });

                form.addEventListener('submit', function (e) {
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        e.stopPropagation();

                        let firstInvalid = null;
                        form.querySelectorAll('input, select, textarea').forEach(function (el) {
                            if (!el.willValidate || el.disabled) return;
                            const container = el.closest('.input-group')?.parentElement || el.parentElement;
                            const existingAuto = container?.querySelector('.invalid-feedback[data-bs-auto-feedback]');
                            if (!el.checkValidity()) {
                                if (!firstInvalid) firstInvalid = el;
                                el.classList.add('is-invalid');
                                if (container && !container.querySelector('.invalid-feedback:not([data-bs-auto-feedback])')) {
                                    const fb = existingAuto || document.createElement('div');
                                    fb.className = 'invalid-feedback d-block';
                                    fb.setAttribute('data-bs-auto-feedback', '1');
                                    fb.textContent = el.validationMessage || 'Please check this field.';
                                    if (!existingAuto) container.appendChild(fb);
                                }
                            } else {
                                el.classList.remove('is-invalid');
                                if (existingAuto) existingAuto.remove();
                            }
                        });

                        if (firstInvalid) {
                            // If the invalid field is inside a hidden Bootstrap tab-pane, activate that tab first
                            let pane = firstInvalid.closest('.tab-pane');
                            const panesToShow = [];
                            while (pane) {
                                if (!pane.classList.contains('active') || !pane.classList.contains('show')) {
                                    panesToShow.unshift(pane);
                                }
                                pane = pane.parentElement?.closest('.tab-pane');
                            }
                            panesToShow.forEach(function (p) {
                                if (!p.id) return;
                                const trigger = document.querySelector(`[data-bs-toggle="tab"][data-bs-target="#${p.id}"], [data-bs-toggle="tab"][href="#${p.id}"]`);
                                if (trigger && window.bootstrap?.Tab) {
                                    window.bootstrap.Tab.getOrCreateInstance(trigger).show();
                                }
                            });

                            if (typeof window.showAdminToast === 'function') {
                                window.showAdminToast('Please fill in or fix the highlighted required field(s) before saving.', 'danger');
                            }

                            requestAnimationFrame(() => {
                                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                firstInvalid.focus({ preventScroll: true });
                            });
                        }
                    }
                });
            });
        });
    </script>
<style>
#cjQuickView {
    width: min(92vw, 540px);
    border: 0;
    border-radius: 16px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
    background: var(--apex-card-bg, #fff);
    color: var(--apex-text, #1e293b);
}
#cjQuickView::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
}
.cj-qv-header {
    background: var(--admin-header-fill, linear-gradient(135deg, #6366f1, #9333ea));
    color: #fff;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.cj-qv-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: .75rem;
    padding: 1.25rem;
}
.cj-qv-item {
    background: color-mix(in srgb, var(--apex-card-bg, #fff) 92%, #6366f1);
    border: 1px solid var(--apex-card-border, #e2e8f0);
    border-radius: 10px;
    padding: .75rem .9rem;
}
.cj-qv-item.is-wide { grid-column: 1 / -1; }
.cj-qv-label {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #64748b;
    margin-bottom: .25rem;
}
.cj-qv-val {
    font-size: .9rem;
    font-weight: 500;
    word-break: break-word;
}
.cj-qv-footer {
    padding: .85rem 1.25rem;
    border-top: 1px solid var(--apex-card-border, #e2e8f0);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: .5rem;
}
</style>
<dialog id="cjQuickView" aria-labelledby="cjQuickViewTitle">
    <div class="cj-qv-header">
        <div>
            <div class="small opacity-75" style="font-size:.72rem;letter-spacing:.04em;text-transform:uppercase;">Quick Preview</div>
            <h2 id="cjQuickViewTitle" class="h6 fw-bold mb-0 text-white">Details</h2>
        </div>
        <form method="dialog" class="m-0">
            <button class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">Close</button>
        </form>
    </div>
    <div id="cjQuickViewThumb" class="px-4 pt-3 d-none"></div>
    <div class="cj-qv-grid" id="cjQuickViewFields"></div>
    <div class="cj-qv-footer">
        <div id="cjQuickViewActions" class="d-flex gap-2"></div>
        <form method="dialog" class="m-0">
            <button class="btn btn-sm btn-outline-secondary">Done</button>
        </form>
    </div>
</dialog>
<script>
    document.addEventListener('click', event => {
        const dialog = document.querySelector('#cjQuickView');
        if (event.target === dialog) {
            dialog.close();
            return;
        }
        const trigger = event.target.closest('[data-cj-quick-view]');
        if (!trigger) return;

        const row = trigger.closest('tr');
        const headers = row.closest('table').tHead.rows[0].cells;
        const fields = document.querySelector('#cjQuickViewFields');
        const thumbWrap = document.querySelector('#cjQuickViewThumb');
        const actionsWrap = document.querySelector('#cjQuickViewActions');
        const titleEl = document.querySelector('#cjQuickViewTitle');
        fields.replaceChildren();
        thumbWrap.replaceChildren();
        thumbWrap.classList.add('d-none');
        actionsWrap.replaceChildren();

        const titleLink = row.querySelector('.cms-list-title, a.fw-semibold');
        titleEl.textContent = titleLink ? titleLink.textContent.trim() : 'Record Details';

        const editLink = row.querySelector('a.cms-action-edit');
        if (editLink) {
            const a = document.createElement('a');
            a.href = editLink.href;
            a.className = 'btn btn-sm btn-brand';
            a.textContent = 'Edit';
            actionsWrap.appendChild(a);
        }
        const viewLink = row.querySelector('a.cms-action-view');
        if (viewLink) {
            const a = document.createElement('a');
            a.href = viewLink.href;
            a.target = '_blank';
            a.rel = 'noopener';
            a.className = 'btn btn-sm btn-outline-secondary';
            a.textContent = 'Open Live';
            actionsWrap.appendChild(a);
        }

        const img = row.querySelector('img');
        if (img && img.src) {
            const preview = document.createElement('img');
            preview.src = img.src;
            preview.alt = titleEl.textContent;
            preview.className = 'rounded border';
            preview.style.cssText = 'max-height:90px;max-width:100%;object-fit:cover;';
            thumbWrap.appendChild(preview);
            thumbWrap.classList.remove('d-none');
        }

        for (const cell of row.cells) {
            const label = headers[cell.cellIndex]?.textContent.trim();
            if (!label || ['actions', 'thumb', 'thumbnail'].includes(label.toLowerCase())) continue;

            const content = cell.cloneNode(true);
            content.querySelectorAll('button, form, input, .cms-row-actions, .row-actions').forEach(element => element.remove());
            const value = content.textContent.trim().replace(/\s+/g, ' ');
            if (!value) continue;

            const item = document.createElement('div');
            item.className = 'cj-qv-item' + (value.length > 48 ? ' is-wide' : '');
            const lbl = document.createElement('div');
            lbl.className = 'cj-qv-label';
            lbl.textContent = label;
            const val = document.createElement('div');
            val.className = 'cj-qv-val';
            val.textContent = value;
            item.append(lbl, val);
            fields.appendChild(item);
        }
        dialog.showModal();
    });
</script>
</body>
</html>




