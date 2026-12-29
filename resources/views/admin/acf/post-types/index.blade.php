@extends('layouts.admin')

@section('title', 'Post Types | ACF')
@section('page-title', 'Post Types')
@section('page-title-actions')
    <a href="{{ route('admin.acf.post-types.create') }}" class="btn btn-sm btn-outline-brand">+ Add New</a>
@endsection

@section('content')
@include('admin.acf.partials.subnav')

<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach(['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive', 'trash' => 'Trash'] as $stKey => $stLabel)
                <a href="{{ route('admin.acf.post-types.index', ['status' => $stKey, 'search' => $search]) }}"
                   class="btn btn-sm {{ $status === $stKey ? 'btn-brand' : 'btn-outline-secondary' }}">
                    {{ $stLabel }} <span class="badge bg-white text-dark ms-1">{{ $counts[$stKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.acf.post-types.index') }}" class="d-flex align-items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width: 220px;" placeholder="Search post types...">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
            </form>
            <a href="{{ route('admin.acf.post-types.create') }}" class="btn btn-sm btn-brand">
                <i class="fa-solid fa-plus me-1"></i> Add Post Type
            </a>
        </div>
    </div>

    @if($postTypes->isEmpty())
        <div class="apex-card-body text-center py-5">
            <div class="mb-3 text-muted opacity-50">
                <i class="fa-solid fa-thumbtack fa-3x"></i>
            </div>
            <h5 class="fw-bold mb-1">Add Your First Post Type</h5>
            <p class="text-muted small mb-3">Expand the functionality of your CMS beyond standard posts and pages with custom post types.</p>
            <a href="{{ route('admin.acf.post-types.create') }}" class="btn btn-brand">
                <i class="fa-solid fa-plus me-1"></i> Add Post Type
            </a>
        </div>
    @else
        <div class="apex-table-container">
            <table class="table apex-table cms-post-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Key</th>
                        <th>Taxonomies</th>
                        <th>URL Base / Queryable</th>
                        <th class="text-end pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($postTypes as $pt)
                        <tr>
                            <td>
                                <a href="{{ $status === 'trash' ? '#' : route('admin.acf.post-types.edit', $pt) }}" class="fw-semibold text-decoration-none text-dark">
                                    {{ $pt->plural_label }}
                                </a>
                                <div class="cms-row-actions small mt-1 d-flex flex-wrap align-items-center gap-2">
                                    @if($status === 'trash')
                                        <form method="POST" action="{{ route('admin.acf.post-types.restore', $pt->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 text-success text-decoration-none small">Restore</button>
                                        </form>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.acf.post-types.force-delete', $pt->id) }}" class="d-inline"
                                              onsubmit="event.preventDefault(); showCustomConfirm('Delete Permanently', 'Delete {{ addslashes($pt->plural_label) }} permanently?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small cms-action-delete">Delete Permanently</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.acf.post-types.edit', $pt) }}" class="text-decoration-none cms-action-edit">Edit</a>
                                        <span class="text-muted">|</span>
                                        <a href="{{ route('admin.cpt.index', $pt->post_type_key) }}" class="text-decoration-none cms-action-view">Entries</a>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.acf.post-types.destroy', $pt) }}" class="d-inline"
                                              onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash', 'Move {{ addslashes($pt->plural_label) }} to Trash?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small cms-action-delete">Trash</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td><code>{{ $pt->post_type_key }}</code></td>
                            <td>
                                @forelse((array) $pt->taxonomies as $taxKey)
                                    <span class="badge bg-light text-dark border">{{ $taxKey }}</span>
                                @empty
                                    <span class="text-muted small">—</span>
                                @endforelse
                            </td>
                            <td>
                                @if($pt->publicly_queryable)
                                    <span class="badge bg-success-subtle text-success border">Publicly Queryable</span>
                                    <small class="text-muted d-block mt-1">{{ $pt->url_mode === 'slug_only' ? '/post-name' : '/' . $pt->effectiveBaseSlug() }} ({{ $pt->url_mode }})</small>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Not Queryable (404)</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($status !== 'trash')
                                    <form method="POST" action="{{ route('admin.acf.post-types.toggle', $pt) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="border-0 bg-transparent p-0" style="cursor: pointer;" title="Click to toggle status">
                                            <span class="status-pill {{ $pt->is_active ? 'published' : 'draft' }}">
                                                {{ $pt->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </button>
                                    </form>
                                @else
                                    <span class="status-pill closed">Trashed</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($postTypes->hasPages())
            <div class="apex-card-footer">
                {{ $postTypes->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
