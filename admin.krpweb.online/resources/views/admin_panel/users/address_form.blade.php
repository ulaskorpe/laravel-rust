<form id="admin-address-form" name="admin-address-form">
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
    <input type="hidden" name="address_id" id="address_id" value="{{ $address ? $address->id : 0 }}">
    
    <div class="row form-group">
        <div class="col-md-6">
            <label for="address_name" class="form-control-label"><b>Adres Adı</b></label>
            <input type="text" name="address_name" id="address_name" class="form-control" 
                   value="{{ $address ? $address->name : '' }}" required maxlength="100">
        </div>
        <div class="col-md-6">
            <label for="type" class="form-control-label"><b>Adres Tipi</b></label>
            <select name="type" id="type" class="form-control" required>
                <option value="">Seçiniz</option>
                <option value="home" {{ $address && $address->type == 'home' ? 'selected' : '' }}>Ev</option>
                <option value="work" {{ $address && $address->type == 'work' ? 'selected' : '' }}>İş</option>
                <option value="other" {{ $address && $address->type == 'other' ? 'selected' : '' }}>Diğer</option>
            </select>
        </div>
    </div>

    <div class="row form-group">
        <div class="col-md-6">
            <label for="city_id" class="form-control-label"><b>Şehir</b></label>
            <select name="city_id" id="city_id" class="form-control" onchange="adminTownSelect()" required>
                <option value="">Seçiniz</option>
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" {{ $address && $address->city_id == $city->id ? 'selected' : '' }}>
                        {{ $city->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label for="town_id" class="form-control-label"><b>İlçe</b></label>
            <select name="town_id" id="town_id" class="form-control" onchange="adminDistrictSelect()" disabled required>
                <option value="">Seçiniz</option>
            </select>
        </div>
    </div>

    <div class="row form-group">
        <div class="col-md-6">
            <label for="district_id" class="form-control-label"><b>Bölge</b></label>
            <select name="district_id" id="district_id" class="form-control" onchange="adminNeighborhoodSelect()" disabled required>
                <option value="">Seçiniz</option>
            </select>
        </div>
        <div class="col-md-6">
            <label for="neighborhood_id" class="form-control-label"><b>Mahalle</b></label>
            <select name="neighborhood_id" id="neighborhood_id" class="form-control" disabled required>
                <option value="">Seçiniz</option>
            </select>
        </div>
    </div>

    <div class="row form-group">
        <div class="col-md-12">
            <label for="address_text" class="form-control-label"><b>Adres</b></label>
            <input type="text" name="address_text" id="address_text" class="form-control" 
                   value="{{ $address ? $address->address : '' }}" required maxlength="255" 
                   placeholder="Bina ve numara bilgisi">
        </div>
    </div>

    <div class="row form-group">
        <div class="col-md-12">
            <label class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="selected" id="selected" 
                       value="1" {{ $address && $address->selected ? 'checked' : '' }}>
                <span class="custom-control-indicator"></span>
                <span class="custom-control-description">Birincil Adres</span>
            </label>
        </div>
    </div>

    <div class="form-actions right">
        <button type="button" class="btn btn-primary" onclick="adminAddressFormSubmit()">
            <i class="icon-check2"></i> {{ $address ? 'Güncelle' : 'Ekle' }}
        </button>
        <button type="button" class="btn btn-secondary" onclick="closeAddressModal()">İptal</button>
    </div>
</form>

<script>
@if($address)
    // Mevcut adres için select'leri doldur
    $(document).ready(function() {
        adminTownSelect({{ $address->town_id }}, {{ $address->city_id }});
        setTimeout(function() {
            adminDistrictSelect({{ $address->district_id }}, {{ $address->town_id }});
            setTimeout(function() {
                adminNeighborhoodSelect({{ $address->neighborhood_id }}, {{ $address->district_id }});
            }, 300);
        }, 300);
    });
@endif

function adminTownSelect(selectedTownId = 0, cityId = null) {
    const selectedCityId = cityId || $('#city_id').val();
    const userId = {{ $user->id ?? 0 }};
    
    if (selectedCityId && selectedCityId != '') {
        $.ajax({
            url: "{{route('users.town-select', ['user' => 0, 'cityId' => 0])}}".replace('/0/town-select', '/'+userId+'/town-select').replace('/0', '/'+selectedCityId),
            type: 'GET',
            success: function(data) {
                $('#town_id').prop('disabled', false);
                $('#town_id').html('<option value="">Seçiniz</option>');
                data.forEach(function(town) {
                    const option = $('<option></option>').attr('value', town.id).text(town.name);
                    if (selectedTownId && town.id == selectedTownId) {
                        option.attr('selected', true);
                    }
                    $('#town_id').append(option);
                });
            },
            error: function() {
                console.error('İlçe verileri yüklenemedi');
            }
        });
    } else {
        $('#town_id').prop('disabled', true);
        $('#town_id').html('<option value="">Seçiniz</option>');
        $('#district_id').prop('disabled', true);
        $('#district_id').html('<option value="">Seçiniz</option>');
        $('#neighborhood_id').prop('disabled', true);
        $('#neighborhood_id').html('<option value="">Seçiniz</option>');
    }
}

function adminDistrictSelect(selectedDistrictId = 0, townId = null) {
    const selectedTownId = townId || $('#town_id').val();
    const userId = {{ $user->id ?? 0 }};
    
    if (selectedTownId && selectedTownId != '') {
        $.ajax({
            url: "{{route('users.district-select', ['user' => 0, 'townId' => 0])}}".replace('/0/district-select', '/'+userId+'/district-select').replace('/0', '/'+selectedTownId),
            type: 'GET',
            success: function(data) {
                $('#district_id').prop('disabled', false);
                $('#district_id').html('<option value="">Seçiniz</option>');
                data.forEach(function(district) {
                    const option = $('<option></option>').attr('value', district.id).text(district.name);
                    if (selectedDistrictId && district.id == selectedDistrictId) {
                        option.attr('selected', true);
                    }
                    $('#district_id').append(option);
                });
            },
            error: function() {
                console.error('Bölge verileri yüklenemedi');
            }
        });
    } else {
        $('#district_id').prop('disabled', true);
        $('#district_id').html('<option value="">Seçiniz</option>');
        $('#neighborhood_id').prop('disabled', true);
        $('#neighborhood_id').html('<option value="">Seçiniz</option>');
    }
}

function adminNeighborhoodSelect(selectedNeighborhoodId = 0, districtId = null) {
    const selectedDistrictId = districtId || $('#district_id').val();
    const userId = {{ $user->id ?? 0 }};
    
    if (selectedDistrictId && selectedDistrictId != '') {
        $.ajax({
            url: "{{route('users.neighborhood-select', ['user' => 0, 'districtId' => 0])}}".replace('/0/neighborhood-select', '/'+userId+'/neighborhood-select').replace('/0', '/'+selectedDistrictId),
            type: 'GET',
            success: function(data) {
                $('#neighborhood_id').prop('disabled', false);
                $('#neighborhood_id').html('<option value="">Seçiniz</option>');
                data.forEach(function(neighborhood) {
                    const option = $('<option></option>').attr('value', neighborhood.id)
                        .text(neighborhood.name + (neighborhood.postal_code ? ' [' + neighborhood.postal_code + ']' : ''));
                    if (selectedNeighborhoodId && neighborhood.id == selectedNeighborhoodId) {
                        option.attr('selected', true);
                    }
                    $('#neighborhood_id').append(option);
                });
            },
            error: function() {
                console.error('Mahalle verileri yüklenemedi');
            }
        });
    } else {
        $('#neighborhood_id').prop('disabled', true);
        $('#neighborhood_id').html('<option value="">Seçiniz</option>');
    }
}

function adminAddressFormSubmit() {
    // Validasyon
    if (!$('#address_name').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen adres adı giriniz' });
        return;
    }
    if (!$('#type').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen adres tipi seçiniz' });
        return;
    }
    if (!$('#city_id').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen şehir seçiniz' });
        return;
    }
    if (!$('#town_id').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen ilçe seçiniz' });
        return;
    }
    if (!$('#district_id').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen bölge seçiniz' });
        return;
    }
    if (!$('#neighborhood_id').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen mahalle seçiniz' });
        return;
    }
    if (!$('#address_text').val()) {
        Swal.fire({ icon: 'error', text: 'Lütfen adres bilgisi giriniz' });
        return;
    }

    const formData = new FormData(document.getElementById('admin-address-form'));
    const userId = {{ $user->id ?? 0 }};
    
    $.ajax({
        url: "{{route('users.addresses.store', ['user' => 0])}}".replace('/0/', '/'+userId+'/'),
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.status === 'success') {
                Swal.fire({
                    title: 'Başarılı',
                    text: response.message,
                    icon: 'success',
                    confirmButtonText: 'Tamam'
                }).then(() => {
                    // Modal'ı kapat - Bootstrap versiyonuna göre
                    const modal = document.getElementById('addressFormModal');
                    if (modal) {
                        // jQuery Bootstrap modal (Bootstrap 3/4)
                        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                            jQuery('#addressFormModal').modal('hide');
                        } 
                        // Bootstrap 5 vanilla JS
                        else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            const bsModal = bootstrap.Modal.getInstance(modal);
                            if (bsModal) {
                                bsModal.hide();
                            }
                        } 
                        // Manuel modal kapatma
                        else {
                            modal.style.display = 'none';
                            modal.classList.remove('in');
                            modal.setAttribute('aria-hidden', 'true');
                            document.body.classList.remove('modal-open');
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                            
                            // Backdrop'u kaldır
                            const backdrop = document.getElementById('addressFormModalBackdrop');
                            if (backdrop) {
                                backdrop.remove();
                            }
                        }
                    }
                    location.reload();
                });
            } else {
                Swal.fire({
                    title: 'Hata',
                    text: response.message,
                    icon: 'error',
                    confirmButtonText: 'Tamam'
                });
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire({
                title: 'Hata',
                text: response && response.message ? response.message : 'Bir hata oluştu.',
                icon: 'error',
                confirmButtonText: 'Tamam'
            });
        }
    });
}
</script>

