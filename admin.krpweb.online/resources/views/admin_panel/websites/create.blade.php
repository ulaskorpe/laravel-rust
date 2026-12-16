@extends('admin_panel.main_layout')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">{{ __('menu.new_website') }}</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($submit)
                        <form class="form" id="website-form" action="{{ route('websites.store') }}" method="post">
                    @else
                        <form class="form" id="website-form" action="#" method="post" onsubmit="return false">
                    @endif
                        @csrf
                        <div class="form-body" style="height: 300px">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group" style="position: relative;">
                                        <label for="selected_customer_id">{{ __('menu.customer') }} <span class="text-danger">*</span></label>
                                        <input type="hidden" id="selected_customer_id" name="customer_id" value="{{ $customerId ?? '' }}">
                                        <input type="text" id="customer_input" 
                                        class="form-control" placeholder="{{ __('menu.search_customer') }}" 
                                        autocomplete="off" value="{{ $customerId ? \App\Models\Customer::find($customerId)?->name : '' }}">
                                        <div id="customer_suggestions" class="list-group position-absolute" style="display: none; z-index: 9999; max-height: 200px; overflow-y: auto; width: 100%; background: white; border: 1px solid #ddd; border-radius: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="domain">{{ __('menu.domain') }} <span class="text-danger">*</span></label>
                                        <input type="text" id="domain" name="domain" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="template_id" name="template_id" value="0">
                        </div>
                        <div class="form-actions right">
                            <a href="{{ route('dashboard') }}" class="btn btn-warning">
                                <i class="icon-cross2"></i> {{ __('menu.cancel') }}
                            </a>
                            @if($submit==1)
                                <button type="submit" class="btn btn-primary">
                                    <i class="icon-check2"></i> {{ __('menu.save') }}
                                </button>
                            @else
                                <button type="button" onclick="formSubmit()" id="submit_button" class="btn btn-primary">
                                    <i class="icon-check2"></i> {{ __('menu.save') }}
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
@if($submit==1)
@else
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>
@endif
<script>
    // Customer autocomplete
    (function() {
        var autocompleteTimeout = null;
        var selectedCustomerId = {{ $customerId ?? 'null' }};
        var selectedCustomerName = '{{ $customerId ? addslashes(\App\Models\Customer::find($customerId)?->name) : '' }}';

        $('#customer_input').on('input', function() {
            var query = $(this).val();

            clearTimeout(autocompleteTimeout);

            // Eğer input boşsa veya çok kısa ise selected_customer_id'yi temizle
            if (!query || query.length < 2) {
                $('#customer_suggestions').hide().empty();
                $('#selected_customer_id').val('');
                selectedCustomerId = null;
                selectedCustomerName = null;
                return;
            }

            autocompleteTimeout = setTimeout(function() {
                $.ajax({
                    url: '{{ route("websites.customer-autocomplete") }}',
                    type: 'GET',
                    data: { q: query },
                    success: function(customers) {
                        var suggestions = $('#customer_suggestions');
                        suggestions.empty();

                        if (customers.length > 0) {
                            customers.forEach(function(customer) {
                                var item = $('<a href="#" class="list-group-item list-group-item-action customer-suggestion" data-id="' + customer.id + '" data-name="' + customer.name + '">' + customer.text + '</a>');
                                suggestions.append(item);
                            });
                            suggestions.show();
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function() {
                        $('#customer_suggestions').hide().empty();
                    }
                });
            }, 300);
        });

        $(document).on('click', '.customer-suggestion', function(e) {
            e.preventDefault();
            selectedCustomerId = $(this).data('id');
            selectedCustomerName = $(this).data('name');
            $('#selected_customer_id').val(selectedCustomerId);
            $('#customer_input').val(selectedCustomerName);
            $('#customer_suggestions').hide().empty();
        });

        // customer_input blur olduğunda kontrol et
        $('#customer_input').on('blur', function() {
            var inputValue = $(this).val();
            var customerIdValue = $('#selected_customer_id').val();
            
            // Eğer input'ta yazı var ama selected_customer_id yoksa veya boşsa, selected_customer_id'yi temizle
            if (inputValue && (!customerIdValue || customerIdValue === '' || customerIdValue === 'null')) {
                // Kullanıcı yazı yazmış ama seçim yapmamış, selected_customer_id'yi temizle
                $('#selected_customer_id').val('');
                selectedCustomerId = null;
                selectedCustomerName = null;
            }
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('#customer_input, #customer_suggestions').length) {
                $('#customer_suggestions').hide();
            }
        });
    })();

    @if($submit==1)
    document.getElementById('website-form').addEventListener('submit', function(e) {
        var customerId = document.getElementById('selected_customer_id').value;
        var domain = document.getElementById('domain').value.trim();

        // customer_id kontrolü - null, undefined, boş string kontrolü
        if (!customerId || customerId === '' || customerId === 'null' || customerId === null) {
            e.preventDefault();
            $('#customer_input').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.customer_selection_required_detail') }}'
            });
            return false;
        }

        if (!domain) {
            e.preventDefault();
            $('#domain').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.domain_required') }}'
            });
            return false;
        }
        
        // customer_id'yi tekrar kontrol et ve form'a ekle
        var customerIdValue = $('#selected_customer_id').val();
        if (!customerIdValue || customerIdValue === '' || customerIdValue === 'null') {
            e.preventDefault();
            $('#customer_input').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.customer_selection_required_detail') }}'
            });
            return false;
        }
    });
    @else
    async function formSubmit() {
        let error = false;
        
        var customerId = document.getElementById('selected_customer_id').value.trim();
        var domain = document.getElementById('domain').value.trim();

        if (!customerId) {
            $('#customer_input').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.customer_selection_required') }}'
            });
            error = true;
            return false;
        }

        if (!domain) {
            $('#domain').focus();
            Swal.fire({
                icon: 'error',
                text: '{{ __('menu.domain_required') }}'
            });
            error = true;
            return false;
        }
        
        var formData = new FormData(document.getElementById('website-form'));
        $('#submit_button').prop('disabled', true);
        save(formData, '{{ route('websites.store') }}', '', '');
        
        setTimeout(() => {
            window.open("{{route('dashboard')}}", "_self");
        }, 2000);
    }
    @endif
</script>
@endsection
