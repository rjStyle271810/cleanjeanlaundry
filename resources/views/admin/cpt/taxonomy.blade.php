@extends('layouts.admin')

@section('title', $taxonomy->plural_label . ' | ' . $postType->plural_label)
@section('page-title', $taxonomy->plural_label)

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <div class="col-lg-5" data-sticky-sidebar>
        <div class="apex-card mb-4">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">Add New {{ $taxonomy->singular_label }}</h2>
            </div>
            <div class="apex-card-body p-3">
                <form method="POST" action="{{ route('admin.cpt.taxonomy.store', [$postType->post_type_key, $taxonomy->taxonomy_key]) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="name">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required maxlength="191">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="slug">Slug</label>
                        <input type="text" class="form-control" id="slug" name="slug" maxlength="191" placeholder="auto-slug">
                    </div>
                    @if($taxonomy->hierarchical)
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="parent_id">Parent</label>
                            <select class="form-select" id="parent_id" name="parent_id">
                                <option value="">None</option>
                                @foreach($terms as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-brand w-100 py-2">Add {{ $taxonomy->singular_label }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="apex-card">
            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('admin.cpt.taxonomy', [$postType->post_type_key, $taxonomy->taxonomy_key, 'status' => 'all']) }}" class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $terms->count() }}</span>
                    </a>
                    <a href="{{ route('admin.cpt.taxonomy', [$postType->post_type_key, $taxonomy->taxonomy_key, 'status' => 'trash']) }}" class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
            </div>
            <div class="apex-card-body p-0">
                <div class="table-responsive">
                    <table class="table apex-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" style="min-width: 200px;">Name</th>
                                <th scope="col">Description</th>
                                <th scope="col" class="text-nowrap">Slug</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($terms as $term)
                                @php $isDefault = $taxonomy->hierarchical && (($defaultCategoryId ?? null) === $term->id); @endphp
                                <tr>
                                    <td>
                                        <span class="fw-semibold">{{ $term->name }}</span>
                                        @if($isDefault)
                                            <span class="badge bg-brand-subtle text-brand border ms-1" style="font-size: 0.68rem;">Default</span>
                                        @endif
                                        <div class="cms-row-actions d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                            @if(($status ?? 'all') === 'trash')
                                                <form method="POST" action="{{ route('admin.cpt.taxonomy.restore', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link text-success p-0 small">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.cpt.taxonomy.force-delete', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}" class="d-inline" onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently', 'Permanently delete this item?', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small">Delete Permanently</button>
                                                </form>
                                            @else
                                                <details class="d-inline-block text-start">
                                                    <summary class="btn btn-link p-0 small cms-action-edit">Edit</summary>
                                                    <form method="POST" action="{{ route('admin.cpt.taxonomy.update', [$postType->post_type_key, $taxonomy->taxonomy_key, $term]) }}" class="d-grid gap-2 p-2 mt-1 border rounded bg-light">
                                                        @csrf @method('PUT')
                                                        <label class="small fw-semibold">Name<input name="name" value="{{ $term->name }}" class="form-control form-control-sm" required></label>
                                                        <label class="small fw-semibold">Slug<input name="slug" value="{{ $term->slug }}" class="form-control form-control-sm" required></label>
                                                        <label class="small fw-semibold">Description<textarea name="description" class="form-control form-control-sm">{{ $term->description }}</textarea></label>
                                                        @if(($taxonomy->is_public ?? true) && ($taxonomy->publicly_queryable ?? true))
                                                            <label class="small fw-semibold">SEO Title<input name="meta_title" value="{{ $term->meta_title }}" class="form-control form-control-sm" maxlength="255"></label>
                                                            <label class="small fw-semibold">Meta Description<textarea name="meta_description" class="form-control form-control-sm" rows="2">{{ $term->meta_description }}</textarea></label>
                                                            <label class="small fw-semibold">Focus Keyphrase<input name="meta_keywords" value="{{ $term->meta_keywords }}" class="form-control form-control-sm" maxlength="255"></label>
                                                            <label class="small fw-semibold">Canonical URL<input name="canonical_url" value="{{ $term->canonical_url }}" class="form-control form-control-sm" maxlength="255"></label>
                                                            <label class="small fw-semibold">Page Index
                                                                <select name="page_index" class="form-select form-select-sm">
                                                                    <option value="1" @selected(($term->page_index ?? true) == true)>Yes</option>
                                                                    <option value="0" @selected(($term->page_index ?? true) == false)>No (noindex, nofollow)</option>
                                                                </select>
                                                            </label>
                                                        @endif
                                                        <button class="btn btn-sm btn-brand">Save</button>
                                                    </form>
                                                </details>
                                                @if($postType->publicly_queryable && $taxonomy->is_public && $taxonomy->publicly_queryable)
                                                    <a class="cms-action-view" href="{{ route('clean-jean.custom-category', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->slug]) }}" target="_blank" rel="noopener">View</a>
                                                @endif
                                                @unless($isDefault)
                                                    @if($taxonomy->hierarchical)
                                                        <form method="POST" action="{{ route('admin.cpt.taxonomy.make-default', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-link text-secondary p-0 small">Make Default</button>
                                                        </form>
                                                    @endif
                                                    <form method="POST" action="{{ route('admin.cpt.taxonomy.destroy', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link text-danger p-0 small cms-action-delete">Trash</button>
                                                    </form>
                                                @endunless
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-muted small">{{ \Illuminate\Support\Str::limit($term->description, 80) ?: '—' }}</td>
                                    <td><code>{{ $term->slug }}</code></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No {{ strtolower($taxonomy->plural_label) }} yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection



