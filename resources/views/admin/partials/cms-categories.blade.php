@if(\App\Support\ContentPermalink::isServicesCategoryEnabled())
    @php
        $serviceTerms = \App\Models\Term::where('taxonomy', 'service_category')->orderBy('name')->get();
        $selectedCategories = old('categories', $record?->categoryNames() ?? []);
        if ($serviceTerms->isEmpty()) {
            $fallbackSlugs = ['general', 'accommodation', 'cleaning'];
            $serviceTerms = collect($fallbackSlugs)->map(fn ($s) => (object) ['id' => $s, 'slug' => $s, 'name' => Str::headline($s), 'count' => 0]);
        }
        $mostUsedTerms = $serviceTerms->sortByDesc('count')->values()->take(6);
    @endphp
    <div class="apex-card mb-3" data-editor-panel="categories">
        <div class="apex-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0">Categories</h2>
        </div>
        <div class="apex-card-body p-3">
            <ul class="nav nav-tabs nav-tabs-sm border-bottom mb-2" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active py-1 px-2 small" data-bs-toggle="tab" data-bs-target="#svc-all-cats" type="button" role="tab">All Categories</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-1 px-2 small" data-bs-toggle="tab" data-bs-target="#svc-most-used-cats" type="button" role="tab">Most Used</button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active category-checklist" id="svc-all-cats" role="tabpanel" style="max-height: 190px; overflow-y: auto;">
                    @foreach($serviceTerms as $cat)
                        <div class="form-check mb-1">
                            <input class="form-check-input svc-cat-input" type="checkbox" name="categories[]" value="{{ $cat->slug }}" id="svc-cat-{{ $cat->id }}" @checked(in_array($cat->slug, $selectedCategories, true))>
                            <label class="form-check-label small" for="svc-cat-{{ $cat->id }}">{{ $cat->name }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="tab-pane fade category-checklist" id="svc-most-used-cats" role="tabpanel" style="max-height: 190px; overflow-y: auto;">
                    @foreach($mostUsedTerms as $mCat)
                        <div class="form-check mb-1">
                            <input class="form-check-input svc-most-used-proxy" type="checkbox" data-slug="{{ $mCat->slug }}" id="svc-most-cat-{{ $mCat->id }}" @checked(in_array($mCat->slug, $selectedCategories, true))>
                            <label class="form-check-label small" for="svc-most-cat-{{ $mCat->id }}">{{ $mCat->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-3 pt-2 border-top">
                <a href="{{ route('admin.services.categories') }}" target="_blank" class="btn btn-link btn-sm p-0 text-decoration-none text-primary">
                    + Manage Categories
                </a>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.svc-most-used-proxy').forEach(proxy => {
            proxy.addEventListener('change', () => {
                const target = document.querySelector(`.svc-cat-input[value="${CSS.escape(proxy.dataset.slug)}"]`);
                if (target) target.checked = proxy.checked;
            });
        });
        document.querySelectorAll('.svc-cat-input').forEach(cb => {
            cb.addEventListener('change', () => {
                const proxy = document.querySelector(`.svc-most-used-proxy[data-slug="${CSS.escape(cb.value)}"]`);
                if (proxy) proxy.checked = cb.checked;
            });
        });
    </script>
@endif
