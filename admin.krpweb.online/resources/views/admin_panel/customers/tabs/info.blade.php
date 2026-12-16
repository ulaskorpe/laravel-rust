@php
    $isAdmin = isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings;
    $updateRoute = $isAdmin ? route('customer-settings-post') : route('customers.update', $customer->id);
@endphp


<form class="form ml-2" id="customer-info-form" action="{{ $updateRoute }}" method="post" onsubmit="return false;">
    @csrf
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="customer_code">{{ __('menu.customer_code') }}</label>
                    <input type="text" id="customer_code" value="{{ $customer->customer_code }}" class="form-control" disabled>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="name">{{ __('menu.full_name') }} <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" value="{{ $customer->name }}" class="form-control" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="company_name">{{ __('menu.company_name') }}</label>
                    <input type="text" id="company_name" name="company_name" value="{{ $customer->company_name }}" class="form-control">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="email">{{ __('menu.email') }} <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" value="{{ $customer->email }}" class="form-control" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="phone_number">{{ __('menu.phone_number') }} <span class="text-danger">*</span></label>
                    <input type="text" id="phone_number" name="phone_number" value="{{ $customer->phone_number }}" class="form-control" required>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="{{ (isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings) ? 'col-md-12' : 'col-md-6' }}">
                <div class="form-group">
                    <label for="nationality">{{ __('menu.nationality') }}</label>
                    <select name="nationality" id="nationality" class="form-control">
                        <option value="">{{ __('menu.search_country') }}</option>
                        @foreach($countries ?? [] as $country)
                            <option value="{{ $country->id }}" {{ (isset($customer->nationality) && $customer->nationality == $country->id) ? 'selected' : '' }}>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            
        </div>
        @if(false)
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label>{{ __('menu.services') }}</label>
                    @php
                        $selectedServices = $customer->services ?? [];
                    @endphp
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; border-radius: 4px; padding-left:50px">
                        @foreach($services as $service)
                            <div class="form-check mb-2 d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" name="services[]" value="{{ $service->id }}" id="service_{{ $service->id }}" {{ in_array($service->id, $selectedServices) ? 'checked' : '' }}
                                style="margin-left: 0px;"
                                >
                                <label class="form-check-label ml-2 mb-0" for="service_{{ $service->id }}">
                                    {{ $service->name }}
                                </label>
                            </div>
                        @endforeach
                        @if($services->isEmpty())
                            <p class="text-muted">Henüz servis eklenmemiş. <a href="{{ route('services.create') }}">Servis eklemek için tıklayın</a></p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="saveCustomerInfo()">
            <i class="icon-check2"></i> {{ __('menu.save') }}
        </button>
    </div>
</form>

<script>
    function saveCustomerInfo() {
        var formData = new FormData(document.getElementById('customer-info-form'));
        @if(isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings)
        save(formData, '{{ route('customer-settings-post') }}', '', '', '{{ route('customer-settings') }}');
        @else
        save(formData, '{{ $updateRoute }}', '', '', '{{ route('customers.edit', $customer->id) }}');
        @endif
    }
</script>

