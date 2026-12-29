@extends('layouts.admin')

@php
    $matchingGroups = $matchingGroups ?? collect();
    $fieldValues = $fieldValues ?? [];
    $faqPt = \App\Models\AcfPostType::where('post_type_key', 'faqs')->first();
    $supTitle = !$faqPt || $faqPt->supportsFeature('title');
    $supEditor = !$faqPt || $faqPt->supportsFeature('editor');
    $supPageAttrs = !$faqPt || $faqPt->supportsFeature('page_attributes');
@endphp

@section('title', $faq?->question ?? 'Add FAQ')
@section('page-title', $faq?->question ?? 'Add FAQ')
@if($faq?->exists)
    @section('page-title-actions')
        <a href="{{ route('admin.faqs.create') }}" class="btn btn-sm btn-outline-brand">+ Add New FAQ</a>
    @endsection
@endif

@section('content')
<form method="POST" action="{{ $faq?->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
    @csrf
    @if($faq?->exists) @method('PUT') @endif
    <div class="cms-editor-layout">
        <div data-editor-main="faqs">
            <div class="apex-card mb-4" data-editor-panel="main-content" data-editor-locked="top">
                <div class="apex-card-body">
                    @if($supTitle)
                        <label for="question" class="form-label fw-semibold">Title</label>
                        <input class="form-control form-control-lg mb-3" id="question" name="question"
                               value="{{ old('question', $faq?->question) }}" maxlength="255" required>
                    @else
                        <input type="hidden" name="question" value="{{ old('question', $faq?->question ?: 'FAQ') }}">
                    @endif
                    @if($supEditor)
                        @include('admin.partials.classic-editor', ['editorName' => 'answer', 'editorValue' => $faq?->answer, 'editorRequired' => true, 'editorMedia' => false])
                    @endif
                </div>
            </div>

            @if(isset($matchingGroups) && $matchingGroups->isNotEmpty())
                @include('admin.acf.metabox', ['matchingGroups' => $matchingGroups, 'fieldValues' => $fieldValues ?? []])
            @endif
        </div>
        <aside class="apex-card" data-sticky-sidebar>
            <div class="apex-card-header"><h2 class="h6 mb-0">Publish</h2></div>
            <div class="apex-card-body p-3 d-grid gap-3">
                <div>
                    <label for="status" class="form-label small fw-semibold text-secondary mb-1">Status</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        @foreach(['published' => 'Published', 'draft' => 'Draft'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $faq?->status ?? 'published') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if($supPageAttrs)
                    <div>
                        <label for="sort_order" class="form-label small fw-semibold text-secondary mb-1">Display order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control form-control-sm" value="{{ old('sort_order', $faq?->sort_order ?? 1) }}">
                    </div>
                @else
                    <input type="hidden" name="sort_order" value="{{ old('sort_order', $faq?->sort_order ?? 1) }}">
                @endif

                @include('admin.partials.publish-dates', ['record' => $faq, 'showTrending' => true])
                <button type="submit" class="btn btn-brand w-100">{{ ($faq?->exists && $faq->status === 'published') ? 'Update' : 'Publish' }}</button>
                @if($faq?->exists)
                    @include('admin.partials.publish-trash-action', ['formId' => 'trashFaqForm', 'label' => 'FAQ'])
                @endif
            </div>
        </aside>
    </div>
</form>

@if($faq?->exists)
    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" id="trashFaqForm" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endif

@include('admin.media.modal')
@endsection
