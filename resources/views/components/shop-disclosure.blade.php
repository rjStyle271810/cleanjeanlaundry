@props(['id', 'open' => false])
<section {{ $attributes }}>
    <button type="button" class="pdp-toggle" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $id }}">
        {{ $heading }}
    </button>
    <div id="{{ $id }}" class="pdp-collapse" @unless($open) inert @endunless>
        <div class="pdp-collapse-inner">{{ $slot }}</div>
    </div>
</section>
