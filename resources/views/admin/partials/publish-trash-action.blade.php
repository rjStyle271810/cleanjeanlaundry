@php($trashLabel = $label ?? 'Item')
<div class="border-top pt-3 mt-1 text-center">
    <button type="button"
            class="btn btn-sm btn-link text-danger text-decoration-none p-0 d-inline-flex align-items-center gap-1"
            onclick="showCustomConfirm('Move to Trash', 'Move this {{ strtolower($trashLabel) }} to Trash? You can restore it later from the Trash tab.', () => document.getElementById('{{ $formId }}').submit())">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
        <span>Move {{ $trashLabel }} to Trash</span>
    </button>
</div>
