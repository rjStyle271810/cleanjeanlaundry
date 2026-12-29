<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-3 border-bottom">
    <nav class="nav nav-pills gap-2">
        <a href="{{ route('admin.acf.index') }}"
           class="nav-link py-1.5 px-3 small fw-semibold {{ request()->routeIs('admin.acf.index', 'admin.acf.create', 'admin.acf.edit') ? 'active' : '' }}">
            <i class="fa-solid fa-layer-group me-2"></i>Field Groups
        </a>
        <a href="{{ route('admin.acf.post-types.index') }}"
           class="nav-link py-1.5 px-3 small fw-semibold {{ request()->routeIs('admin.acf.post-types.*') ? 'active' : '' }}">
            <i class="fa-solid fa-cubes me-2"></i>Post Types
        </a>
        <a href="{{ route('admin.acf.taxonomies.index') }}"
           class="nav-link py-1.5 px-3 small fw-semibold {{ request()->routeIs('admin.acf.taxonomies.*') ? 'active' : '' }}">
            <i class="fa-solid fa-tags me-2"></i>Taxonomies
        </a>
        <a href="{{ route('admin.options.index') }}"
           class="nav-link py-1.5 px-3 small fw-semibold {{ request()->routeIs('admin.options.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders me-2"></i>Options Pages
        </a>
        <a href="{{ route('admin.acf.tools.index') }}"
           class="nav-link py-1.5 px-3 small fw-semibold {{ request()->routeIs('admin.acf.tools.*') ? 'active' : '' }}">
            <i class="fa-solid fa-screwdriver-wrench me-2"></i>Tools
        </a>
    </nav>
    @yield('acf-subnav-actions')
</div>
