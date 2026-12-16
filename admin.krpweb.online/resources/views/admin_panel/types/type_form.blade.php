@extends('admin_panel.main_layout')

@section('content')
<div class="mb-3">
    <a href="{{ route('sudo.types.index') }}" class="btn btn-secondary">
        <i class="glyphicon glyphicon-arrow-left"></i> Geri Dön
    </a>
</div>

<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">
                    {{ $isEdit ? 'Type Güncelle' : 'Yeni Type Oluştur' }}
                </h3>
                <a href="{{ route('sudo.types.index') }}" class="btn btn-secondary">
                    <i class="glyphicon glyphicon-arrow-left"></i> Geri Dön
                </a>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 50px;padding-right: 50px;">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ $formAction }}" method="POST">
                        @csrf
                        @if($isEdit)
                            @method('PUT')
                        @endif

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="customer_id" class="form-control-label"><b>Müşteri</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                @if($isEdit)
                                    <input type="text" class="form-control" value="{{ $type->customer ? $type->customer->name : '-' }}" disabled>
                                    <input type="hidden" name="customer_id" value="{{ $type->customer_id }}">
                                @else
                                    <select name="customer_id" id="customer_id" class="form-control" onchange="loadWebsitesForType(this.value)">
                                        <option value="">Seçiniz</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ old('customer_id', $type->customer_id) == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </div>

                        <div id="website_id_div">
                            @if(!$isEdit && $type->customer_id && count($websites) > 0)
                                <div class="row form-group">
                                    <div class="col col-md-3">
                                        <label for="website_id" class="form-control-label"><b>Web Site</b></label>
                                    </div>
                                    <div class="col-12 col-md-9">
                                        <select name="website_id" id="website_id" class="form-control" onchange="updateCountForType()">
                                            <option value="">Seçiniz</option>
                                            @foreach($websites as $website)
                                                <option value="{{ $website->id }}" {{ old('website_id', $type->website_id) == $website->id ? 'selected' : '' }}>
                                                    {{ $website->domain }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @elseif($isEdit)
                                <div class="row form-group">
                                    <div class="col col-md-3">
                                        <label for="website_id" class="form-control-label"><b>Web Site</b></label>
                                    </div>
                                    <div class="col-12 col-md-9">
                                        <input type="text" class="form-control" value="{{ $type->website ? $type->website->domain : '-' }}" disabled>
                                        <input type="hidden" name="website_id" value="{{ $type->website_id }}">
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="name" class="form-control-label"><b>Adı <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $type->name ?? '') }}" required>
                            </div>
                        </div>

                        @php
                        $fieldOptions = $fieldOptions ?? [];
                        $selectedFields = collect(old('fields', $selectedFields ?? []))
                            ->map(fn ($field) => trim($field))
                            ->filter()
                            ->values()
                            ->all();
                        @endphp

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Alanlar</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <div class="row">
                                    @foreach ($fieldOptions as $field)
                                        @php
                                            $fieldId = 'field_' . \Illuminate\Support\Str::slug($field, '_');
                                        @endphp
                                        <div class="col-md-4 col-sm-6 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="fields[]" id="{{ $fieldId }}" value="{{ $field }}" {{ in_array($field, $selectedFields, true) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="{{ $fieldId }}">{{ $field }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <small class="form-text text-muted">Post içerikleri için kullanılacak alanları seçin.</small>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Single</b></label>
                            </div>
                            <div class="col-12 col-md-9 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="single" id="single" value="1" {{ old('single', $type->single ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="single">Tekil içerik</label>
                                </div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Active</b></label>
                            </div>
                            <div class="col-12 col-md-9 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="active" id="active" value="1" {{ old('active', $type->active ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="active">Aktif</label>
                                </div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Has Keywords</b></label>
                            </div>
                            <div class="col-12 col-md-9 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_keywords" id="has_keywords" value="1" {{ old('has_keywords', $type->has_keywords ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="has_keywords">Keywords var</label>
                                </div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Has Images</b></label>
                            </div>
                            <div class="col-12 col-md-9 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_images" id="has_images" value="1" {{ old('has_images', $type->has_images ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="has_images">Resimler var</label>
                                </div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>Show in Menu</b></label>
                            </div>
                            <div class="col-12 col-md-9 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="show_in_menu" id="show_in_menu" value="1" {{ old('show_in_menu', $type->show_in_menu ?? false) ? 'checked' : '' }} onchange="toggleMenuFields()">
                                    <label class="form-check-label" for="show_in_menu">Menüde göster</label>
                                </div>
                            </div>
                        </div>

                        <div id="menu_fields" style="display: {{ old('show_in_menu', $type->show_in_menu ?? false) ? 'block' : 'none' }};">
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="count" class="form-control-label"><b>Sıralama <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="count" id="count" class="form-control" required>
                                        @php
                                            $currentCount = old('count', $type->count ?? 1);
                                            $maxCount = $maxCount ?? 1;
                                        @endphp
                                        @for($i = 1; $i <= $maxCount; $i++)
                                            <option value="{{ $i }}" {{ $currentCount == $i ? 'selected' : '' }}>{{ $i }}</option>
                                        @endfor
                                    </select>
                                    <small class="form-text text-muted">Menüdeki sıralama numarası</small>
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="icon" class="form-control-label"><b>Icon <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" name="icon" id="icon" class="form-control" value="{{ old('icon', $type->icon ?? '') }}" placeholder="Örn: fa fa-home" required>
                                    <small class="form-text text-muted">Font Awesome icon sınıfı (örn: fa fa-home)</small>
                                </div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3"></div>
                            <div class="col-12 col-md-9">
                                <a href="{{ route('sudo.types.index') }}" class="btn btn-secondary mr-2">
                                    <i class="glyphicon glyphicon-arrow-left"></i> Geri Dön
                                </a>
                                <button type="submit" class="btn btn-primary" style="width: 300px;">
                                    {{ $isEdit ? 'Güncelle' : 'Kaydet' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleMenuFields() {
        const showInMenu = document.getElementById('show_in_menu').checked;
        const menuFields = document.getElementById('menu_fields');
        
        if (showInMenu) {
            menuFields.style.display = 'block';
            const countSelect = document.getElementById('count');
            const iconInput = document.getElementById('icon');
            if (countSelect) countSelect.required = true;
            if (iconInput) iconInput.required = true;
        } else {
            menuFields.style.display = 'none';
            const countSelect = document.getElementById('count');
            const iconInput = document.getElementById('icon');
            if (countSelect) countSelect.required = false;
            if (iconInput) iconInput.required = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggleMenuFields();
    });
</script>

@if(!$isEdit)
@section('scripts')
<script>
    // jQuery'nin yüklendiğinden emin ol - scripts section'ından sonra çalışacak
    (function() {
        function initTypeForm() {
            if (typeof jQuery === 'undefined') {
                console.error('jQuery is not loaded!');
                return;
            }
            
            function loadWebsitesForType(customerId) {
                if (!customerId) {
                    jQuery('#website_id_div').html('');
                    return;
                }
                
                var url = '{{ route('get-websites-for-type', ['customerId' => 'PLACEHOLDER']) }}';
                url = url.replace('PLACEHOLDER', customerId) + '?onchange=updateCountForType()';
                jQuery.get(url, function(data) {
                    jQuery('#website_id_div').html(data);
                });
            }
            
            window.updateCountForType = function() {
                var customerId = jQuery('#customer_id').val();
                var websiteId = jQuery('#website_id').val();
                var countSelect = jQuery('#count');
                
                if (customerId && websiteId && countSelect.length) {
                    jQuery.ajax({
                        url: '{{ route("sudo.types.get-max-count") }}',
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        data: {
                            customer_id: customerId,
                            website_id: websiteId
                        },
                        success: function(data) {
                            if (data.maxCount !== undefined) {
                                var maxCount = data.maxCount + 1; // Create için +1
                                countSelect.empty();
                                for (var i = 1; i <= maxCount; i++) {
                                    var option = jQuery('<option></option>').attr('value', i).text(i);
                                    if (i === maxCount) {
                                        option.attr('selected', true);
                                    }
                                    countSelect.append(option);
                                }
                            }
                        },
                        error: function(error) {
                            console.error('Error:', error);
                        }
                    });
                }
            };
            
            window.loadWebsitesForType = loadWebsitesForType;
            
            // Sayfa yüklendiğinde eğer customer_id seçiliyse websites'i yükle
            jQuery(document).ready(function() {
                var customerId = jQuery('#customer_id').val();
                if (customerId) {
                    loadWebsitesForType(customerId);
                }
            });
        }
        
        // jQuery yüklenene kadar bekle
        if (typeof jQuery !== 'undefined') {
            initTypeForm();
        } else {
            // jQuery yüklenene kadar bekle
            var checkJQuery = setInterval(function() {
                if (typeof jQuery !== 'undefined') {
                    clearInterval(checkJQuery);
                    initTypeForm();
                }
            }, 100);
        }
    })();
</script>
@endsection
@endif
