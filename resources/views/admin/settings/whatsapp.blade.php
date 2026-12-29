@extends('layouts.admin')

@section('title', 'WhatsApp Chat Settings')
@section('page-title', 'WhatsApp Chat Settings')

@section('content')
@php
    $enabled = old('whatsapp_enabled', $values['whatsapp_enabled'] ?? '1') === '1';
    $newTab = old('whatsapp_new_tab', $values['whatsapp_new_tab'] ?? '1') === '1';
    $phone = old('whatsapp_phone', $values['whatsapp_phone'] ?? '');
    $message = old('whatsapp_message', $values['whatsapp_message'] ?? '');
    $label = old('whatsapp_label', $values['whatsapp_label'] ?? 'Chat on WhatsApp');
    $position = old('whatsapp_position', $values['whatsapp_position'] ?? 'bottom-right');
    $color = old('whatsapp_color', $values['whatsapp_color'] ?? '#25D366');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">WhatsApp Chat Settings</h1>
        <p class="text-muted small mb-0">Configure your WhatsApp number, default message, and where the floating chat button appears on the website.</p>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('home') }}" target="_blank" rel="noopener">
        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Visit Site
    </a>
</div>

<form method="POST" action="{{ route('admin.settings.whatsapp.update') }}">
    @csrf
    <div class="apex-card">
        <div class="apex-card-header">
            <h6 class="fw-bold m-0"><i class="fa-brands fa-whatsapp text-success me-2"></i>WhatsApp Widget Configuration</h6>
        </div>

        <div class="apex-card-body p-4 d-grid gap-4">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Status</label>
                </div>
                <div class="col-md-7">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="whatsapp_enabled" name="whatsapp_enabled" value="1" @checked($enabled)>
                        <label class="form-check-label fw-semibold" for="whatsapp_enabled">
                            Enable WhatsApp floating button on the website
                        </label>
                    </div>
                </div>
            </div>

            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="whatsapp_phone" class="form-label fw-semibold mb-0">WhatsApp Number</label>
                </div>
                <div class="col-md-7">
                    <input type="text" class="form-control" id="whatsapp_phone" name="whatsapp_phone" value="{{ $phone }}" placeholder="+353858618330">
                    <div class="form-text">Include country code (e.g. <code>+353858618330</code>).</div>
                </div>
            </div>

            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="whatsapp_message" class="form-label fw-semibold mb-0">Default Message</label>
                </div>
                <div class="col-md-7">
                    <textarea class="form-control" id="whatsapp_message" name="whatsapp_message" rows="3" placeholder="Hello, I would like to inquire...">{{ $message }}</textarea>
                    <div class="form-text">Pre-filled message when a visitor clicks the WhatsApp button.</div>
                </div>
            </div>

            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label for="whatsapp_label" class="form-label fw-semibold mb-0">Button Title / Tooltip</label>
                </div>
                <div class="col-md-7">
                    <input type="text" class="form-control" id="whatsapp_label" name="whatsapp_label" value="{{ $label }}" placeholder="Chat on WhatsApp">
                </div>
            </div>

            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="whatsapp_position" class="form-label fw-semibold mb-0">Website Position</label>
                </div>
                <div class="col-md-7">
                    <select class="form-select" id="whatsapp_position" name="whatsapp_position">
                        <option value="bottom-right" @selected($position === 'bottom-right')>Bottom Right (Default)</option>
                        <option value="bottom-left" @selected($position === 'bottom-left')>Bottom Left</option>
                        <option value="middle-right" @selected($position === 'middle-right')>Middle Right</option>
                        <option value="middle-left" @selected($position === 'middle-left')>Middle Left</option>
                    </select>
                    <div class="form-text">Choose where the floating WhatsApp icon is placed on all frontend pages.</div>
                </div>
            </div>

            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label for="whatsapp_color" class="form-label fw-semibold mb-0">Button Color</label>
                </div>
                <div class="col-md-7 d-flex align-items-center gap-2">
                    <input type="color" class="form-control form-control-color" id="whatsapp_color" name="whatsapp_color" value="{{ $color }}" style="width: 52px;">
                    <span class="small text-muted font-monospace">{{ $color }}</span>
                </div>
            </div>

            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Link Behavior</label>
                </div>
                <div class="col-md-7">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="whatsapp_new_tab" name="whatsapp_new_tab" value="1" @checked($newTab)>
                        <label class="form-check-label" for="whatsapp_new_tab">
                            Open WhatsApp in a new tab
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex justify-content-end">
                <button type="submit" class="btn btn-brand px-4">Save WhatsApp Settings</button>
            </div>
        </div>
    </div>
</form>
@endsection
