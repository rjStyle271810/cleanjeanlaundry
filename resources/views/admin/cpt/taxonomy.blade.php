@extends('layouts.admin')

@section('title', $taxonomy->plural_label . ' | ' . $postType->plural_label)
@section('page-title', $taxonomy->plural_label)

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <div class="col-lg-4" data-sticky-sidebar>
        <div class="apex-card">
            <div class="apex-card-header"><h6 class="fw-bold m-0">Add New {{ $taxonomy->singular_label }}</h6></div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.cpt.taxonomy.store', [$postType->post_type_key, $taxonomy->taxonomy_key]) }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold" for="name">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required maxlength="191">
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="slug">Slug</label>
                        <input type="text" class="form-control" id="slug" name="slug" maxlength="191" placeholder="auto-slug">
                    </div>
                    @if($taxonomy->hierarchical)
                        <div>
                            <label class="form-label fw-semibold" for="parent_id">Parent</label>
                            <select class="form-select" id="parent_id" name="parent_id">
                                <option value="">None</option>
                                @foreach($terms as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label fw-semibold" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-brand">Add {{ $taxonomy->singular_label }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="apex-card">
            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold m-0">{{ $taxonomy->plural_label }}</h6>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.cpt.taxonomy', [$postType->post_type_key, $taxonomy->taxonomy_key, 'status' => 'all']) }}" class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $terms->count() }}</span>
                    </a>
                    <a href="{{ route('admin.cpt.taxonomy', [$postType->post_type_key, $taxonomy->taxonomy_key, 'status' => 'trash']) }}" class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
            </div>
            <div class="apex-table-container">
                <table class="table apex-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($terms as $term)
                            @php $isDefault = $taxonomy->hierarchical && (($defaultCategoryId ?? null) === $term->id); @endphp
                            <tr>
                                <td class="fw-semibold">
                                    {{ $term->name }}
                                    @if($isDefault)
                                        <span class="badge bg-brand-subtle text-brand border ms-1" style="font-size: 0.68rem;">Default</span>
                                    @endif
                                </td>
                                <td><code>{{ $term->slug }}</code></td>
                                <td class="text-end">
                                    @if(($status ?? 'all') === 'trash')
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('admin.cpt.taxonomy.restore', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cpt.taxonomy.force-delete', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}" onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently', 'Permanently delete this item?', () => this.submit());">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete Permanently</button>
                                            </form>
                                        </div>
                                    @else
                                        <details class="d-inline-block text-start">
                                            <summary class="btn btn-sm btn-outline-primary">Edit</summary>
                                            <form method="POST" action="{{ route('admin.cpt.taxonomy.update', [$postType->post_type_key, $taxonomy->taxonomy_key, $term]) }}" class="d-grid gap-2 p-2">
                                                @csrf @method('PUT')
                                                <label>Name<input name="name" value="{{ $term->name }}" class="form-control" required></label>
                                                <label>Slug<input name="slug" value="{{ $term->slug }}" class="form-control" required></label>
                                                <label>Description<textarea name="description" class="form-control">{{ $term->description }}</textarea></label>
                                                @if(($taxonomy->is_public ?? true) && ($taxonomy->publicly_queryable ?? true))
                                                    <label>SEO Title<input name="meta_title" value="{{ $term->meta_title }}" class="form-control" maxlength="255"></label>
                                                    <label>Meta Description<textarea name="meta_description" class="form-control" rows="2">{{ $term->meta_description }}</textarea></label>
                                                    <label>Focus Keyphrase<input name="meta_keywords" value="{{ $term->meta_keywords }}" class="form-control" maxlength="255"></label>
                                                    <label>Canonical URL<input name="canonical_url" value="{{ $term->canonical_url }}" class="form-control" maxlength="255"></label>
                                                    <label>Page Index
                                                        <select name="page_index" class="form-select">
                                                            <option value="1" @selected(($term->page_index ?? true) == true)>Yes</option>
                                                            <option value="0" @selected(($term->page_index ?? true) == false)>No (noindex, nofollow)</option>
                                                        </select>
                                                    </label>
                                                @endif
                                                <button class="btn btn-sm btn-brand">Save</button>
                                            </form>
                                        </details>
                                        @if($postType->publicly_queryable && $taxonomy->is_public && $taxonomy->publicly_queryable)
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('clean-jean.custom-category', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->slug]) }}" target="_blank" rel="noopener">View</a>
                                        @endif
                                        @unless($isDefault)
                                            <div class="d-inline-flex gap-1">
                                                @if($taxonomy->hierarchical)
                                                    <form method="POST" action="{{ route('admin.cpt.taxonomy.make-default', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Make Default</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.cpt.taxonomy.destroy', [$postType->post_type_key, $taxonomy->taxonomy_key, $term->id]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Trash</button>
                                                </form>
                                            </div>
                                        @endunless
                                    @endif
                                </td>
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
@endsection



