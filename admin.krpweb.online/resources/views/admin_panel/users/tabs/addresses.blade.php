@if($isEdit)
<div class="row mb-3">
    <div class="col-md-12">
        <button type="button" class="btn btn-success" onclick="showAddressForm(0)">
            <i class="icon-plus"></i> Yeni Adres Ekle
        </button>
    </div>
</div>

<div id="address-list-container">
    @if($addresses->isEmpty())
        <div class="alert alert-info" role="alert">Kayıtlı adres bulunamadı.</div>
    @else
        <div class="row">
            @foreach($addresses as $address)
                <div class="col-md-6 mb-3">
                    <div class="card @if($address->selected) border-warning @endif">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                {{ $address->name ?? '-' }}
                                @if($address->selected)
                                    <span class="badge badge-warning">Birincil</span>
                                @endif
                            </h6>
                            <div>
                                @if(!$address->selected)
                                    <button type="button" class="btn btn-sm btn-info" onclick="makeAddressPrimary({{ $address->id }})" title="Birincil Yap">
                                        <i class="icon-check"></i>
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-primary" onclick="showAddressForm({{ $address->id }})" title="Düzenle">
                                    <i class="icon-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteAddress({{ $address->id }})" title="Sil">
                                    <i class="icon-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-1"><strong>Tip:</strong> {{ $address->type == 'home' ? 'Ev' : ($address->type == 'work' ? 'İş' : 'Diğer') }}</p>
                            <p class="mb-1"><strong>Adres:</strong> {{ $address->address ?? '-' }}</p>
                            <p class="mb-0">
                                <strong>Konum:</strong> 
                                {{ $address->neighborhood->name ?? '-' }}, 
                                {{ $address->district->name ?? '-' }}, 
                                {{ $address->town->name ?? '-' }}, 
                                <strong>{{ $address->city->name ?? '-' }}</strong>
                                @if($address->neighborhood && $address->neighborhood->postal_code)
                                    ({{ $address->neighborhood->postal_code }})
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@else
<div class="alert alert-info" role="alert">
    Adres eklemek için önce kullanıcıyı kaydedin.
</div>
@endif

<!-- Adres Form Modal -->
<div class="modal fade" id="addressFormModal" tabindex="-1" role="dialog" aria-labelledby="addressFormModalLabel" aria-hidden="true" onclick="if(event.target === this) closeAddressModal();">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addressFormModalLabel">Adres Ekle/Düzenle</h5>
                <button type="button" class="close" onclick="closeAddressModal()" aria-label="Close" style="cursor: pointer;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="address-form-container">
                <!-- Form buraya yüklenecek -->
            </div>
        </div>
    </div>
</div>

<script>
function showAddressForm(addressId) {
    const userId = {{ $isEdit ? $user->id : 0 }};
    if (!userId) {
        Swal.fire({ icon: 'error', text: 'Önce kullanıcıyı kaydedin.' });
        return;
    }
    const url = addressId > 0 
        ? "{{route('users.addresses.edit', ['user' => 0, 'addressId' => 0])}}".replace('/0/', '/'+userId+'/').replace('/0', '/'+addressId)
        : "{{route('users.addresses.create', ['user' => 0])}}".replace('/0/', '/'+userId+'/');
    
    $.get(url, function(data) {
        $('#address-form-container').html(data);
        
        // Modal'ı aç - Bootstrap versiyonuna göre
        const modal = document.getElementById('addressFormModal');
        if (!modal) {
            Swal.fire({ icon: 'error', text: 'Modal bulunamadı.' });
            return;
        }
        
        // jQuery Bootstrap modal (Bootstrap 3/4)
        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
            jQuery('#addressFormModal').modal('show');
        } 
        // Bootstrap 5 vanilla JS
        else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        } 
        // Manuel modal gösterimi (Bootstrap 3 için)
        else {
            modal.style.display = 'block';
            modal.style.zIndex = '1050';
            modal.classList.add('in');
            modal.setAttribute('aria-hidden', 'false');
            
            document.body.classList.add('modal-open');
            document.body.style.overflow = 'hidden';
            document.body.style.paddingRight = '15px';
            
            // Backdrop oluştur
            let backdrop = document.getElementById('addressFormModalBackdrop');
            if (!backdrop) {
                backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade in';
                backdrop.id = 'addressFormModalBackdrop';
                backdrop.style.zIndex = '1040';
                backdrop.style.position = 'fixed';
                backdrop.style.top = '0';
                backdrop.style.right = '0';
                backdrop.style.bottom = '0';
                backdrop.style.left = '0';
                backdrop.style.backgroundColor = '#000';
                backdrop.style.opacity = '0.5';
                document.body.appendChild(backdrop);
            } else {
                backdrop.classList.add('in');
                backdrop.style.display = 'block';
            }
        }
    }).fail(function() {
        Swal.fire({ icon: 'error', text: 'Form yüklenirken bir hata oluştu.' });
    });
}

function deleteAddress(addressId) {
    Swal.fire({
        title: 'Adresi Sil',
        text: 'Bu adresi silmek istediğinize emin misiniz?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            const userId = {{ $isEdit ? $user->id : 0 }};
            $.ajax({
                url: "{{route('users.addresses.destroy', ['user' => 0, 'addressId' => 0])}}".replace('/0/', '/'+userId+'/').replace('/0', '/'+addressId),
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status === 'success') {
                        Swal.fire({
                            title: 'Başarılı',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Tamam'
                        }).then(() => {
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
                error: function() {
                    Swal.fire({
                        title: 'Hata',
                        text: 'Bir hata oluştu.',
                        icon: 'error',
                        confirmButtonText: 'Tamam'
                    });
                }
            });
        }
    });
}

function makeAddressPrimary(addressId) {
    const userId = {{ $isEdit ? $user->id : 0 }};
    $.ajax({
        url: "{{route('users.addresses.make-primary', ['user' => 0, 'addressId' => 0])}}".replace('/0/', '/'+userId+'/').replace('/0', '/'+addressId),
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.status === 'success') {
                Swal.fire({
                    title: 'Başarılı',
                    text: response.message,
                    icon: 'success',
                    confirmButtonText: 'Tamam'
                }).then(() => {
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
        error: function() {
            Swal.fire({
                title: 'Hata',
                text: 'Bir hata oluştu.',
                icon: 'error',
                confirmButtonText: 'Tamam'
            });
        }
    });
}

function closeAddressModal() {
    const modal = document.getElementById('addressFormModal');
    if (!modal) {
        return;
    }
    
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
    
    // Form container'ı temizle
    $('#address-form-container').html('');
}
</script>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <a href="{{ route('Users.index') }}" class="btn btn-secondary">Geri Dön</a>
</div>