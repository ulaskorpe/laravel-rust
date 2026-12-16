@if($isEdit)
<form id="settings-form" action="#" method="POST" onsubmit="return false;">
    @csrf

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="settings[receive_messages]" value="1" {{ old('settings.receive_messages', $userSettings->receive_messages ?? false) ? 'checked' : '' }}>
                <span class="custom-control-indicator"></span>
                <span class="custom-control-description">{{ __('users.settings_receive_messages') }}</span>
            </label>
        </div>
        <div class="form-group">
            <label class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="settings[friendship_allow]" value="1" {{ old('settings.friendship_allow', $userSettings->friendship_allow ?? false) ? 'checked' : '' }}>
                <span class="custom-control-indicator"></span>
                <span class="custom-control-description">{{ __('users.settings_friendship_allow') }}</span>
            </label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="settings[receive_emails]" value="1" {{ old('settings.receive_emails', $userSettings->receive_emails ?? false) ? 'checked' : '' }}>
                <span class="custom-control-indicator"></span>
                <span class="custom-control-description">{{ __('users.settings_receive_emails') }}</span>
            </label>
        </div>
        <div class="form-group">
            <label class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="settings[bid_inform]" value="1" {{ old('settings.bid_inform', $userSettings->bid_inform ?? false) ? 'checked' : '' }}>
                <span class="custom-control-indicator"></span>
                <span class="custom-control-description">{{ __('users.settings_bid_inform') }}</span>
            </label>
        </div>
    </div>
</div>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-primary" onclick="settingsFormSubmit()" id="submit_button_settings">
        <span id="submit_text_settings">{{ __('users.button_save') }}</span>
        <span id="submit_loading_settings" style="display: none;">
            <i class="icon-spinner icon-spin"></i> {{ __('users.button_saving') }}
        </span>
    </button>
</div>
</form>

<script>
function settingsFormSubmit() {
    const formData = new FormData(document.getElementById('settings-form'));
    save(formData, '{{ route('Users.settingsUpdate', $user->id) }}', 'settings-form', 'submit_button_settings', 'reload');
    return false;
}
</script>
@else
<div class="alert alert-info">{{ __('users.settings_create_first') }}</div>
@endif