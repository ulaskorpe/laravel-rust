<div class="col col-md-3"><label for="keyword_input" class="form-control-label"> <b>Etiketler:</b></label></div>
<div class="col-12 col-md-9">
    <div id="keywords_container">
        <div id="selected_keywords" class="mb-2">
            @if(!empty($post) && $post->relationLoaded('keywords'))
                @php
                    $postKeywords = $post->getRelation('keywords');
                @endphp
                @if(is_object($postKeywords) && method_exists($postKeywords, 'count'))
                    @foreach($postKeywords as $keyword)
                        <span class="badge badge-primary mr-1 mb-1 keyword-badge" data-id="{{ $keyword->id }}">
                            {{ $keyword->name }}
                            <button type="button" class="close ml-1 keyword-remove-btn" data-id="{{ $keyword->id }}" style="font-size: 14px; cursor: pointer;">&times;</button>
                            <input type="hidden" name="post_tags[]" value="{{ $keyword->id }}">
                            <button type="button" class="btn btn-sm btn-danger keyword-delete-btn" data-id="{{ $keyword->id }}" style="padding: 0 5px; margin-left: 5px;">
                                <i class="icon-trash"></i>
                            </button>
                        </span>
                    @endforeach
                @endif
            @endif
        </div>
        <div class="position-relative">
            <input type="text" id="keyword_input" class="form-control" placeholder="Etiket yazın..." autocomplete="off">
            <div id="keyword_suggestions" class="list-group position-absolute w-100" style="display: none; z-index: 1000; max-height: 200px; overflow-y: auto;"></div>
        </div>
    </div>
    <small class="form-text text-muted">Etiket seçmek için yazmaya başlayın veya yeni etiket eklemek için Enter'a basın.</small>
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
                        customer_id: {{ !empty($post) && $post->customer_id ? $post->customer_id : 0 }}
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
            $('#keyword_input').val('');
            $('#keyword_suggestions').hide().empty();
        });

        // Enter'a basıldığında yeni keyword ekle
        $('#keyword_input').on('keydown', function(e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                var inputValue = $(this).val().trim();
                var $input = $(this);
                
                if (inputValue.length > 0) {
                    // Önce mevcut keyword'lerde ara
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
                    
                    // Bulunamazsa yeni keyword olarak veritabanına kaydet
                    if (!found) {
                        // AJAX ile keyword'u kaydet (firstOrCreate kullanıyor, zaten varsa onu döndürür)
                        $.ajax({
                            url: '{{ route("keywords.store") }}',
                            type: 'POST',
                            data: {
                                name: inputValue,
                                customer_id: {{ !empty($post) && $post->customer_id ? $post->customer_id : 0 }},
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                if (response.success && response.keyword) {
                                    // Kaydedilen veya mevcut keyword'u ekle
                                    addKeyword(response.keyword.id, response.keyword.name);
                                    $input.val('');
                                    $('#keyword_suggestions').hide().empty();
                                }
                            },
                            error: function(xhr) {
                                // Hata durumunda fallback: string olarak ekle (ContentController'da firstOrCreate ile işlenecek)
                                console.error('Keyword kaydedilemedi:', xhr.responseText);
                                addKeyword(inputValue, inputValue);
                                $input.val('');
                                $('#keyword_suggestions').hide().empty();
                            }
                        });
                    } else {
                        $input.val('');
                        $('#keyword_suggestions').hide().empty();
                    }
                }
            }
        });

        // Dışarı tıklandığında suggestions'ı kapat
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#keywords_container').length) {
                $('#keyword_suggestions').hide();
            }
        });

        // Keyword silme butonuna tıklandığında (X butonu)
        $(document).on('click', '.keyword-remove-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var id = $(this).data('id');
            removeKeyword(id);
        });

        // Keyword silme butonuna tıklandığında (Trash icon butonu)
        $(document).on('click', '.keyword-delete-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var id = $(this).data('id');
            removeKeyword(id);
        });

        function addKeyword(id, name) {
            // Eğer id string ise (yeni keyword), id olarak kullan
            var keywordId = isNaN(id) ? id : id;
            var keywordName = name;
            
            // Zaten ekli mi kontrol et
            if (selectedKeywordIds.indexOf(keywordId.toString()) !== -1) {
                return;
            }
            
            selectedKeywordIds.push(keywordId.toString());
            
            var badge = $('<span class="badge badge-primary mr-1 mb-1 keyword-badge" data-id="' + keywordId + '">' + 
                keywordName + 
                ' <button type="button" class="close ml-1 keyword-remove-btn" data-id="' + keywordId + '" style="font-size: 14px; cursor: pointer;">&times;</button>' +
                '<input type="hidden" name="post_tags[]" value="' + keywordId + '">' +
                '<button type="button" class="btn btn-sm btn-danger keyword-delete-btn" data-id="' + keywordId + '" style="padding: 0 5px; margin-left: 5px;"><i class="icon-trash"></i></button>' +
                '</span>');
            
            $('#selected_keywords').append(badge);
        }

        function removeKeyword(id) {
            // selectedKeywordIds array'inden çıkar
            selectedKeywordIds = selectedKeywordIds.filter(function(item) {
                return item !== id.toString();
            });
            
            // Badge ve içindeki hidden input'u sil
            var badge = $('.keyword-badge[data-id="' + id + '"]');
            badge.find('input[type="hidden"]').remove();
            badge.remove();
        }
        
        // Global erişim için
        window.removeKeyword = removeKeyword;
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKeywordsAutocomplete);
    } else {
        initKeywordsAutocomplete();
    }
})();
</script>
