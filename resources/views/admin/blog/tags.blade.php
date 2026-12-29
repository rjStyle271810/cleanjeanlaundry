@extends('layouts.admin')

@section('title', 'Tags')
@section('page-title', 'Tags')

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <!-- Left Column: Add Tag (Matching Image 3) -->
    <div class="col-lg-4" data-sticky-sidebar>
        <div class="apex-card">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">Add Tag</h2>
            </div>
            <div class="apex-card-body p-3">
                <form method="POST" action="{{ route('admin.blog.tags.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="tag-name">Name</label>
                        <input type="text" id="tag-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="191">
                        <small class="text-muted d-block mt-1">The name is how it appears on your site.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="tag-slug">Slug</label>
                        <input type="text" id="tag-slug" name="slug" class="form-control" value="{{ old('slug') }}" maxlength="191">
                        <small class="text-muted d-block mt-1">The &ldquo;slug&rdquo; is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="tag-description">Description</label>
                        <textarea id="tag-description" name="description" class="form-control" rows="4">{{ old('description') }}</textarea>
                        <small class="text-muted d-block mt-1">The description is not prominent by default; however, some themes may show it.</small>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">Add Tag</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Tags Table (Matching Image 3) -->
    <div class="col-lg-8">
        <div class="apex-card">
            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('admin.blog.tags', ['status' => 'all', 's' => $search]) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $tags->total() }}</span>
                    </a>
                    <a href="{{ route('admin.blog.tags', ['status' => 'trash', 's' => $search]) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('admin.blog.tags') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
                        <input type="text" name="s" class="form-control form-control-sm" placeholder="Search tags..." value="{{ $search ?? '' }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                        @if($search)
                            <a href="{{ route('admin.blog.tags', ['status' => $status ?? 'all']) }}" class="btn btn-sm btn-link text-decoration-none">Clear</a>
                        @endif
                    </form>
                    @include('admin.partials.screen-options', ['screenId' => 'blog_tags', 'mode' => 'button'])
                </div>
            </div>
            @include('admin.partials.screen-options', [
                'screenId' => 'blog_tags',
                'mode' => 'panel',
                'columns' => ['description' => 'Description', 'slug' => 'Slug', 'count' => 'Count'],
            ])

            <div class="apex-card-body p-0">
                <div class="table-responsive">
                    @php $canReorderTags = ($status ?? 'all') !== 'trash' && \App\Support\ModuleOrdering::isReorderEnabledForTarget('blog_tags'); @endphp
                    <table class="table apex-table align-middle mb-0" data-screen-table="blog_tags">
                        <thead>
                            <tr>
                                @if($canReorderTags)<th style="width: 32px;" class="ps-2" aria-label="Reorder"></th>@endif
                                <th style="width: 32px;" class="ps-3">
                                    <input type="checkbox" class="form-check-input" id="select-all-tags">
                                </th>
                                <th scope="col" style="min-width: 200px;">Name</th>
                                <th data-screen-col="description" scope="col" style="min-width: 260px; width: 38%;">Description</th>
                                <th data-screen-col="slug" scope="col" class="text-nowrap">Slug</th>
                                <th data-screen-col="count" scope="col" class="text-end pe-3">Count</th>
                            </tr>
                        </thead>
                        <tbody @if($canReorderTags) data-reorder-url="{{ route('admin.content.reorder', 'blog_tags') }}" @endif>
                            @forelse($tags as $tag)
                                @php
                                    $postCount = $tag->posts_count;
                                @endphp
                                <tr data-row-id="{{ $tag->id }}">
                                    @if($canReorderTags)
                                        <td class="ps-2 text-muted text-center" style="width: 32px;">
                                            <span class="cms-row-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; user-select: none;">&#8942;&#8942;</span>
                                        </td>
                                    @endif
                                    <td class="ps-3">
                                        <input type="checkbox" class="form-check-input tag-select-checkbox" value="{{ $tag->id }}">
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.blog.tags.edit', $tag) }}" class="fw-semibold text-decoration-none">
                                            {{ $tag->name }}
                                        </a>
                                        <div class="cms-row-actions d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                            @if(($status ?? 'all') === 'trash')
                                                <form method="POST" action="{{ route('admin.blog.tags.restore', $tag->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link text-success p-0 small">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.blog.tags.force-delete', $tag->id) }}" class="d-inline"
                                                      onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently?', 'This cannot be undone.', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small">Delete Permanently</button>
                                                </form>
                                            @else
                                                <a href="{{ route('admin.blog.tags.edit', $tag) }}">Edit</a>
                                                <form method="POST" action="{{ route('admin.blog.tags.destroy', $tag) }}" class="d-inline"
                                                      onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash?', 'Move this tag to Trash?', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small">Trash</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-screen-col="description" class="text-muted small">
                                        {{ $tag->description ? Str::limit($tag->description, 90) : '—' }}
                                    </td>
                                    <td data-screen-col="slug" class="text-nowrap">
                                        <code class="text-muted" style="font-size: 0.82rem;">{{ $tag->slug }}</code>
                                    </td>
                                    <td data-screen-col="count" class="text-end pe-3">
                                        @if($postCount > 0)
                                            <a href="{{ route('admin.blog.index', ['tag' => $tag->slug]) }}" class="badge bg-brand-subtle text-brand border text-decoration-none fw-bold px-2 py-1" title="View {{ $postCount }} {{ Str::plural('post', $postCount) }}">
                                                {{ $postCount }}
                                            </a>
                                        @else
                                            <span class="text-muted small">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No tags found. Create your first tag on the left.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($tags->hasPages())
                <div class="p-3 border-top">
                    {{ $tags->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('select-all-tags');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.tag-select-checkbox').forEach(cb => cb.checked = selectAll.checked);
        });
    }
});
</script>
@endsection
