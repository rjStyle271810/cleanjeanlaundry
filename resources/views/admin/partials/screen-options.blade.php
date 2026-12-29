@php
    $screenId = $screenId ?? 'default';
    $columns = $columns ?? [];
    $showPerPage = $showPerPage ?? false;
    $authUserId = auth()->id();
    $savedCols = \App\Support\AdminScreenOptions::columnsFor($authUserId, $screenId);
    $currentPerPage = (int) ($perPage ?? \App\Support\AdminScreenOptions::perPage(request(), $screenId, 20));
    $mode = $mode ?? 'both'; // 'button', 'panel', or 'both'
@endphp

@if($mode === 'button' || $mode === 'both')
    <button type="button"
            class="btn btn-sm btn-outline-secondary text-nowrap"
            data-bs-toggle="collapse"
            data-bs-target="#screenOptions_{{ $screenId }}"
            aria-expanded="false">
        <i class="fa-solid fa-sliders me-1"></i> Screen Options
    </button>
@endif

@if($mode === 'panel' || $mode === 'both')
    <div class="collapse screen-options-collapse border-bottom bg-white" id="screenOptions_{{ $screenId }}" data-screen-options-panel="{{ $screenId }}">
        <div class="px-3 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            @if(!empty($columns))
                <div>
                    <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.8125rem; letter-spacing: 0.05em;">Columns</div>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($columns as $colKey => $colLabel)
                            @php $colChecked = array_key_exists($colKey, $savedCols) ? (bool) $savedCols[$colKey] : true; @endphp
                            <label class="d-inline-flex align-items-center gap-2" style="cursor: pointer; font-size: 0.9375rem;">
                                <input type="checkbox"
                                       class="form-check-input mt-0 screen-col-toggle"
                                       data-screen-id="{{ $screenId }}"
                                       data-col-key="{{ $colKey }}"
                                       @checked($colChecked)>
                                <span>{{ $colLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($showPerPage)
                <form method="GET" action="{{ url()->current() }}" class="d-flex align-items-center gap-2 ms-auto">
                    @foreach(request()->except(['per_page', 'page']) as $qKey => $qVal)
                        @if(is_scalar($qVal))
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="perPage_{{ $screenId }}" class="small fw-bold text-uppercase text-muted mb-0" style="font-size: 0.8125rem;">Items per page</label>
                    <input type="number" id="perPage_{{ $screenId }}" name="per_page" min="1" max="200" value="{{ $currentPerPage }}"
                           class="form-control form-control-sm" style="width: 75px;">
                    <button type="submit" class="btn btn-sm btn-brand">Apply</button>
                </form>
            @endif
        </div>
    </div>

    @once
        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-screen-options-panel]').forEach(panel => {
                const screenId = panel.dataset.screenOptionsPanel;
                const storageKey = 'sbf_screen_cols_' + screenId;
                let saved = {};
                try { saved = JSON.parse(localStorage.getItem(storageKey) || '{}') || {}; } catch {}

                const applyCol = (colKey, visible) => {
                    document.querySelectorAll(`[data-screen-table="${screenId}"] [data-screen-col="${colKey}"]`).forEach(el => {
                        el.hidden = !visible;
                    });
                };

                panel.querySelectorAll('.screen-col-toggle').forEach(cb => {
                    const colKey = cb.dataset.colKey;
                    if (Object.prototype.hasOwnProperty.call(saved, colKey)) {
                        cb.checked = Boolean(saved[colKey]);
                    }
                    applyCol(colKey, cb.checked);

                    cb.addEventListener('change', () => {
                        saved[colKey] = cb.checked;
                        try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch {}
                        applyCol(colKey, cb.checked);
                        fetch(@json(route('admin.screen-options.save')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': @json(csrf_token()),
                            },
                            body: JSON.stringify({ screen_id: screenId, columns: saved }),
                        });
                    });
                });
            });
        });
        </script>
        @endpush
    @endonce
@endif

