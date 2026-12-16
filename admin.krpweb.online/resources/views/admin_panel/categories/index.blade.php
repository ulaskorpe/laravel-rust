@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
.category-row {
    cursor: pointer;
    transition: background-color 0.2s;
}
.category-row:hover {
    background-color: #f8f9fa;
}
.sub-categories-container {
    padding-left: 30px;
    background-color: #f8f9fa;
    border-left: 3px solid #007bff;
}
.category-actions {
    white-space: nowrap;
}
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('category.title') }}</h3>

                <a href="{{ route('categories.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> {{ __('category.new') }}
                </a>

            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 50px;padding-right: 50px;">
                    @if(session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    <!-- Customer ve Website Seçim Alanları -->
                    <div class="row form-group" style="display: none;">
                        <div class="col col-md-3">
                            <label for="customer_id" class="form-control-label"><b>{{ __('category.customer') }}</b></label>
                        </div>
                        <div class="col-12 col-md-9">
                            <select name="customer_id" id="customer_id" class="form-control" onchange="loadWebsitesForCategory(this.value)">
                                <option value="">{{ __('category.all_customers') }}</option>
                                @foreach($customers ?? [] as $customer)
                                    <option value="{{ $customer->id }}" {{ isset($selectedCustomerId) && $selectedCustomerId == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="website_id_div" style="display: none;">
                        @if(isset($selectedCustomerId) && $selectedCustomerId && count($websites ?? []) > 0)
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="website_id" class="form-control-label"><b>{{ __('category.website') }}</b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="website_id" id="website_id" class="form-control" onchange="changeWebsiteForCategory(this.value)">
                                        <option value="">{{ __('category.all_websites') }}</option>
                                        @foreach($websites as $website)
                                            <option value="{{ $website->id }}" {{ isset($selectedWebsiteId) && $selectedWebsiteId == $website->id ? 'selected' : '' }}>
                                                {{ $website->domain }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">{{ __('category.order') }}</th>
                                    <th style="width: 80px;">{{ __('category.image') }}</th>
                                    <th>{{ __('category.category_name') }}</th>
                                    <th>{{ __('category.description') }}</th>
                                    <th style="width: 200px;">#</th>
                                </tr>
                            </thead>
                            <tbody id="categories-tbody">
                                @foreach ($categories as $category)
                                    <tr class="category-row" data-category-id="{{ $category->id }}" data-parent-id="0" onclick="toggleCategory({{ $category->id }})">
                                        <td>{{ $category->count ?? 1 }}</td>
                                        <td>
                                            @if($category->icon && $category->iconMedia)
                                                @php
                                                    $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                                                    $imageServer = rtrim($imageServer, '/');
                                                    $imageUrl = $imageServer . '/get-files/' . $category->icon;
                                                @endphp
                                                <img src="{{ $imageUrl }}" alt="{{ $category->name }}" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.style.display='none'">
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <i class="bi bi-chevron-right category-toggle" id="toggle-{{ $category->id }}" onclick="event.stopPropagation(); toggleCategory({{ $category->id }})"></i>
                                            {{ $category->name }}
                                        </td>
                                        <td>{{ $category->description ?? '-' }}</td>
                                        <td class="category-actions">
                                            <a href="{{ route('categories.create', ['parent_id' => $category->id]) }}" class="btn btn-sm btn-success" title="{{ __('category.add_subcategory') }}" onclick="event.stopPropagation();">
                                                <i class="bi bi-plus-lg"></i>
                                            </a>
                                            <a href="{{ route('categories.edit', $category->id) }}" class="btn btn-sm btn-primary" title="{{ __('category.edit_action') }}" onclick="event.stopPropagation();">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('categories.destroy') }}" method="POST" class="d-inline" onsubmit="return toggleShow(event, this, {{ $category->id }});">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="id" value="{{ $category->id }}">
                                                <button type="submit" class="btn btn-sm {{ $category->show ? 'btn-danger' : 'btn-success' }}" title="{{ $category->show ? __('category.hide') : __('category.show_action') }}" onclick="event.stopPropagation();">
                                                    <i class="bi {{ $category->show ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr id="sub-{{ $category->id }}" style="display:none;" class="sub-category-row" data-parent-id="{{ $category->id }}">
                                        <td colspan="5" class="sub-categories-container">
                                            <div id="sub-content-{{ $category->id }}"></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script>
    // Customer seçildiğinde websites'leri yükle
    function loadWebsitesForCategory(customerId) {
        if (!customerId) {
            $('#website_id_div').html('');
            // Customer seçilmediğinde session'dan customer_id'yi temizle
            changeCustomerForCategory('');
            return;
        }

        // Customer'ı session'a kaydet
        changeCustomerForCategory(customerId);

        // Websites'leri AJAX ile yükle
        $.get('{{ route("get-websites", 0) }}'.replace('0', customerId))
            .done(function(data) {
                var html = '<div class="row form-group">';
                html += '<div class="col col-md-3">';
                html += '<label for="website_id" class="form-control-label"><b>{{ __('category.website') }}</b></label>';
                html += '</div>';
                html += '<div class="col-12 col-md-9">';
                html += '<select name="website_id" id="website_id" class="form-control" onchange="changeWebsiteForCategory(this.value)">';
                html += '<option value="">{{ __('category.all_websites') }}</option>';

                if (data && data.length > 0) {
                    data.forEach(function(website) {
                        html += '<option value="' + website.id + '">' + website.domain + '</option>';
                    });
                }

                html += '</select>';
                html += '</div>';
                html += '</div>';

                $('#website_id_div').html(html);
            })
            .fail(function() {
                $('#website_id_div').html('');
            });
    }

    // Customer'ı session'a kaydet
    function changeCustomerForCategory(customerId) {
        $.post('{{ route("change-customer") }}', {
            customer_id: customerId,
            _token: '{{ csrf_token() }}'
        }).done(function() {
            // Customer değiştiğinde sayfayı yenile
            window.location.reload();
        });
    }

    // Website'ı session'a kaydet
    function changeWebsiteForCategory(websiteId) {
        $.post('{{ route("change-website") }}', {
            website_id: websiteId,
            _token: '{{ csrf_token() }}'
        }).done(function() {
            // Website değiştiğinde sayfayı yenile
            window.location.reload();
        });
    }

function toggleShow(event, form, categoryId) {
    event.preventDefault();
    const formData = new FormData(form);

    // Butonu ve formu al
    const submitButton = form.querySelector('button[type="submit"]');
    const originalButtonHTML = submitButton ? submitButton.innerHTML : '';
    const originalButtonDisabled = submitButton ? submitButton.disabled : false;

    // CSRF token'ı formdan al veya meta tag'den al
    const csrfToken = form.querySelector('input[name="_token"]')?.value ||
                      document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                      '{{ csrf_token() }}';

    Swal.fire({
        title: '{{ __('category.status_change_title') }}',
        text: '{{ __('category.status_change_text') }}',
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: '{{ __('category.yes') }}',
        cancelButtonText: '{{ __('category.cancel') }}'
    }).then((result) => {
        if (result.isConfirmed) {
            // Butonu disabled yap ve loading göster
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            }

            // AJAX ile gönder
            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                // HttpResponses trait'i 'status' field'ı kullanıyor, 'success' değil
                if (data.status === 'successfull' || data.success) {
                    Swal.fire({
                        title: '{{ __('category.success') }}!',
                        text: data.message || '{{ __('category.status_updated') }}',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    // Hata durumunda butonu eski haline döndür
                    if (submitButton) {
                        submitButton.disabled = originalButtonDisabled;
                        submitButton.innerHTML = originalButtonHTML;
                    }
                    Swal.fire('{{ __('menu.error') }}!', data.message || '{{ __('category.error_occurred') }}', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Hata durumunda butonu eski haline döndür
                if (submitButton) {
                    submitButton.disabled = originalButtonDisabled;
                    submitButton.innerHTML = originalButtonHTML;
                }
                Swal.fire('{{ __('menu.error') }}!', '{{ __('category.error_occurred') }}: ' + error.message, 'error');
            });
        } else {
            // İptal durumunda butonu eski haline döndür (zaten değişmemiş olmalı ama emin olmak için)
            if (submitButton) {
                submitButton.disabled = originalButtonDisabled;
                submitButton.innerHTML = originalButtonHTML;
            }
        }
    });
    return false;
}

var openCategories = {}; // Açık kategorileri takip et

async function toggleCategory(categoryId) {
    const subRow = $('#sub-' + categoryId);
    const toggleIcon = $('#toggle-' + categoryId);
    const parentId = 0; // Ana kategoriler için parent_id = 0

    // Eğer açıksa kapat
    if (subRow.is(':visible')) {
        subRow.slideUp(300);
        toggleIcon.removeClass('bi-chevron-down').addClass('bi-chevron-right');
        delete openCategories[categoryId];
        // Alt kategorileri de temizle
        $('#sub-content-' + categoryId).html('');
    } else {
        // Aynı seviyedeki diğer kategorileri kapat (parent_id = 0 olanlar)
        $('.category-row[data-parent-id="0"]').each(function() {
            const otherId = $(this).data('category-id');
            if (otherId && otherId != categoryId && openCategories[otherId]) {
                $('#sub-' + otherId).slideUp(300);
                $('#toggle-' + otherId).removeClass('bi-chevron-down').addClass('bi-chevron-right');
                delete openCategories[otherId];
                // Alt kategorileri de temizle
                $('#sub-content-' + otherId).html('');
            }
        });

        // Bu kategoriyi aç
        subRow.slideDown(300);
        toggleIcon.removeClass('bi-chevron-right').addClass('bi-chevron-down');
        openCategories[categoryId] = true;

        // Alt kategorileri yükle
        await loadSubCategories(categoryId);
    }
}

async function loadSubCategories(categoryId) {
    const contentDiv = $('#sub-content-' + categoryId);

    // Eğer zaten yüklendiyse tekrar yükleme
    if (contentDiv.html().trim() !== '') {
        return;
    }

    try {
        const response = await $.get('{{ route('categories.show-sub-categories', 0) }}'.replace('0', categoryId));
        contentDiv.html(response);
    } catch (error) {
        contentDiv.html('<div class="alert alert-warning">{{ __('category.subcategory_load_error') }}</div>');
    }
}

// Alt kategoriler için toggle fonksiyonu (sub_categories.blade.php'den çağrılacak)
async function toggleSubCategory(categoryId, parentId) {
    const subRow = $('#sub-' + categoryId);
    const toggleIcon = $('#toggle-' + categoryId);

    // Eğer açıksa kapat
    if (subRow.is(':visible')) {
        subRow.slideUp(300);
        toggleIcon.removeClass('bi-chevron-down').addClass('bi-chevron-right');
        delete openCategories[categoryId];
        // Alt kategorileri de temizle
        $('#sub-content-' + categoryId).html('');
    } else {
        // Aynı parent'a sahip diğer kategorileri kapat
        $('.category-row[data-parent-id="' + parentId + '"]').each(function() {
            const otherId = $(this).data('category-id');
            if (otherId && otherId != categoryId) {
                const otherSubRow = $('#sub-' + otherId);
                if (otherSubRow.is(':visible')) {
                    otherSubRow.slideUp(300);
                    $('#toggle-' + otherId).removeClass('bi-chevron-down').addClass('bi-chevron-right');
                    delete openCategories[otherId];
                    // Alt kategorileri de temizle
                    $('#sub-content-' + otherId).html('');
                }
            }
        });

        // Bu kategoriyi aç
        subRow.slideDown(300);
        toggleIcon.removeClass('bi-chevron-right').addClass('bi-chevron-down');
        openCategories[categoryId] = true;

        // Alt kategorileri yükle
        await loadSubCategories(categoryId);
    }
}

// Sayfa yüklendiğinde parent_id varsa o kategoriyi aç
$(document).ready(function () {
    @if(isset($openParentId) && $openParentId > 0)
        // Parent kategoriyi bul ve aç
        const parentRow = $('.category-row[data-category-id="{{ $openParentId }}"]');
        if (parentRow.length) {
            // Scroll to parent row
            setTimeout(function() {
                $('html, body').animate({
                    scrollTop: parentRow.offset().top - 100
                }, 500);

                // Parent kategoriyi aç
                toggleCategory({{ $openParentId }});
            }, 300);
        }
    @endif
});
</script>
@endsection
