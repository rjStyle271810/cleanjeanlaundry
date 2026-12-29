@extends('layouts.admin')

@section('title', $postType->plural_label)
@section('page-title', $postType->plural_label)
@section('page-title-actions')
    <a href="{{ route('admin.cpt.create', $postType->post_type_key) }}" class="btn btn-sm btn-outline-brand">+ Add New {{ $postType->singular_label }}</a>
@endsection

@section('content')
<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach(['all' => 'All', 'published' => 'Published', 'draft' => 'Draft', 'trash' => 'Trash'] as $stKey => $stLabel)
                <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => $stKey, 'search' => $search]) }}"
                   class="btn btn-sm {{ $status === $stKey ? 'btn-brand' : 'btn-outline-secondary' }}">
                    {{ $stLabel }} <span class="badge bg-white text-dark ms-1">{{ $counts[$stKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.cpt.index', $postType->post_type_key) }}" class="d-flex align-items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width: 220px;" placeholder="Search {{ strtolower($postType->plural_label) }}...">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
            </form>
            @include('admin.partials.screen-options', ['screenId' => 'cpt_' . $postType->post_type_key, 'mode' => 'button'])
            <a href="{{ route('admin.cpt.create', $postType->post_type_key) }}" class="btn btn-sm btn-brand">
                <i class="fa-solid fa-plus me-1"></i> Add {{ $postType->singular_label }}
            </a>
        </div>
    </div>
    @include('admin.partials.screen-options', [
        'screenId' => 'cpt_' . $postType->post_type_key,
        'mode' => 'panel',
        'columns' => [],
        'showPerPage' => true,
        'perPage' => $entries->perPage(),
    ])

    <div class="px-3 py-2">
        @include('admin.partials.screen-options', ['screenId' => 'cpt_'.$postType->post_type_key, 'columns' => ['slug' => 'Slug', 'status' => 'Status', 'date' => 'Date'], 'showPerPage' => true])
    </div>
    <div class="apex-table-container">
        <table data-screen-table="cpt_{{ $postType->post_type_key }}" class="table apex-table align-middle mb-0">
            <thead>
                <tr>
                    <th>
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'title') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Title <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'title') }}"></i>
                        </a>
                    </th>
                    <th>
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'slug') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Slug <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'slug') }}"></i>
                        </a>
                    </th>
                    <th>
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'status') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Status <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'status') }}"></i>
                        </a>
                    </th>
                    <th>
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'date') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Date <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'date') }}"></i>
                        </a>
                    </th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($entry->image)
                                    <img src="{{ asset($entry->image) }}" alt="" class="rounded" style="width: 36px; height: 36px; object-fit: cover;">
                                @endif
                                <div>
                                    <a href="{{ $status === 'trash' ? '#' : route('admin.cpt.edit', [$postType->post_type_key, $entry->id]) }}" class="fw-semibold text-decoration-none">
                                        {{ $entry->title }}
                                    </a>
                                </div>
                            </div>
                        </td>
                        <td data-screen-col="slug"><code>{{ $entry->slug }}</code></td>
                        <td>
                            <span data-screen-col="status" class="badge {{ $entry->status === 'published' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                                {{ ucfirst($entry->status) }}
                            </span>
                        </td>
                        <td data-screen-col="date" class="small text-muted">{{ $entry->updated_at?->format('M j, Y') }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if($status === 'trash')
                                    <form method="POST" action="{{ route('admin.cpt.restore', [$postType->post_type_key, $entry->id]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.cpt.force-delete', [$postType->post_type_key, $entry->id]) }}" onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently', 'Permanently delete this item?', () => this.submit());">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete Permanently</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.cpt.edit', [$postType->post_type_key, $entry->id]) }}" class="btn btn-sm btn-outline-brand">Edit</a>
                                    @if($postType->publicly_queryable && $entry->status === 'published' && !$entry->isScheduled())
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('clean-jean.custom-entry', [$postType->post_type_key, $entry->slug]) }}" target="_blank" rel="noopener">View</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.cpt.destroy', [$postType->post_type_key, $entry->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Trash</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">No {{ strtolower($postType->plural_label) }} found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($entries->hasPages())
        <div class="apex-card-footer">{{ $entries->links() }}</div>
    @endif
</div>
@endsection



