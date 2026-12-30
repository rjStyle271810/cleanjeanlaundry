@php
    $action = $action ?? 'pickup';
    $idPrefix = $idPrefix ?? $action;
    $timePickerId = $timePickerId ?? ($action === 'schedule' ? 'popup_time_picker' : 'time_picker');
    $timeInputId = $timeInputId ?? ($action === 'schedule' ? 'popupTimePicker' : 'timePicker');
    $isCurrentForm = old('_form_type') === $action;
    $fieldValue = fn (string $name) => $isCurrentForm ? old($name, '') : '';
    $hasError = fn (string $name) => $isCurrentForm && $errors->has($name);
    $errorMsg = fn (string $name, string $fallback) => $hasError($name) ? $errors->first($name) : $fallback;
@endphp
<form action="{{ route('clean-jean.form', $action) }}" method="post" class="cj-form needs-validation{{ $isCurrentForm && $errors->any() ? ' was-validated' : '' }}" aria-label="Contact form" novalidate>
    @csrf
    <input type="hidden" name="_form_type" value="{{ $action }}">
    <div class="row">
        <div class="col-sm-6">
            <label for="{{ $idPrefix }}-first-name" class="form-label">First Name</label>
            <input type="text" id="{{ $idPrefix }}-first-name" name="first-name" class="form-control{{ $hasError('first-name') ? ' is-invalid' : '' }}" placeholder="First Name" value="{{ $fieldValue('first-name') }}" maxlength="80" required>
            <div class="invalid-feedback">{{ $errorMsg('first-name', 'Please enter your first name.') }}</div>
        </div>
        <div class="col-sm-6">
            <label for="{{ $idPrefix }}-last-name" class="form-label">Last Name</label>
            <input type="text" id="{{ $idPrefix }}-last-name" name="last-name" class="form-control{{ $hasError('last-name') ? ' is-invalid' : '' }}" placeholder="Last Name" value="{{ $fieldValue('last-name') }}" maxlength="80" required>
            <div class="invalid-feedback">{{ $errorMsg('last-name', 'Please enter your last name.') }}</div>
        </div>
        <div class="col-sm-6">
            <label for="{{ $idPrefix }}-date" class="form-label">Pickup Date</label>
            <input type="text" id="{{ $idPrefix }}-date" name="date" class="form-control datePicker{{ $hasError('date') ? ' is-invalid' : '' }}" placeholder="Date" value="{{ $fieldValue('date') }}" autocomplete="off" required>
            <div class="invalid-feedback">{{ $errorMsg('date', 'Please select a pickup date.') }}</div>
        </div>
        <div class="col-sm-6">
            <label for="{{ $timeInputId }}" class="form-label">Pickup Time</label>
            <div class="input-group date has-validation" id="{{ $timePickerId }}">
                <input type="text" id="{{ $timeInputId }}" name="date-time" class="form-control{{ $hasError('date-time') ? ' is-invalid' : '' }}" placeholder="Time" value="{{ $fieldValue('date-time') }}" autocomplete="off" required>
                <span class="input-group-addon">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                </span>
                <div class="invalid-feedback">{{ $errorMsg('date-time', 'Please select a pickup time.') }}</div>
            </div>
        </div>
        <div class="col-sm-6">
            <label for="{{ $idPrefix }}-email" class="form-label">Email Address</label>
            <input type="email" id="{{ $idPrefix }}-email" name="email" class="form-control{{ $hasError('email') ? ' is-invalid' : '' }}" placeholder="Email Address" value="{{ $fieldValue('email') }}" maxlength="190" required>
            <div class="invalid-feedback">{{ $errorMsg('email', 'Please enter a valid email address.') }}</div>
        </div>
        <div class="col-sm-6">
            <label for="{{ $idPrefix }}-phone" class="form-label">Phone no.</label>
            <input type="tel" id="{{ $idPrefix }}-phone" name="phone" class="form-control{{ $hasError('phone') ? ' is-invalid' : '' }}" placeholder="Phone no" value="{{ $fieldValue('phone') }}" maxlength="40" required>
            <div class="invalid-feedback">{{ $errorMsg('phone', 'Please enter your phone number.') }}</div>
        </div>
        <div class="col-lg-12">
            <label for="{{ $idPrefix }}-message" class="form-label">Message</label>
            <textarea id="{{ $idPrefix }}-message" name="message" rows="4" maxlength="2000" class="form-control row3{{ $hasError('message') ? ' is-invalid' : '' }}" placeholder="Your Message">{{ $fieldValue('message') }}</textarea>
            <div class="invalid-feedback">{{ $errorMsg('message', 'Please enter a valid message.') }}</div>
        </div>
        @php
            $formError = $isCurrentForm ? $errors->first('cf-turnstile-response') : null;
        @endphp
        @if($action === 'schedule')
            <div class="col-12 mt-2">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-between gap-2 gap-sm-3">
                    @if(\App\Support\Turnstile::isEnabled())
                        <div class="cj-turnstile-inline">
                            {!! \App\Support\Turnstile::widgetHtml() !!}
                        </div>
                    @endif
                    <div class="{{ \App\Support\Turnstile::isEnabled() ? 'ms-sm-auto' : 'mx-auto' }}">
                        <button type="submit" class="cj-btn-submit mt-0">Submit</button>
                    </div>
                </div>
                <div class="cj-form-response{{ $formError ? ' cj-form-response--error' : '' }}" role="alert" aria-live="polite"{!! $formError ? '' : ' style="display:none;"' !!}>
                    @if($formError)
                        <i class="fa-solid fa-circle-exclamation cj-form-response__icon" aria-hidden="true"></i>
                        <span class="cj-form-response__text">{{ $formError }}</span>
                    @endif
                </div>
            </div>
        @else
            @if(\App\Support\Turnstile::isEnabled())
                <div class="col-12 my-2 d-flex justify-content-center">
                    {!! \App\Support\Turnstile::widgetHtml() !!}
                </div>
            @endif
            <div class="col-sm-12 text-center">
                <button type="submit" class="cj-btn-submit">Submit</button>
                <div class="cj-form-response{{ $formError ? ' cj-form-response--error' : '' }}" role="alert" aria-live="polite"{!! $formError ? '' : ' style="display:none;"' !!}>
                    @if($formError)
                        <i class="fa-solid fa-circle-exclamation cj-form-response__icon" aria-hidden="true"></i>
                        <span class="cj-form-response__text">{{ $formError }}</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</form>
