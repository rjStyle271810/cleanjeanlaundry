@php
    $avatarVal = old('avatar', $user->avatar);
    $hasAvatar = filled($avatarVal);
    $avatarSrc = $hasAvatar ? (str_starts_with((string) $avatarVal, 'http') ? $avatarVal : asset($avatarVal)) : '';
@endphp
<div class="position-relative d-inline-block" data-cms-image-field>
    <input type="hidden" name="avatar" @if(!empty($formId)) form="{{ $formId }}" @endif
           id="{{ $inputId ?? 'heroAvatarInput' }}" value="{{ $avatarVal }}" data-image-value data-track-changes>

    {{-- Filled state: Avatar image + top-right close button --}}
    <div class="position-relative" data-image-filled @unless($hasAvatar) hidden @endunless>
        <button type="button"
                class="profile-hero-avatar border-0 p-0 position-relative overflow-hidden"
                data-image-pick
                title="Click to change profile photo"
                aria-label="Change profile photo"
                style="cursor: pointer;">
            <img src="{{ $avatarSrc }}" alt="{{ $user->display_name ?? $user->name }}" data-image-preview
                 class="w-100 h-100 object-fit-cover" @unless($hasAvatar) hidden @endunless>
            <span class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-50 text-white d-flex align-items-center justify-content-center"
                  style="height: 22px; font-size: 0.65rem;">
                <i class="fa-solid fa-camera"></i>
            </span>
        </button>

        <button type="button"
                class="btn btn-danger rounded-circle p-0 d-flex align-items-center justify-content-center position-absolute shadow-sm"
                data-image-remove
                title="Remove profile photo"
                aria-label="Remove profile photo"
                style="width: 22px; height: 22px; top: -4px; right: -4px; z-index: 3;">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Empty state: Initials circle --}}
    <button type="button"
            class="profile-hero-avatar border-0 p-0 position-relative overflow-hidden"
            data-image-pick
            data-image-drop
            @if($hasAvatar) hidden @endif
            title="Click to choose profile photo"
            aria-label="Choose profile photo"
            style="cursor: pointer;">
        <span>{{ $user->initials }}</span>
        <span class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-50 text-white d-flex align-items-center justify-content-center"
              style="height: 22px; font-size: 0.65rem;">
            <i class="fa-solid fa-camera"></i>
        </span>
    </button>
</div>
