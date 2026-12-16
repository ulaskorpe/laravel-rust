<div class="row">
    <div class="col-md-12">
        {{-- Keyword Ekleme Formu --}}
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">{{ __('content.add_keywords') }}</h5>
                @if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2))
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#keywordCreateModal">
                    <i class="icon-plus"></i> {{ __('content.new_keyword') }}
                </button>
                @endif
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="keywords_select" class="form-control-label"><b>{{ __('content.keywords') }}</b></label>
                    <select id="keywords_select" name="keyword_ids[]" class="form-control" multiple style="width: 100%;">
                        @foreach($allKeywords as $keyword)
                            <option value="{{ $keyword->id }}">
                                {{ $keyword->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">{{ __('content.select_keywords_help') }}</small>
                </div>
                <button type="button" id="add-keywords-btn" class="btn btn-success" onclick="addKeywords()">
                    <i class="icon-plus" id="add-icon"></i> <span id="add-text">{{ __('content.add') }}</span>
                </button>
            </div>
        </div>

        {{-- Keywords Listesi --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ __('content.current_keywords') }}</h5>
            </div>
            <div class="card-body">
                <div class="row" id="keywords-list">
                    @if($keywords->count() > 0)
                        @foreach($keywords as $keyword)
                            <div class="col-md-3 mb-3" id="keyword-item-{{ $keyword->id }}">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="d-flex align-items-center justify-content-center mb-2">
                                            <span class="badge badge-primary" style="font-size: 14px; padding: 8px 12px;">
                                                {{ $keyword->name }}
                                            </span>
                                            @if($keyword->approved == 1)
                                                <i class="icon-check text-success ml-2" style="font-size: 18px;" title="{{ __('content.keyword_approved') }}"></i>
                                            @else
                                                <i class="icon-close text-danger ml-2" style="font-size: 18px;" title="{{ __('content.keyword_not_approved') }}"></i>
                                            @endif
                                        </div>
                                        <button type="button" class="btn btn-sm btn-danger mt-2" onclick="deletePostKeyword({{ $post->id }}, {{ $keyword->id }}, event)">
                                            <i class="icon-trash"></i> {{ __('content.delete') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="col-md-12">
                            <p class="text-muted text-center">{{ __('content.no_keywords') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Keyword Create Modal -->
@if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2))
<div class="modal fade" id="keywordCreateModal" tabindex="-1" aria-labelledby="keywordCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="keywordCreateModalLabel">{{ __('content.new_keyword') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="keywordCreateForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="keyword_name" class="form-control-label"><b>{{ __('content.keyword_name') }}</b></label>
                        <input type="text" class="form-control" id="keyword_name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('content.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('content.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<style>
    /* Select2 seçili öğelerin yanındaki X butonunu kırmızı yap ve sağa al */
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #007bff !important;
        border-color: #007bff !important;
        color: #fff !important;
        padding: 2px 8px 2px 8px !important;
        margin: 2px !important;
        display: inline-flex !important;
        align-items: center !important;
        flex-direction: row !important;
        position: relative !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
        order: 1 !important;
        margin-right: 5px !important;
        flex: 1 !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #dc3545 !important;
        font-weight: bold;
        order: 2 !important;
        border-left: 1px solid rgba(255,255,255,0.3) !important;
        padding-left: 5px !important;
        margin-left: 5px !important;
        margin-right: 0 !important;
        float: none !important;
        position: relative !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #c82333 !important;
        background-color: rgba(255,255,255,0.1) !important;
    }
</style>
<script>
    $(document).ready(function() {
        // Select2 initialization
        $('#keywords_select').select2({
            placeholder: '{{ __('content.select_keywords') }}',
            allowClear: true,
            width: '100%',
            closeOnSelect: false
        });
    });

    // Keywords ekleme fonksiyonu
    function addKeywords() {
        var selectedKeywords = $('#keywords_select').val();
        var addBtn = $('#add-keywords-btn');
        var addIcon = $('#add-icon');
        var addText = $('#add-text');
        
        if (!selectedKeywords || selectedKeywords.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: '{{ __('content.no_keyword_selected') }}',
                text: '{{ __('content.select_at_least_one_keyword') }}'
            });
            return;
        }

        // Butonu disabled yap ve loading göster
        addBtn.prop('disabled', true);
        addIcon.removeClass('icon-plus').addClass('icon-spinner icon-spin');
        addText.text('{{ __('content.loading') }}...');

        $.ajax({
            url: '{{ route("post-keywords-add", ":post_id") }}'.replace(':post_id', {{ $post->id }}),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                keyword_ids: selectedKeywords
            },
            success: function(response) {
                // Butonu tekrar aktif et
                addBtn.prop('disabled', false);
                addIcon.removeClass('icon-spinner icon-spin').addClass('icon-plus');
                addText.text('{{ __('content.add') }}');
                
                if (response.status === 'successfull') {
                    // Select2'yi temizle
                    $('#keywords_select').val(null).trigger('change');
                    
                    // Controller'dan gelen mesajı kullan
                    var icon = 'success';
                    if (response.data && response.data.already_added_count > 0) {
                        icon = 'warning';
                    }
                    
                    Swal.fire({
                        icon: icon,
                        title: response.data && response.data.already_added_count > 0 ? '{{ __('content.keyword_already_added_to_post') }}' : '{{ __('content.keywords_added') }}',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Keywords'leri yeniden yükle
                        if (typeof loadPostKeywords === 'function') {
                            loadPostKeywords({{ $post->id }});
                        } else {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('content.keywords_add_error') }}',
                        text: response.message || '{{ __('content.keywords_add_error') }}'
                    });
                }
            },
            error: function(xhr) {
                // Butonu tekrar aktif et
                addBtn.prop('disabled', false);
                addIcon.removeClass('icon-spinner icon-spin').addClass('icon-plus');
                addText.text('{{ __('content.add') }}');
                
                let errorMessage = '{{ __('content.keywords_add_error') }}';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('content.keywords_add_error') }}',
                    text: errorMessage
                });
            }
        });
    }

    // Keyword silme fonksiyonu
    function deletePostKeyword(postId, keywordId, event) {
        if (event) {
            event.preventDefault();
        }

        Swal.fire({
            title: '{{ __('content.keyword_delete_confirm') }}',
            text: '{{ __('content.keyword_delete_warning') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('content.yes') }}',
            cancelButtonText: '{{ __('content.no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("post-keywords-delete", [":post_id", ":keyword_id"]) }}'
                        .replace(':post_id', postId)
                        .replace(':keyword_id', keywordId),
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        if (response.status === 'successfull') {
                            Swal.fire({
                                icon: 'success',
                                title: '{{ __('content.keyword_deleted') }}',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                // Keywords'leri yeniden yükle
                                if (typeof loadPostKeywords === 'function') {
                                    loadPostKeywords(postId);
                                } else {
                                    location.reload();
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('content.keyword_delete_error') }}',
                                text: response.message || '{{ __('content.keyword_delete_error') }}'
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = '{{ __('content.keyword_delete_error') }}';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('content.keyword_delete_error') }}',
                            text: errorMessage
                        });
                    }
                });
            }
        });
        
        return false;
    }

    // Keyword Create Form Submit (Modal)
    @if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2))
    $(document).ready(function() {
        $('#keywordCreateForm').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalHtml = submitBtn.html();
            
            // Butonu disabled yap ve loading göster
            submitBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> {{ __('content.loading') }}...');
            
            $.ajax({
                url: '{{ route("keywords.store") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    name: $('#keyword_name').val(),
                    customer_id: {{ $post->customer_id ?? 0 }}
                },
                success: function(response) {
                    if (response.status === 'successfull' && response.data && response.data.keyword) {
                        var keywordId = response.data.keyword.id;
                        var isExisting = response.data.is_existing || false;
                        
                        // Oluşturulan keyword'ü post'a ekle
                        $.ajax({
                            url: '{{ route("post-keywords-add", ":post_id") }}'.replace(':post_id', {{ $post->id }}),
                            type: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                keyword_ids: [keywordId]
                            },
                            success: function(addResponse) {
                                submitBtn.prop('disabled', false).html(originalHtml);
                                
                                // Modal'ı kapat
                                $('#keywordCreateModal').modal('hide');
                                
                                // Form'u temizle
                                $('#keywordCreateForm')[0].reset();
                                
                                // Controller'dan gelen mesajı kullan
                                var icon = 'success';
                                if (addResponse.data && addResponse.data.already_added_count > 0) {
                                    icon = 'warning';
                                }
                                
                                Swal.fire({
                                    icon: icon,
                                    title: isExisting ? '{{ __('menu.keyword_already_exists') }}' : '{{ __('menu.keyword_created_new') }}',
                                    text: addResponse.message || (isExisting ? '{{ __('menu.keyword_already_exists') }}' : '{{ __('content.keywords_added') }}'),
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    // Keywords'leri yeniden yükle
                                    if (typeof loadPostKeywords === 'function') {
                                        loadPostKeywords({{ $post->id }});
                                    } else {
                                        location.reload();
                                    }
                                });
                            },
                            error: function(addXhr) {
                                submitBtn.prop('disabled', false).html(originalHtml);
                                
                                // Keyword oluşturuldu ama post'a eklenemedi
                                Swal.fire({
                                    icon: 'warning',
                                    title: isExisting ? '{{ __('menu.keyword_already_exists') }}' : '{{ __('menu.keyword_created_new') }}',
                                    text: '{{ __('content.keyword_add_to_post_error') }}',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    // Yine de keywords'leri yeniden yükle
                                    if (typeof loadPostKeywords === 'function') {
                                        loadPostKeywords({{ $post->id }});
                                    } else {
                                        location.reload();
                                    }
                                });
                            }
                        });
                    } else {
                        submitBtn.prop('disabled', false).html(originalHtml);
                        
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('content.keyword_create_error') }}',
                            text: response.message || '{{ __('content.keyword_create_error') }}'
                        });
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html(originalHtml);
                    
                    let errorMessage = '{{ __('content.keyword_create_error') }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('content.keyword_create_error') }}',
                        text: errorMessage
                    });
                }
            });
        });
    });
    @endif
</script>

