<div class="publish-dates">
    @php
        $publishDate = $record?->published_at ?? ($record?->status === 'published' ? $record->created_at : null);
        $rawPublishVal = old('published_at', $publishDate?->format('Y-m-d\TH:i'));
        $parsedPublish = null;
        if (!empty($rawPublishVal)) {
            try {
                $parsedPublish = \Illuminate\Support\Carbon::parse($rawPublishVal);
            } catch (\Throwable $e) {
                $parsedPublish = null;
            }
        }
        $initDate = $parsedPublish ? $parsedPublish->format('Y-m-d') : '';
        $initHour12 = $parsedPublish ? $parsedPublish->format('h') : '12';
        $initMin = $parsedPublish ? $parsedPublish->format('i') : '00';
        $initAmPm = $parsedPublish ? $parsedPublish->format('A') : 'PM';
    @endphp
    <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between mb-1">
            <label class="form-label small fw-semibold text-secondary m-0" for="published_at_date">Publish Date</label>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-link p-0 text-decoration-none small" id="publishDateNowBtn" style="font-size: 0.74rem; color: var(--brand-ink, #ff3f6c);">Now</button>
                <span class="text-muted" style="font-size: 0.7rem;">|</span>
                <button type="button" class="btn btn-link p-0 text-decoration-none small text-muted" id="publishDateClearBtn" style="font-size: 0.74rem;">Clear</button>
            </div>
        </div>

        <input type="hidden" name="published_at" id="published_at" value="{{ $rawPublishVal }}">

        <div class="d-grid gap-2" id="publishDateControls">
            <input type="date" class="form-control form-control-sm" id="published_at_date" value="{{ $initDate }}" aria-label="Publish date">
            <div class="d-flex align-items-center gap-1">
                <select class="form-select form-select-sm" id="published_at_hour" aria-label="Hour">
                    @for($h = 1; $h <= 12; $h++)
                        @php $hPad = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $hPad }}" @selected($initHour12 === $hPad)>{{ $hPad }}</option>
                    @endfor
                </select>
                <span class="fw-bold text-muted">:</span>
                <select class="form-select form-select-sm" id="published_at_minute" aria-label="Minute">
                    @for($m = 0; $m < 60; $m++)
                        @php $mPad = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $mPad }}" @selected($initMin === $mPad)>{{ $mPad }}</option>
                    @endfor
                </select>
                <select class="form-select form-select-sm" id="published_at_ampm" aria-label="AM or PM" style="max-width: 72px;">
                    <option value="AM" @selected($initAmPm === 'AM')>AM</option>
                    <option value="PM" @selected($initAmPm === 'PM')>PM</option>
                </select>
            </div>
        </div>

        <div id="publish-date-help" class="text-muted mt-1" style="font-size: 0.74rem; line-height: 1.35;">
            {{ config('app.timezone') }}. Future date schedules the post.
        </div>
    </div>
    <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-top">
        <span class="small fw-semibold text-secondary">Updated</span>
        <time class="small text-muted" @if($record?->updated_at) datetime="{{ $record->updated_at->toIso8601String() }}" @endif>
            {{ $record?->updated_at?->format('M j, Y g:i A') ?? 'After first save' }}
        </time>
    </div>
    @if($showTrending ?? false)
        <div class="pt-2 mt-1 border-top">
            <input type="hidden" name="is_trending" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_trending" name="is_trending" value="1"
                       @checked(old('is_trending', $record?->is_trending ?? false))>
                <label class="form-check-label small fw-semibold" for="is_trending">
                    Trending (Show on Homepage)
                </label>
            </div>
            <div class="text-muted mt-1" style="font-size: 0.74rem;">Displayed on the public homepage when checked.</div>
        </div>
    @endif
</div>

<script>
(function () {
    const hiddenEl = document.getElementById('published_at');
    const dateEl = document.getElementById('published_at_date');
    const hourEl = document.getElementById('published_at_hour');
    const minEl = document.getElementById('published_at_minute');
    const ampmEl = document.getElementById('published_at_ampm');
    const nowBtn = document.getElementById('publishDateNowBtn');
    const clearBtn = document.getElementById('publishDateClearBtn');

    if (!hiddenEl || !dateEl || !hourEl || !minEl || !ampmEl) return;

    function syncPublishHidden() {
        const d = dateEl.value;
        if (!d) {
            hiddenEl.value = '';
        } else {
            let h = parseInt(hourEl.value, 10);
            const ampm = ampmEl.value;
            if (ampm === 'PM' && h < 12) h += 12;
            if (ampm === 'AM' && h === 12) h = 0;
            const h24 = String(h).padStart(2, '0');
            hiddenEl.value = `${d}T${h24}:${minEl.value}`;
        }
        hiddenEl.dispatchEvent(new Event('change', { bubbles: true }));
    }

    [dateEl, hourEl, minEl, ampmEl].forEach(el => {
        el.addEventListener('change', syncPublishHidden);
    });

    nowBtn?.addEventListener('click', () => {
        const now = new Date();
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        let h = now.getHours();
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        dateEl.value = `${yyyy}-${mm}-${dd}`;
        hourEl.value = String(h).padStart(2, '0');
        minEl.value = String(now.getMinutes()).padStart(2, '0');
        ampmEl.value = ampm;
        syncPublishHidden();
    });

    clearBtn?.addEventListener('click', () => {
        dateEl.value = '';
        syncPublishHidden();
    });
})();
</script>
