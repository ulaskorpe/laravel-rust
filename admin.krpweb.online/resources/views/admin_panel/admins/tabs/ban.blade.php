@if($isEdit)
<form id="ban-form-admin" action="#" method="POST" onsubmit="return false;">
    @csrf

    <div class="row form-group">
        <div class="col col-md-12">
            <div class="alert alert-info">
                <strong>Mevcut Durum:</strong>
                @if($admin->banned_until && \Carbon\Carbon::parse($admin->banned_until)->isFuture())
                    <span class="text-danger">Yönetici <strong>{{ \Carbon\Carbon::parse($admin->banned_until)->format('d.m.Y H:i') }}</strong> tarihine kadar yasaklı.</span>
                @elseif($admin->banned_until && \Carbon\Carbon::parse($admin->banned_until)->isPast())
                    <span class="text-warning">Yöneticinin yasağı <strong>{{ \Carbon\Carbon::parse($admin->banned_until)->format('d.m.Y H:i') }}</strong> tarihinde sona ermiş.</span>
                @else
                    <span class="text-success">Yönetici aktif durumda.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="banned_until" class="form-control-label"><b>Yasaklama Tarihi</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="datetime-local" name="banned_until" id="banned_until" class="form-control" 
                   value="{{ $admin->banned_until ? \Carbon\Carbon::parse($admin->banned_until)->format('Y-m-d\TH:i') : '' }}" 
                   placeholder="Yasaklama tarihi seçin">
            <small class="form-text text-muted">Yönetici bu tarihe kadar sisteme giriş yapamayacak. Boş bırakırsanız yasak kaldırılır.</small>
        </div>
    </div>

    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-warning" onclick="banFormSubmitAdmin()" id="submit_button_ban_admin">
            <span id="submit_text_ban_admin">Yasaklama Durumunu Güncelle</span>
            <span id="submit_loading_ban_admin" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Güncelleniyor...
            </span>
        </button>
        @if($admin->banned_until)
        <button type="button" class="btn btn-success" onclick="removeBanAdmin()" id="submit_button_remove_ban_admin">
            <span id="submit_text_remove_ban_admin">Yasaklamayı Kaldır</span>
            <span id="submit_loading_remove_ban_admin" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Kaldırılıyor...
            </span>
        </button>
        @endif
    </div>
</form>

<script>
function banFormSubmitAdmin() {
    const bannedUntil = $('#banned_until').val();
    
    if (!bannedUntil) {
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Lütfen bir tarih seçin.'
        });
        return false;
    }
    
    const formData = new FormData(document.getElementById('ban-form-admin'));
    save(formData, '{{ route('sudo.admin-ban-update', $admin->id) }}', 'ban-form-admin', 'submit_button_ban_admin', 'reload');
    return false;
}

function removeBanAdmin() {
    Swal.fire({
        title: 'Yasaklamayı Kaldır',
        text: 'Yöneticinin yasağını kaldırmak istediğinize emin misiniz?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet, Kaldır',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('banned_until', '');
            
            save(formData, '{{ route('sudo.admin-ban-update', $admin->id) }}', 'ban-form-admin', 'submit_button_remove_ban_admin', 'reload');
        }
    });
}
</script>
@else
<div class="alert alert-info">Yasaklama işlemleri için önce yöneticiyi oluşturun.</div>
@endif
