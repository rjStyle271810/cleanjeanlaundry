@php
    $editorId = $editorId ?? $editorName;
    $oldKey = str_replace(['[', ']'], ['.', ''], $editorName);
    $editorText = old($oldKey, $editorValue);
@endphp
@if(!($hideEditorLabel ?? false))
    <label class="form-label fw-semibold" for="{{ $editorId }}">{{ $editorLabel ?? 'Content' }}</label>
@endif
<div class="classic-editor border rounded" data-media-base="{{ rtrim(asset('/'), '/').'/' }}">
    <div class="rich-editor-toolbar" data-rich-controls hidden>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            @if($editorMedia ?? true)
                <button type="button" class="btn btn-sm btn-outline-brand" data-rich-media>@include('admin.partials.editor-icon', ['icon' => 'media']) <span>Add media</span></button>
                <input type="hidden" id="{{ $editorId }}-rich-media">
            @endif
            <div class="btn-group btn-group-sm ms-auto" aria-label="Editor view">
                <button type="button" class="btn btn-outline-secondary" data-rich-mode="visual" aria-pressed="true">@include('admin.partials.editor-icon', ['icon' => 'visual']) <span>Visual</span></button>
                <button type="button" class="btn btn-outline-secondary" data-rich-mode="code" aria-pressed="false">@include('admin.partials.editor-icon', ['icon' => 'code']) <span>Code</span></button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1" data-rich-format role="toolbar" aria-label="Text formatting">
            <button type="button" class="btn btn-sm btn-outline-secondary rich-editor-icon-button" data-rich-command="undo" title="Undo" aria-label="Undo">@include('admin.partials.editor-icon', ['icon' => 'undo'])</button>
            <button type="button" class="btn btn-sm btn-outline-secondary rich-editor-icon-button" data-rich-command="redo" title="Redo" aria-label="Redo">@include('admin.partials.editor-icon', ['icon' => 'redo'])</button>
            <select class="form-select form-select-sm w-auto" data-rich-block aria-label="Paragraph format">
                <option value="p">Paragraph</option>
                @for($level = 1; $level <= 6; $level++)
                    <option value="h{{ $level }}">Heading {{ $level }}</option>
                @endfor
                <option value="blockquote">Quote</option>
            </select>
            @foreach(['bold' => 'Bold', 'italic' => 'Italic', 'underline' => 'Underline', 'insertUnorderedList' => 'Bullets', 'insertOrderedList' => 'Numbered list', 'justifyLeft' => 'Align left', 'justifyCenter' => 'Center', 'justifyRight' => 'Align right', 'justifyFull' => 'Justify', 'removeFormat' => 'Clear format'] as $command => $label)
                <button type="button" class="btn btn-sm btn-outline-secondary rich-editor-icon-button" data-rich-command="{{ $command }}" title="{{ $label }}" aria-label="{{ $label }}">@include('admin.partials.editor-icon', ['icon' => $command])</button>
            @endforeach
            <button type="button" class="btn btn-sm btn-outline-secondary rich-editor-icon-button" data-rich-link title="Insert link" aria-label="Insert link">@include('admin.partials.editor-icon', ['icon' => 'link'])</button>
            <button type="button" class="btn btn-sm btn-outline-secondary rich-editor-icon-button ms-auto" data-rich-fullscreen aria-pressed="false" title="Full screen" aria-label="Full screen">
                <span data-fullscreen-enter>@include('admin.partials.editor-icon', ['icon' => 'fullscreen'])</span>
                <span data-fullscreen-exit hidden>@include('admin.partials.editor-icon', ['icon' => 'exit-fullscreen'])</span>
            </button>
        </div>
    </div>
    <div class="rich-editor-visual" contenteditable="true" role="textbox" aria-label="Visual content"
         aria-multiline="true" data-rich-visual hidden>{!! \App\Support\RichText::render($editorText) !!}</div>
    <textarea class="form-control border-0" id="{{ $editorId }}" name="{{ $editorName }}" rows="{{ $editorRows ?? 9 }}" @if($editorRequired ?? false) required @endif>{{ $editorText }}</textarea>
    <div class="rich-editor-status small text-muted" data-rich-status hidden></div>
</div>
@once
    <div class="modal fade" id="richEditorLinkModal" tabindex="-1" aria-labelledby="richEditorLinkModalLabel" aria-hidden="true" data-suggestions-url="{{ route('admin.link-suggestions') }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header py-3 px-4 border-bottom">
                    <h5 class="modal-title h6 fw-bold mb-0" id="richEditorLinkModalLabel">Insert / Edit Link</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="w-100">
                        <label class="form-label small fw-semibold text-secondary mb-1" for="richEditorLinkUrl">URL</label>
                        <input type="url" class="form-control w-100" id="richEditorLinkUrl" placeholder="https://example.com or /page-slug">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="richEditorLinkNewTab">
                        <label class="form-check-label small fw-semibold" for="richEditorLinkNewTab">
                            Open link in a new tab
                        </label>
                    </div>
                    <div class="border-top pt-3 w-100" style="min-width: 0;">
                        <label class="form-label small fw-semibold text-secondary mb-1" for="richEditorLinkSearch">Or link to existing content</label>
                        <input type="search" class="form-control form-control-sm mb-2 w-100" id="richEditorLinkSearch" placeholder="Search Pages, Services, or Blog posts...">
                        <div class="list-group border rounded-2 w-100" id="richEditorLinkList" style="max-height: 200px; overflow-y: auto; overflow-x: hidden;"></div>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3 border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-danger d-none" id="richEditorLinkRemove">
                        <i class="fa-solid fa-link-slash me-1"></i> Remove Link
                    </button>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-brand px-3" id="richEditorLinkApply">Apply Link</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endonce
