@extends('layouts.admin')

@section('title', 'FAQ Categories')
@section('page-title', 'FAQ Categories')

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <!-- Left Column: Add Category Form -->
    <div class="col-lg-5" data-sticky-sidebar>
        <div class="apex-card mb-4">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">Add New Category</h2>
            </div>
            <div class="apex-card-body p-3">
                <form method="POST" action="{{ route('admin.faqs.categories.store') }}" id="add-faq-category-form">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="faq-cat-name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="faq-cat-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. General Support">
                        <small class="text-muted d-block mt-1">The name is how it appears on your FAQ page and category filters.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="faq-cat-slug">Slug</label>
                        <input type="text" id="faq-cat-slug" name="slug" class="form-control" value="{{ old('slug') }}" maxlength="255" placeholder="e.g. general-support">
                        <small class="text-muted d-block mt-1">URL-friendly slug (letters, numbers, hyphens).</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="faq-cat-parent">Parent Category</label>
                        <select id="faq-cat-parent" name="parent_id" class="form-select">
                            <option value="">None (Top-Level Category)</option>
                            @foreach($categories as $pCat)
                                <option value="{{ $pCat->id }}" @selected(old('parent_id') == $pCat->id)>{{ $pCat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="faq-cat-description">Description</label>
                        <textarea id="faq-cat-description" name="description" class="form-control" rows="3" placeholder="Category overview and purpose...">{{ old('description') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">Add Category</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Categories Table -->
    <div class="col-lg-7">
        <div class="apex-card">
            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('admin.faqs.categories', ['status' => 'all', 'search' => $search ?? '']) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $categories->count() }}</span>
                    </a>
                    <a href="{{ route('admin.faqs.categories', ['status' => 'trash', 'search' => $search ?? '']) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('admin.faqs.categories') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
                        <input type="search" name="search" class="form-control form-control-sm" placeholder="Search categories..." value="{{ $search ?? '' }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                        @if(!empty($search))
                            <a href="{{ route('admin.faqs.categories', ['status' => 'all']) }}" class="btn btn-sm btn-link text-decoration-none">Clear</a>
                        @endif
                    </form>
                    @include('admin.partials.screen-options', ['screenId' => 'faq_categories', 'mode' => 'button'])
                </div>
            </div>
            @include('admin.partials.screen-options', [
                'screenId' => 'faq_categories',
                'mode' => 'panel',
                'columns' => ['description' => 'Description', 'slug' => 'Slug', 'count' => 'Count'],
            ])

            <div class="apex-card-body p-0">
                <div class="table-responsive">
                    @php $canReorderFaqCats = ($status ?? 'all') !== 'trash' && \App\Support\ModuleOrdering::isReorderEnabledForTarget('faq_categories'); @endphp
                    <table class="table apex-table align-middle mb-0" data-screen-table="faq_categories">
                        <thead>
                            <tr>
                                @if($canReorderFaqCats)<th style="width: 32px;" class="ps-2" aria-label="Reorder"></th>@endif
                                <th scope="col" style="min-width: 200px;">Name</th>
                                <th data-screen-col="description" scope="col" style="min-width: 220px;">Description</th>
                                <th data-screen-col="slug" scope="col" class="text-nowrap">Slug</th>
                                <th data-screen-col="count" scope="col" class="text-end pe-3">Count</th>
                            </tr>
                        </thead>
                        <tbody @if($canReorderFaqCats) data-reorder-url="{{ route('admin.content.reorder', 'faq_categories') }}" @endif>
                            @forelse($categories as $cat)
                                @php
                                    $isDefault = ($defaultCategoryId ?? null) === $cat->id;
                                    $faqCount = $cat->faqs_count ?? 0;
                                @endphp
                                <tr data-row-id="{{ $cat->id }}">
                                    @if($canReorderFaqCats)
                                        <td class="ps-2 text-muted text-center" style="width: 32px;">
                                            <span class="cms-row-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; user-select: none;">&#8942;&#8942;</span>
                                        </td>
                                    @endif
                                    <td>
                                        <div class="fw-semibold">
                                            {{ $cat->name }}
                                            @if($isDefault)
                                                <span class="badge bg-brand-subtle text-brand border ms-1" style="font-size: 0.68rem;">Default</span>
                                            @endif
                                        </div>
                                        @if($cat->parent)
                                            <div class="text-muted small">&uarr; {{ $cat->parent->name }}</div>
                                        @endif
                                        <div class="cms-row-actions d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                            @if(($status ?? 'all') === 'trash')
                                                <form method="POST" action="{{ route('admin.faqs.categories.restore', $cat->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link text-success p-0 small">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.faqs.categories.force-delete', $cat->id) }}" class="d-inline"
                                                      onsubmit="event.preventDefault(); showCustomConfirm('Delete Permanently', 'Delete {{ addslashes($cat->name) }} permanently?', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small cms-action-delete">Delete Permanently</button>
                                                </form>
                                            @else
                                                @if(auth()->user()?->canDuplicateModule('faqs.categories'))
                                                    <form method="POST" action="{{ route('admin.faqs.categories.duplicate', $cat->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link p-0 small cms-action-duplicate">Duplicate</button>
                                                    </form>
                                                @endif
                                                @unless($isDefault)
                                                    <form method="POST" action="{{ route('admin.faqs.categories.make-default', $cat->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link text-secondary p-0 small">Make Default</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.faqs.categories.destroy', $cat->id) }}" class="d-inline"
                                                          onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash', 'Move {{ addslashes($cat->name) }} to Trash?', () => this.submit());">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-link text-danger p-0 small cms-action-delete">Trash</button>
                                                    </form>
                                                @endunless
                                            @endif
                                        </div>
                                    </td>
                                    <td data-screen-col="description" class="text-muted small">
                                        {{ $cat->description ? Str::limit($cat->description, 90) : '—' }}
                                    </td>
                                    <td data-screen-col="slug" class="text-nowrap">
                                        <code class="text-muted" style="font-size: 0.82rem;">{{ $cat->slug }}</code>
                                    </td>
                                    <td data-screen-col="count" class="text-end pe-3">
                                        @if($faqCount > 0)
                                            <a href="{{ route('admin.faqs.index') }}" class="badge bg-brand-subtle text-brand border text-decoration-none fw-bold px-2 py-1" title="View {{ $faqCount }} {{ Str::plural('FAQ', $faqCount) }}">
                                                {{ $faqCount }}
                                            </a>
                                        @else
                                            <span class="text-muted small">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        No FAQ categories found. Create your first category on the left.
                                    </td>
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
