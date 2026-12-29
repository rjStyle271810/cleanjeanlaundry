@php
    $waEnabled = \App\Models\Setting::get('whatsapp_enabled', '1') === '1';
    $waPhone = preg_replace('/[^\d]/', '', (string) \App\Models\Setting::get('whatsapp_phone', '+353858618330'));
    $waMessage = (string) \App\Models\Setting::get('whatsapp_message', 'Hello Clean Jean Laundry, I would like to inquire about your services.');
    $waLabel = (string) \App\Models\Setting::get('whatsapp_label', 'Chat on WhatsApp');
    $waPosition = (string) \App\Models\Setting::get('whatsapp_position', 'bottom-right');
    $waColor = (string) \App\Models\Setting::get('whatsapp_color', '#25D366');
    $waNewTab = \App\Models\Setting::get('whatsapp_new_tab', '1') === '1';
    $waPosCss = match ($waPosition) {
        'bottom-left' => 'left: 20px; bottom: 20px;',
        'middle-right' => 'right: 20px; top: 50%; transform: translateY(-50%);',
        'middle-left' => 'left: 20px; top: 50%; transform: translateY(-50%);',
        default => 'right: 20px; bottom: 20px;',
    };
@endphp
@if($waEnabled && $waPhone !== '')
@php
    $waUrl = 'https://wa.me/' . $waPhone . ($waMessage !== '' ? '?text=' . rawurlencode($waMessage) : '');
@endphp
<a href="{{ $waUrl }}"
   class="cj-whatsapp-float"
   style="position:fixed;{{ $waPosCss }}z-index:99990;width:54px;height:54px;border-radius:50%;background:{{ $waColor }};color:#fff;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(0,0,0,0.22);text-decoration:none;transition:transform .2s ease;"
   title="{{ $waLabel }}"
   aria-label="{{ $waLabel }}"
   @if($waNewTab) target="_blank" rel="noopener noreferrer" @endif>
    <svg width="28" height="28" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true">
        <path d="M16.002 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.59 4.46 1.71 6.4L3.1 28.8l6.58-1.73a12.74 12.74 0 0 0 6.32 1.67h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.64-3.75-9.05A12.73 12.73 0 0 0 16.002 3.2Zm7.46 18.21c-.31.88-1.82 1.68-2.53 1.79-.65.1-1.48.14-2.39-.15-.55-.18-1.26-.41-2.16-.8-3.8-1.64-6.28-5.47-6.47-5.72-.19-.25-1.55-2.06-1.55-3.93 0-1.87.98-2.79 1.33-3.17.35-.38.76-.48 1.01-.48.25 0 .51.01.73.02.23.01.55-.09.86.66.31.76 1.06 2.63 1.15 2.82.09.19.16.41.03.66-.13.25-.19.41-.38.63-.19.22-.4.5-.57.67-.19.19-.39.4-.17.78.22.38.98 1.62 2.11 2.62 1.45 1.29 2.67 1.69 3.05 1.88.38.19.6.16.82-.1.22-.25.95-1.11 1.2-1.49.25-.38.51-.31.86-.19.35.13 2.22 1.05 2.6 1.24.38.19.63.28.73.44.09.16.09.91-.22 1.79Z"/>
    </svg>
</a>
@endif
