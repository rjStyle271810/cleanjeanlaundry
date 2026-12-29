@extends('layouts.admin')

@section('title', 'Options Pages')
@section('page-title', 'Options Pages')
@section('page-title-actions')
    <a href="{{ route('admin.options.pages.create') }}" class="btn btn-sm btn-outline-brand">+ Add Options Page</a>
@endsection

@section('content')
@include('admin.acf.partials.subnav')

<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold m-0">Options Pages ({{ $allOptionsPages->count() }})</h6>
            <small class="text-muted">Manage global options pages. When active options pages exist, they appear under <strong>General Settings</strong> in the sidebar.</small>
        </div>
        <a href="{{ route('admin.options.pages.create') }}" class="btn btn-sm btn-brand px-3">
            + Add Options Page
        </a>
    </div>

    <div class="apex-table-container">
        @if($allOptionsPages->isEmpty())
            <div class="text-center py-5">
                <h6 class="fw-bold mb-1">No Options Pages Found</h6>
                <p class="text-muted small mb-3">Create an Options Page to attach global ACF fields. The General Settings sidebar menu will stay hidden until at least one active Options Page exists.</p>
                <a href="{{ route('admin.options.pages.create') }}" class="btn btn-sm btn-brand">+ Add Options Page</a>
            </div>
        @else
            <table class="table apex-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Menu Label</th>
                        <th>Slug</th>
                        <th class="text-center">Position</th>
                        <th class="text-end pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allOptionsPages as $opt)
                        <tr>
                            <td>
                                <a href="{{ route('admin.options.index', ['slug' => $opt->slug]) }}" class="fw-semibold text-decoration-none">{{ $opt->title }}</a>
                                @if($opt->description)
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit($opt->description, 70) }}</div>
                                @endif
                                <div class="cms-row-actions d-flex align-items-center gap-2 mt-1 small">
                                    @php $linkedGroup = $groupByOptionsSlug[$opt->slug] ?? null; @endphp
                                    <a href="{{ route('admin.options.index', ['slug' => $opt->slug]) }}">Open Fields</a>
                                    <span class="text-muted">|</span>
                                    <a href="{{ $linkedGroup ? route('admin.acf.edit', $linkedGroup) : route('admin.acf.create') }}">Edit</a>
                                    <span class="text-muted">|</span>
                                    <a href="{{ route('admin.options.pages.edit', $opt) }}">Page Settings</a>
                                    <span class="text-muted">|</span>
                                    <form method="POST" action="{{ route('admin.options.pages.destroy', $opt) }}" class="d-inline"
                                          onsubmit="event.preventDefault(); showCustomConfirm('Delete Options Page', 'Delete {{ addslashes($opt->title) }}?', () => this.submit());">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link p-0 small text-danger text-decoration-none">Delete</button>
                                    </form>
                                </div>
                            </td>
                            <td class="small">{{ $opt->menu_title ?: $opt->title }}</td>
                            <td><code class="small text-secondary">{{ $opt->slug }}</code></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $opt->sort_order ?? 2 }}</span></td>
                            <td class="text-end pe-3">
                                <span class="status-pill {{ $opt->is_active ? 'published' : 'draft' }}">
                                    ● {{ $opt->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
