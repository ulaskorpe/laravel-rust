<form class="form ml-2" id="website-contact-form" action="{{ $isCreate ? route('websites.store') : route('websites.update', $website->id) }}" method="post" onsubmit="return false;">
    @csrf
    @if(!$isCreate)
        @method('POST')
    @endif
    @if($isCreate)
        <input type="hidden" name="customer_id" value="{{ $customerId ?? '' }}">
    @endif
    <input type="hidden" name="domain" value="{{ !$isCreate ? $website->domain : '' }}">
    <input type="hidden" name="template_id" value="{{ !$isCreate ? $website->template_id : '' }}">
    <div class="form-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="contact_phone">{{ __('menu.phone') }}</label>
                    <input type="text" id="contact_phone" name="contact_information[phone]" class="form-control" value="{{ !$isCreate && isset($website->contact_information['phone']) ? $website->contact_information['phone'] : '' }}">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="contact_email">{{ __('menu.email') }}</label>
                    <input type="email" id="contact_email" name="contact_information[email]" class="form-control" value="{{ !$isCreate && isset($website->contact_information['email']) ? $website->contact_information['email'] : '' }}">
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <label for="contact_address">{{ __('menu.contact_address_link') }}</label>
                    <input type="text" id="contact_address" name="contact_information[address]" class="form-control" placeholder="{{ __('menu.contact_url_placeholder') }}" autocomplete="off"
                        value="{{ !$isCreate && isset($website->contact_information['address']) ? $website->contact_information['address'] : '' }}">
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <label for="contact_geocode">{{ __('menu.contact_geocode_link') }}</label>
                    <input type="text" id="contact_geocode" name="contact_information[geocode]" class="form-control" placeholder="{{ __('menu.contact_url_placeholder') }}" autocomplete="off"
                        value="{{ !$isCreate && isset($website->contact_information['geocode']) ? $website->contact_information['geocode'] : '' }}">
                </div>
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" id="save-contact-btn" class="btn btn-primary" onclick="saveWebsiteContact()">
            <i class="icon-check2" id="save-contact-icon"></i>
            <span id="save-contact-text">{{ __('menu.save') }}</span>
            <span id="save-contact-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i> {{ __('profile.saving') }}
            </span>
        </button>
    </div>
</form>

@if($submit ?? false && ($submit == 1))
@else
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>
@endif
<script>
    function saveWebsiteContact() {
        // Butonu disabled yap ve loading göster
        $('#save-contact-btn').prop('disabled', true);
        $('#save-contact-icon').hide();
        $('#save-contact-text').hide();
        $('#save-contact-loading').show();

        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            resetContactButton();
            return;
        }

        var formData = new FormData(document.getElementById('website-contact-form'));


        save(formData, '{{ route('websites.update', $website->id) }}', '', 'save-contact-btn', '').then(function() {
            resetContactButton();
        }).catch(function() {
            resetContactButton();
        });

    }

    function resetContactButton() {
        $('#save-contact-btn').prop('disabled', false);
        $('#save-contact-icon').show();
        $('#save-contact-text').show();
        $('#save-contact-loading').hide();
    }
</script>

