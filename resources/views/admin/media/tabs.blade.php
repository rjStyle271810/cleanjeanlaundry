@php
    $isTrashView = ($activeView ?? 'library') === 'trash';
    $activeTab = $initialTab ?? ($activeView ?? 'library');
@endphp
<nav class="media-workspace-tabs" aria-label="Media views" role="tablist">
    @if($isTrashView)
        <a href="{{ route('admin.media.index', ['view' => 'uploads']) }}">Uploads</a>
        <a href="{{ route('admin.media.index') }}">Media Library</a>
        <a href="{{ route('admin.media.index', ['view' => 'trash']) }}" aria-current="page">Trash</a>
    @else
        <button type="button" id="mediaTabUploadsBtn" data-media-tab="uploads" role="tab" aria-selected="{{ $activeTab === 'uploads' ? 'true' : 'false' }}">Uploads</button>
        <button type="button" id="mediaTabLibraryBtn" data-media-tab="library" role="tab" aria-selected="{{ $activeTab === 'library' ? 'true' : 'false' }}">Media Library</button>
        <a href="{{ route('admin.media.index', ['view' => 'trash']) }}">Trash</a>
    @endif
</nav>
