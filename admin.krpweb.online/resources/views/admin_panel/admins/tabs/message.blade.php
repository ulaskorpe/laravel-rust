@if($isEdit)
<form id="message_form_admin" method="POST" action="#" onsubmit="return messageFormSubmitAdmin(event);">
    @csrf
    <input type="hidden" name="to_user_id" value="{{ $admin->id }}">
    
    <div class="row form-group">
        <div class="col col-md-12">
            <div class="alert alert-info">
                <strong>Mesaj Gönder:</strong> Bu yöneticiye mesaj gönderebilirsiniz. Mesaj yöneticinin mesaj kutusuna iletilecektir.
            </div>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="message_subject_admin" class="form-control-label"><b>Konu</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="text" name="subject" id="message_subject_admin" class="form-control" placeholder="Mesaj konusunu giriniz" required>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="message_content_admin" class="form-control-label"><b>Mesaj</b></label>
        </div>
        <div class="col-12 col-md-9">
            <textarea name="message" id="message_content_admin" class="form-control" rows="5" placeholder="Mesaj içeriğini giriniz" required></textarea>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label class="form-control-label"><b>Seçenekler</b></label>
        </div>
        <div class="col-12 col-md-9">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" checked name="system_message" id="system_message_admin" value="1">
                <label class="form-check-label" for="system_message_admin">
                    Sistem mesajı olarak işaretle
                </label>
            </div>
        </div>
    </div>

    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="submit" id="submit_button_message_admin" class="btn btn-primary">
            <span id="submit_text_message_admin">Mesaj Gönder</span>
            <span id="submit_loading_message_admin" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Mesaj gönderiliyor...
            </span>
        </button>
    </div>
</form>

<script>
function messageFormSubmitAdmin(event) {
    event.preventDefault();
    
    // Hata sınıflarını temizle
    $('#message_subject_admin').removeClass('border-danger');
    $('#message_content_admin').removeClass('border-danger');
    
    const subject = $('#message_subject_admin').val().trim();
    const message = $('#message_content_admin').val().trim();
    
    // Validasyon kontrolleri
    if (subject === '') {
        $('#message_subject_admin').focus();
        $('#message_subject_admin').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Konu alanı zorunludur.'
        });
        return false;
    }
    
    if (message === '') {
        $('#message_content_admin').focus();
        $('#message_content_admin').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Mesaj alanı zorunludur.'
        });
        return false;
    }
    
    // Form verilerini hazırla
    const formData = new FormData(document.getElementById('message_form_admin'));
    
    // saveV3.js ile kaydet (reload parametresi yok, form resetlenecek)
    save(formData, '{{ route('sudo.admin-send-message', $admin->id) }}', 'message_form_admin', 'submit_button_message_admin', '');
    
    return false;
}
</script>
@endif

