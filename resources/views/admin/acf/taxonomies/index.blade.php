@extends('layouts.admin')

@section('title', 'Taxonomies | ACF')
@section('page-title', 'Taxonomies')
@section('page-title-actions')
    <a href="{{ route('admin.acf.taxonomies.create') }}" class="btn btn-sm btn-outline-brand">+ Add New</a>
@endsection

@section('content')
@include('admin.acf.partials.subnav')

<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach(['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive', 'trash' => 'Trash'] as $stKey => $stLabel)
                <a href="{{ route('admin.acf.taxonomies.index', ['status' => $stKey, 'search' => $search]) }}"
                   class="btn btn-sm {{ $status === $stKey ? 'btn-brand' : 'btn-outline-secondary' }}">
                    {{ $stLabel }} <span class="badge bg-white text-dark ms-1">{{ $counts[$stKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.acf.taxonomies.index') }}" class="d-flex align-items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width: 220px;" placeholder="Search taxonomies...">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
            </form>
            <a href="{{ route('admin.acf.taxonomies.create') }}" class="btn btn-sm btn-brand">
                <i class="fa-solid fa-plus me-1"></i> Add Taxonomy
            </a>
        </div>
    </div>

    @if($taxonomies->isEmpty())
        <div class="apex-card-body text-center py-5">
            <div class="mb-3 text-muted opacity-50">
                <i class="fa-solid fa-tags fa-3x"></i>
            </div>
            <h5 class="fw-bold mb-1">Add Your First Taxonomy</h5>
            <p class="text-muted small mb-3">Create custom categories or tags and link them to your Post Types.</p>
            <a href="{{ route('admin.acf.taxonomies.create') }}" class="btn btn-brand">
                <i class="fa-solid fa-plus me-1"></i> Add Taxonomy
            </a>
        </div>
    @else
        <div class="apex-table-container">
            <table class="table apex-table cms-post-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Key</th>
                        <th>Post Types</th>
                        <th>Hierarchical</th>
                        <th class="text-end pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($taxonomies as $tax)
                        <tr>
                            <td>
                                <a href="{{ $status === 'trash' ? '#' : route('admin.acf.taxonomies.edit', $tax) }}" class="fw-semibold text-decoration-none text-dark">
                                    {{ $tax->plural_label }}
                                </a>
                                <div class="cms-row-actions small mt-1 d-flex flex-wrap align-items-center gap-2">
                                    @if($status === 'trash')
                                        <form method="POST" action="{{ route('admin.acf.taxonomies.restore', $tax->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 text-success text-decoration-none small">Restore</button>
                                        </form>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.acf.taxonomies.force-delete', $tax->id) }}" class="d-inline"
                                              onsubmit="event.preventDefault(); showCustomConfirm('Delete Permanently', 'Delete {{ addslashes($tax->plural_label) }} permanently?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small cms-action-delete">Delete Permanently</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.acf.taxonomies.edit', $tax) }}" class="text-decoration-none cms-action-edit">Edit</a>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.acf.taxonomies.destroy', $tax) }}" class="d-inline"
                                              onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash', 'Move {{ addslashes($tax->plural_label) }} to Trash?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small cms-action-delete">Trash</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td><code>{{ $tax->taxonomy_key }}</code></td>
                            <td>
                                @forelse((array) $tax->post_types as $ptKey)
                                    <span class="badge bg-light text-dark border">{{ $ptKey }}</span>
                                @empty
                                    <span class="text-muted small">—</span>
                                @endforelse
                            </td>
                            <td>{{ $tax->hierarchical ? 'Yes (Category)' : 'No (Tag)' }}</td>
                            <td class="text-end pe-3">
                                @if($status !== 'trash')
                                    <form method="POST" action="{{ route('admin.acf.taxonomies.toggle', $tax) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="border-0 bg-transparent p-0" style="cursor: pointer;" title="Click to toggle status">
                                            <span class="status-pill {{ $tax->is_active ? 'published' : 'draft' }}">
                                                {{ $tax->is_active ? 'Active' : 'Inactive' }}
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
        @if($taxonomies->hasPages())
            <div class="apex-card-footer">{{ $taxonomies->links() }}</div>
        @endif
    @endif
</div>
@endsection
