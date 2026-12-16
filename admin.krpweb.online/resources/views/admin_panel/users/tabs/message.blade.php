@if($isEdit)
<form id="message_form_user" method="POST" action="{{ route('Users.sendMessage', $user->id) }}" onsubmit="return messageFormSubmitUser(event);">
    @csrf
    <input type="hidden" name="to_user_id" value="{{ $user->id }}">
    
    <div class="row form-group">
        <div class="col col-md-12">
            <div class="alert alert-info">
                <strong>Mesaj Gönder:</strong> Bu kullanıcıya mesaj gönderebilirsiniz. Mesaj kullanıcının mesaj kutusuna iletilecektir.
            </div>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="message_subject_user" class="form-control-label"><b>Konu</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="text" name="subject" id="message_subject_user" class="form-control" placeholder="Mesaj konusunu giriniz" required>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="message_content_user" class="form-control-label"><b>Mesaj</b></label>
        </div>
        <div class="col-12 col-md-9">
            <textarea name="message" id="message_content_user" class="form-control" rows="5" placeholder="Mesaj içeriğini giriniz" required></textarea>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label class="form-control-label"><b>Seçenekler</b></label>
        </div>
        <div class="col-12 col-md-9">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="system_message" id="system_message_user" value="1">
                <label class="form-check-label" for="system_message_user">
                    Sistem mesajı olarak işaretle
                </label>
            </div>
        </div>
    </div>

    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="submit" id="submit_button_message_user" class="btn btn-primary">
            <span id="submit_text_message_user">Mesaj Gönder</span>
            <span id="submit_loading_message_user" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Mesaj gönderiliyor...
            </span>
        </button>
    </div>
</form>
@endif

