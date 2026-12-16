@if($isEdit)
<form id="keywords-form" action="#" method="POST" onsubmit="return false;">
    @csrf

<!-- Etiketler Bölümü -->
<div class="form-group">
    <label for="keyword_input" class="form-control-label"><b>Etiketler</b></label>
    <div id="keywords_container">
        <div class="position-relative">
            <input type="text" id="keyword_input" class="form-control" placeholder="Etiket seçiniz" autocomplete="off">
            <div id="keyword_suggestions" class="list-group position-absolute w-100" style="display: none; z-index: 1000; max-height: 200px; overflow-y: auto;"></div>
        </div>
        <small class="form-text text-muted mt-1">Birden fazla etiket seçebilirsiniz</small>
    </div>
</div>

<!-- Mevcut Etiketler Bölümü -->
<div class="form-group">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><b>Mevcut Etiketler</b></h5>
        <button type="button" class="btn btn-primary" onclick="keywordsFormSubmit()" id="submit_button_keywords">
            <span id="submit_text_keywords">Kaydet</span>
            <span id="submit_loading_keywords" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Kaydediliyor...
            </span>
        </button>
    </div>
    <div id="selected_keywords" class="row">
            @if(!empty($user) && $user->relationLoaded('keywords'))
                @php
                    $userKeywords = $user->getRelation('keywords');
                @endphp
                @if(is_object($userKeywords) && method_exists($userKeywords, 'count'))
                    @foreach($userKeywords as $keyword)
                        <div class="col-md-3 mb-3 keyword-card" data-id="{{ $keyword->id }}">
                            <div class="card">
                                <div class="card-body text-center">
                                    <div class="d-flex align-items-center justify-content-center mb-2">
                                        <span class="badge badge-primary" style="font-size: 14px; padding: 8px 12px;">
                                            {{ $keyword->name }}
                                        </span>
                                        @if($keyword->approved == 1)
                                            <i class="icon-check text-success ml-2" style="font-size: 18px;" title="Onaylı"></i>
                                        @else
                                            <i class="icon-close text-danger ml-2" style="font-size: 18px;" title="Onaysız"></i>
                                        @endif
                                    </div>
                                    <input type="hidden" name="keywords[]" value="{{ $keyword->id }}">
                                    <button type="button" class="btn btn-sm btn-danger mt-2 keyword-delete-btn" data-id="{{ $keyword->id }}">
                                        <i class="icon-trash"></i> Sil
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            @endif
        </div>
    </div>
</div>
</form>

<!-- Yeni Keyword Oluşturma Modal -->
<div class="modal fade" id="newKeywordModal" tabindex="-1" aria-labelledby="newKeywordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="newKeywordModalLabel">Yeni Etiket</h5>
                <button type="button" class="close" onclick="closeNewKeywordModal()" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="new-keyword-form">
                    @csrf
                    <div class="form-group">
                        <label for="new_keyword_name" class="form-control-label"><b>Etiket Adı</b></label>
                        <input type="text" class="form-control" id="new_keyword_name" name="name" required placeholder="Etiket adını giriniz">
                        <small class="form-text text-muted">Etiket adı zorunludur.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeNewKeywordModal()">İptal</button>
                <button type="button" class="btn btn-primary" onclick="createNewKeyword()">
                    <i class="icon-check"></i> Oluştur
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';
    
    // jQuery'nin yüklendiğinden emin ol
    function initKeywordsAutocomplete() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initKeywordsAutocomplete, 100);
            return;
        }
        
        var $ = jQuery;
        var selectedKeywordIds = [];
        var autocompleteTimeout = null;

        // Mevcut seçili keyword ID'lerini topla
        $('#selected_keywords input[type="hidden"]').each(function() {
            selectedKeywordIds.push($(this).val());
        });

        $('#keyword_input').on('input', function() {
            var query = $(this).val();
            
            clearTimeout(autocompleteTimeout);
            
            if (query.length < 2) {
                $('#keyword_suggestions').hide().empty();
                return;
            }
            
            autocompleteTimeout = setTimeout(function() {
                $.ajax({
                    url: '{{ route("keywords.autocomplete") }}',
                    type: 'GET',
                    data: { 
                        q: query,
                        customer_id: {{ $user->customer_id ?? 0 }}
                    },
                    success: function(keywords) {
                        var suggestions = $('#keyword_suggestions');
                        suggestions.empty();
                        
                        if (keywords.length > 0) {
                            keywords.forEach(function(keyword) {
                                if (selectedKeywordIds.indexOf(keyword.id.toString()) === -1) {
                                    var item = $('<a href="#" class="list-group-item list-group-item-action keyword-suggestion" data-id="' + keyword.id + '" data-name="' + keyword.name + '">' + keyword.name + '</a>');
                                    suggestions.append(item);
                                }
                            });
                            
                            if (suggestions.children().length > 0) {
                                suggestions.show();
                            } else {
                                suggestions.hide();
                            }
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function() {
                        $('#keyword_suggestions').hide().empty();
                    }
                });
            }, 300);
        });

        // Suggestion'a tıklandığında
        $(document).on('click', '.keyword-suggestion', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var name = $(this).data('name');
            addKeyword(id, name);
        });

        // Enter tuşu ile keyword ekle
        $('#keyword_input').on('keydown', function(e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                addSelectedKeyword();
            }
        });


        // Dışarı tıklandığında suggestions'ı kapat
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#keywords_container').length) {
                $('#keyword_suggestions').hide();
            }
        });

        // Keyword silme butonuna tıklandığında (Sil butonu)
        $(document).on('click', '.keyword-delete-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var id = $(this).data('id');
            removeKeyword(id);
        });

        // Seçili keyword'ü ekle
        window.addSelectedKeyword = function() {
            var inputValue = $('#keyword_input').val().trim();
            if (inputValue.length > 0) {
                // Önce suggestions'da ara
                var found = false;
                $('#keyword_suggestions .keyword-suggestion').each(function() {
                    if ($(this).data('name').toLowerCase() === inputValue.toLowerCase()) {
                        var id = $(this).data('id');
                        var name = $(this).data('name');
                        addKeyword(id, name);
                        found = true;
                        return false;
                    }
                });
                
                if (!found) {
                    // Bulunamazsa yeni keyword olarak kaydet
                    $.ajax({
                        url: '{{ route("keywords.store") }}',
                        type: 'POST',
                        data: {
                            name: inputValue,
                            customer_id: {{ $user->customer_id ?? 0 }},
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success && response.keyword) {
                                addKeyword(response.keyword.id, response.keyword.name);
                                $('#keyword_input').val('');
                                $('#keyword_suggestions').hide().empty();
                            }
                        },
                        error: function(xhr) {
                            console.error('Keyword kaydedilemedi:', xhr.responseText);
                        }
                    });
                } else {
                    $('#keyword_input').val('');
                    $('#keyword_suggestions').hide().empty();
                }
            }
        };

        function addKeyword(id, name) {
            var keywordId = isNaN(id) ? id : id;
            var keywordName = name;
            
            // Zaten ekli mi kontrol et
            if (selectedKeywordIds.indexOf(keywordId.toString()) !== -1) {
                return;
            }
            
            selectedKeywordIds.push(keywordId.toString());
            
            // Card yapısında ekle
            var cardHtml = '<div class="col-md-3 mb-3 keyword-card" data-id="' + keywordId + '">' +
                '<div class="card">' +
                '<div class="card-body text-center">' +
                '<div class="d-flex align-items-center justify-content-center mb-2">' +
                '<span class="badge badge-primary" style="font-size: 14px; padding: 8px 12px;">' + keywordName + '</span>' +
                '<i class="icon-check text-success ml-2" style="font-size: 18px;" title="Onaylı"></i>' +
                '</div>' +
                '<input type="hidden" name="keywords[]" value="' + keywordId + '">' +
                '<button type="button" class="btn btn-sm btn-danger mt-2 keyword-delete-btn" data-id="' + keywordId + '">' +
                '<i class="icon-trash"></i> Sil' +
                '</button>' +
                '</div>' +
                '</div>' +
                '</div>';
            
            $('#selected_keywords').prepend(cardHtml);
            $('#keyword_input').val('');
            $('#keyword_suggestions').hide().empty();
        }

        function removeKeyword(id) {
            // selectedKeywordIds array'inden çıkar
            selectedKeywordIds = selectedKeywordIds.filter(function(item) {
                return item !== id.toString();
            });
            
            // Card ve içindeki hidden input'u sil
            var card = $('.keyword-card[data-id="' + id + '"]');
            card.find('input[type="hidden"]').remove();
            card.remove();
        }
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKeywordsAutocomplete);
    } else {
        initKeywordsAutocomplete();
    }
})();

function keywordsFormSubmit() {
    const formData = new FormData(document.getElementById('keywords-form'));
    save(formData, '{{ route('Users.keywordsUpdate', $user->id) }}', 'keywords-form', 'submit_button_keywords', 'reload');
    return false;
}

// Yeni Keyword Modal Fonksiyonları
function openNewKeywordModal() {
    const modal = document.getElementById('newKeywordModal');
    if (!modal) {
        return;
    }
    
    // jQuery Bootstrap modal (Bootstrap 3/4)
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#newKeywordModal').modal('show');
    } 
    // Bootstrap 5 vanilla JS
    else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    } 
    // Manuel modal gösterimi
    else {
        modal.style.display = 'block';
        modal.style.zIndex = '1050';
        modal.classList.add('in');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        document.body.style.paddingRight = '15px';
        
        // Backdrop oluştur
        let backdrop = document.getElementById('newKeywordModalBackdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade in';
            backdrop.id = 'newKeywordModalBackdrop';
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
    
    // Input'u temizle
    $('#new_keyword_name').val('');
}

function closeNewKeywordModal() {
    const modal = document.getElementById('newKeywordModal');
    if (!modal) {
        return;
    }
    
    // jQuery Bootstrap modal (Bootstrap 3/4)
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#newKeywordModal').modal('hide');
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
        const backdrop = document.getElementById('newKeywordModalBackdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
    
    // Form'u temizle
    $('#new-keyword-form')[0].reset();
}

function createNewKeyword() {
    const keywordName = $('#new_keyword_name').val().trim();
    
    if (!keywordName) {
        Swal.fire({
            icon: 'error',
            title: 'Hata',
            text: 'Etiket adı zorunludur.'
        });
        return;
    }
    
    // AJAX ile keyword'u kaydet
    $.ajax({
        url: '{{ route("keywords.store") }}',
        type: 'POST',
        data: {
            name: keywordName,
            customer_id: {{ $user->customer_id ?? 0 }},
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success && response.keyword) {
                // Modal'ı kapat
                closeNewKeywordModal();
                
                // Keyword'u listeye ekle
                addKeyword(response.keyword.id, response.keyword.name);
                
                Swal.fire({
                    icon: 'success',
                    title: 'Başarılı',
                    text: 'Etiket başarıyla oluşturuldu.',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata',
                    text: response.message || 'Etiket oluşturulamadı.'
                });
            }
        },
        error: function(xhr) {
            let errorMessage = 'Etiket oluşturulamadı.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            Swal.fire({
                icon: 'error',
                title: 'Hata',
                text: errorMessage
            });
        }
    });
}
</script>
@else
<div class="alert alert-info">Anahtar kelimeleri eklemek için önce kullanıcıyı oluşturun.</div>
@endif