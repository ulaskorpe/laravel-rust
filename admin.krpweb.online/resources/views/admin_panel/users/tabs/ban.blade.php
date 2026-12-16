@if($isEdit)
<form id="ban-form" action="#" method="POST" onsubmit="return false;">
    @csrf

<div class="row form-group">
    <div class="col col-md-12">
        <div class="alert alert-info">
            <strong>Mevcut Durum:</strong>
            @if($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture())
                <span class="text-danger">Kullanıcı <strong>{{ \Carbon\Carbon::parse($user->banned_until)->format('d.m.Y H:i') }}</strong> tarihine kadar yasaklı.</span>
            @elseif($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isPast())
                <span class="text-warning">Kullanıcının yasağı <strong>{{ \Carbon\Carbon::parse($user->banned_until)->format('d.m.Y H:i') }}</strong> tarihinde sona ermiş.</span>
            @else
                <span class="text-success">Kullanıcı aktif durumda.</span>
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
               value="{{ $isEdit && $user->banned_until ? \Carbon\Carbon::parse($user->banned_until)->format('Y-m-d\TH:i') : '' }}" 
               placeholder="Yasaklama tarihi seçin">
        <small class="form-text text-muted">Kullanıcı bu tarihe kadar sisteme giriş yapamayacak. Boş bırakırsanız yasak kaldırılır.</small>
    </div>
</div>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-warning" onclick="banFormSubmit()" id="submit_button_ban">
        <span id="submit_text_ban">Yasaklama Durumunu Güncelle</span>
        <span id="submit_loading_ban" style="display: none;">
            <i class="icon-spinner icon-spin"></i> Güncelleniyor...
        </span>
    </button>
    @if($isEdit && $user->banned_until)
    <button type="button" class="btn btn-success" onclick="removeBan()" id="submit_button_remove_ban">
        <span id="submit_text_remove_ban">Yasaklamayı Kaldır</span>
        <span id="submit_loading_remove_ban" style="display: none;">
            <i class="icon-spinner icon-spin"></i> Kaldırılıyor...
        </span>
    </button>
    @endif
</div>
</form>

<script>
function banFormSubmit() {
    const formData = new FormData(document.getElementById('ban-form'));
    save(formData, '{{ route('Users.banUpdate', $user->id) }}', 'ban-form', 'submit_button_ban', 'reload');
    return false;
}

function removeBan() {
    Swal.fire({
        title: 'Yasaklamayı Kaldır',
        text: 'Kullanıcının yasağını kaldırmak istediğinize emin misiniz?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet, Kaldır',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData(document.getElementById('ban-form'));
            formData.set('banned_until', '');
            
            $('#submit_button_remove_ban').prop('disabled', true);
            $('#submit_text_remove_ban').hide();
            $('#submit_loading_remove_ban').show();
            
            save(formData, '{{ route('Users.banUpdate', $user->id) }}', 'ban-form', 'submit_button_remove_ban', 'reload');
        }
    });
    return false;
}
</script>
@endif
