<form class="form ml-2" id="customer-settings-form" action="{{ route('customers.settings-update', $customer->id) }}" method="post" onsubmit="return false;">
    @csrf
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    @php
                        $customerSettings = $customer->settings ?? new \App\Models\CustomerSettings();
                    @endphp
                    <div class="form-check ml-2">
                        <input class="form-check-input" type="checkbox" name="receive_messages" id="receive_messages" value="1" {{ $customerSettings->receive_messages ? 'checked' : '' }}>
                        <label class="form-check-label" for="receive_messages">
                            {{ __('menu.receive_messages') }}
                        </label>
                        <small class="form-text text-muted d-block">Müşteri mesajları alabilir.</small>
                    </div>
                    <div class="form-check ml-2 mt-3">
                        <input class="form-check-input" type="checkbox" name="receive_comments_as_email" id="receive_comments_as_email" value="1" {{ $customerSettings->receive_comments_as_email ? 'checked' : '' }}>
                        <label class="form-check-label" for="receive_comments_as_email">
                            {{ __('menu.receive_comments_as_email') }}
                        </label>
                        <small class="form-text text-muted d-block">Yorumlar e-posta olarak gönderilir.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="saveCustomerSettings()">
            <i class="icon-check2"></i> Kaydet
        </button>
    </div>
</form>

<script>
    function saveCustomerSettings() {
        var formData = new FormData(document.getElementById('customer-settings-form'));
        // Checkbox değerlerini düzgün gönder
        if (!$('#receive_messages').is(':checked')) {
            formData.set('receive_messages', '0');
        }
        if (!$('#receive_comments_as_email').is(':checked')) {
            formData.set('receive_comments_as_email', '0');
        }
        @if(isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings)
        save(formData, '{{ route('customers.settings-update', $customer->id) }}', '', '', '{{ route('customer-settings') }}');
        @else
        save(formData, '{{ route('customers.settings-update', $customer->id) }}', '', '', '{{ route('customers.edit', $customer->id) }}');
        @endif
    }
</script>

