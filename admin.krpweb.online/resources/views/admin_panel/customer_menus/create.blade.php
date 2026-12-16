@extends('admin_panel.main_layout')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">{{ __('menu.new_customer_menu') }}</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($submit)
                        <form class="form" id="customer-menu-form" action="{{ route('customer-menus.store') }}" method="post">
                    @else
                        <form class="form" id="customer-menu-form" action="#" method="post" onsubmit="return false">
                    @endif
                        @csrf
                        <div class="form-body">
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="menu_customer_id" class="form-control-label"><b>{{ __('menu.customer') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="customer_id" id="menu_customer_id" class="form-control" required onchange="loadMenuWebsites(this.value)">
                                        <option value="">{{ __('menu.select') }}</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }} ({{ $customer->customer_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('customer_id')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="menu_website_id" class="form-control-label"><b>{{ __('menu.websites') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="website_id" id="menu_website_id" class="form-control" required disabled>
                                        <option value="">{{ __('menu.select') }}</option>
                                    </select>
                                    @error('website_id')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="name" class="form-control-label"><b>{{ __('menu.menu_name') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
                                    @error('name')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="url" class="form-control-label"><b>{{ __('menu.menu_url') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" id="url" name="url" class="form-control" value="{{ old('url') }}" required>
                                    @error('url')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="icon" class="form-control-label"><b>{{ __('menu.menu_icon') }}</b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" id="icon" name="icon" class="form-control" value="{{ old('icon') }}" placeholder="{{ __('menu.icon_placeholder') }}">
                                    <small class="form-text text-muted">{{ __('menu.icon_help') }}</small>
                                    @error('icon')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="menu_count" class="form-control-label"><b>{{ __('menu.menu_count') }}</b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="count" id="menu_count" class="form-control" disabled>
                                        <option value="0">{{ __('menu.select') }}</option>
                                    </select>
                                    @error('count')
                                        <small class="form-text text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-12">
                                    @if($submit)
                                        <button type="submit" class="btn btn-primary">{{ __('menu.save') }}</button>
                                    @else
                                        <button type="button" onclick="formSubmit()" id="submit_button" class="btn btn-primary">{{ __('menu.save') }}</button>
                                    @endif
                                    <a href="{{ route('customer-menus.index') }}" class="btn btn-secondary">{{ __('menu.cancel') }}</a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>
<script>
    // Customer seçildiğinde websites'leri AJAX ile yükle
    function loadMenuWebsites(customerId) {
        var websiteSelect = document.getElementById('menu_website_id');
        
        if (!customerId || customerId === '') {
            // Customer seçilmediyse website select'i disabled yap ve temizle
            websiteSelect.disabled = true;
            websiteSelect.innerHTML = '<option value="">{{ __('menu.select') }}</option>';
            websiteSelect.removeAttribute('required');
            return;
        }
        
        // Loading göster
        websiteSelect.disabled = true;
        websiteSelect.innerHTML = '<option value="">{{ __('menu.loading') }}</option>';
        
        // AJAX ile websites'leri çek
        fetch('{{ route("get-websites", ":customer_id") }}'.replace(':customer_id', customerId))
            .then(response => response.json())
            .then(data => {
                // Select'i temizle
                websiteSelect.innerHTML = '<option value="">{{ __('menu.select') }}</option>';
                
                // Websites'leri ekle
                if (data && data.length > 0) {
                    data.forEach(function(website) {
                        var option = document.createElement('option');
                        option.value = website.id;
                        option.textContent = website.domain;
                        websiteSelect.appendChild(option);
                    });
                }
                
                // Select'i aktif et ve required yap
                websiteSelect.disabled = false;
                websiteSelect.setAttribute('required', 'required');
            })
            .catch(error => {
                console.error('Websites yüklenirken hata oluştu:', error);
                websiteSelect.innerHTML = '<option value="">{{ __('menu.select') }}</option>';
                websiteSelect.disabled = false;
            });
    }

    // Count select'ini yükle
    function loadMenuCount(customerId, websiteId, isCreate) {
        var countSelect = document.getElementById('menu_count');
        
        if (!customerId || !websiteId) {
            countSelect.disabled = true;
            countSelect.innerHTML = '<option value="0">{{ __('menu.select') }}</option>';
            return;
        }
        
        // Loading göster
        countSelect.disabled = true;
        countSelect.innerHTML = '<option value="0">{{ __('menu.loading') }}</option>';
        
        // AJAX ile count'u çek
        fetch('{{ route("get-menu-count", [":customer_id", ":website_id"]) }}'
            .replace(':customer_id', customerId)
            .replace(':website_id', websiteId))
            .then(response => response.json())
            .then(data => {
                // Select'i temizle
                countSelect.innerHTML = '<option value="0">{{ __('menu.select') }}</option>';
                
                var maxCount = data.max_count || 0;
                // Create ise maxCount + 1'e kadar, Edit ise maxCount'a kadar
                var limit = isCreate ? maxCount + 1 : maxCount;
                
                // Count option'larını ekle
                for (var i = 1; i <= limit; i++) {
                    var option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    countSelect.appendChild(option);
                }
                
                // Select'i aktif et
                countSelect.disabled = false;
            })
            .catch(error => {
                console.error('Count yüklenirken hata oluştu:', error);
                countSelect.innerHTML = '<option value="0">{{ __('menu.select') }}</option>';
                countSelect.disabled = false;
            });
    }

    // Sayfa yüklendiğinde eğer customer seçiliyse websites'leri yükle
    $(document).ready(function() {
        var customerId = $('#menu_customer_id').val();
        if (customerId) {
            loadMenuWebsites(customerId);
        }
        
        // Website select değiştiğinde count'u yükle
        $('#menu_website_id').on('change', function() {
            var customerId = $('#menu_customer_id').val();
            var websiteId = $(this).val();
            if (customerId && websiteId) {
                loadMenuCount(customerId, websiteId, true);
            } else {
                var countSelect = document.getElementById('menu_count');
                countSelect.disabled = true;
                countSelect.innerHTML = '<option value="0">{{ __('menu.select') }}</option>';
            }
        });
    });

    // Form submit fonksiyonu (AJAX ile)
    async function formSubmit() {
        let error = false;
        var customerId = document.getElementById('menu_customer_id').value;
        var websiteId = document.getElementById('menu_website_id').value;
        var name = document.getElementById('name').value;
        var url = document.getElementById('url').value;

        // Validation
        if (!customerId || customerId === '') {
            $('#menu_customer_id').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.customer') }} {{ __('menu.required_fields') }}'
            });
            error = true;
            return false;
        }

        if (!websiteId || websiteId === '') {
            $('#menu_website_id').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.websites') }} {{ __('menu.required_fields') }}'
            });
            error = true;
            return false;
        }

        if (!name || name === '') {
            $('#name').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.menu_name') }} {{ __('menu.required_fields') }}'
            });
            error = true;
            return false;
        }

        if (!url || url === '') {
            $('#url').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.menu_url') }} {{ __('menu.required_fields') }}'
            });
            error = true;
            return false;
        }

        if (error) {
            return false;
        }

        var formData = new FormData(document.getElementById('customer-menu-form'));
        $('#submit_button').prop('disabled', true);
        
        save(formData, '{{ route('customer-menus.store') }}', '', '');

        setTimeout(() => {
            window.open('{{ route('customer-menus.index') }}', '_self');
        }, 2000);
    }

    // Form validation (sadece submit_form true ise)
    @if($submit)
    document.getElementById('customer-menu-form').addEventListener('submit', function(e) {
        var customerId = document.getElementById('menu_customer_id').value;
        var websiteId = document.getElementById('menu_website_id').value;
        var name = document.getElementById('name').value;
        var url = document.getElementById('url').value;

        if (!customerId || !websiteId || !name || !url) {
            e.preventDefault();
            alert('{{ __('menu.required_fields') }}');
            return false;
        }
    });
    @endif
</script>
@endsection

