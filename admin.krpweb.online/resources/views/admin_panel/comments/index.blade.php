@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
  /* Mobil: yorumcu → içerik 50 karakter → butonlar */
  @media (max-width: 767.98px) {
    table#comments-table.comments-list-table thead {
      display: none;
    }
    table#comments-table.comments-list-table tbody tr {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      margin-bottom: 0.85rem;
      padding: 0.65rem 0.5rem;
      border: 1px solid #dee2e6 !important;
      border-radius: 6px;
      background: #fff;
    }
    table#comments-table.comments-list-table tbody td {
      display: block;
      width: 100% !important;
      border: none !important;
      padding: 0.25rem 0 !important;
    }
    table#comments-table.comments-list-table .cl-col-approved,
    table#comments-table.comments-list-table .cl-col-date {
      display: none !important;
    }
    table#comments-table.comments-list-table .cl-col-author {
      order: 1;
      font-weight: 600;
    }
    table#comments-table.comments-list-table .cl-col-content {
      order: 2;
      padding-top: 0.35rem !important;
      padding-bottom: 0.35rem !important;
      font-size: 0.9rem;
      color: #444;
      word-break: break-word;
    }
    table#comments-table.comments-list-table .cl-col-actions {
      order: 3;
      margin-top: 0.35rem;
      padding-top: 0.5rem !important;
      border-top: 1px solid #eee;
      white-space: normal !important;
    }
    table#comments-table.comments-list-table .comments-desktop-title {
      display: none !important;
    }
    table#comments-table.comments-list-table .comments-mobile-snippet {
      display: block !important;
    }
  }
  .comments-mobile-snippet {
    display: none;
  }
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('menu.comments') }}</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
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

                    @if(isset($pending_comments_count) && $pending_comments_count > 0)
                        <div class="mb-3">
                            @if(!empty($filter_pending))
                                <a href="{{ route('comments.index') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-list-ul"></i> {{ __('comments.show_all_comments') }}
                                </a>
                            @else
                                <a href="{{ route('comments.index', ['pending' => 1]) }}" class="btn btn-warning btn-sm">
                                    <i class="bi bi-hourglass-split"></i> {{ __('comments.show_pending_comments') }}
                                    <span class="badge badge-danger ml-1">{{ $pending_comments_count }}</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table id="comments-table" class="table table-striped table-bordered comments-list-table">
                            <thead>
                                <tr>
                                    <th class="cl-col-author">Yorumcu</th>
                                    <th class="cl-col-content">İçerik</th>
                                    <th class="cl-col-approved">Onaylı</th>
                                    <th class="cl-col-date">Oluşturulma</th>
                                    <th class="cl-col-actions">#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($comments as $comment)
                                    @php
                                        $plainComment = trim(strip_tags((string) ($comment->comment ?? '')));
                                        $snippetMobile = $plainComment !== '' ? \Illuminate\Support\Str::limit($plainComment, 50, '…') : '-';
                                    @endphp
                                    <tr>
                                        <td class="cl-col-author">{{ $comment->name }}<br>
                                            <small class="text-muted">{{ $comment->email }}</small>
                                        </td>
                                        <td class="cl-col-content">
                                            <span class="comments-desktop-title">{{ $comment->post ? $comment->post->title : '-' }}</span>
                                            <span class="comments-mobile-snippet">{{ $snippetMobile }}</span>
                                        </td>
                                        <td class="cl-col-approved">
                                            @if($comment->approved)
                                                <span class="badge badge-success">Evet</span>
                                            @else
                                                <span class="badge badge-warning">Hayır</span>
                                            @endif
                                        </td>
                                        <td class="cl-col-date">{{ $comment->created_at?->format('d.m.Y H:i') }}</td>
                                        <td class="cl-col-actions text-nowrap">
                                            <button onclick="openCommentModal({{ $comment->id }})" class="btn btn-sm btn-info" title="{{ __('menu.read_comment') }}">
                                                <i class="bi bi-eye"></i> {{ __('menu.read_comment') }}
                                            </button>
                                            <button onclick="confirmToggleApproved({{ $comment->id }}, {{ $comment->approved ? 'false' : 'true' }})" 
                                               class="btn btn-sm {{ $comment->approved ? 'btn-warning' : 'btn-success' }}" 
                                               title="{{ $comment->approved ? 'Onayı Kaldır' : 'Onayla' }}">
                                                <i class="bi {{ $comment->approved ? 'bi-x-circle' : 'bi-check-circle' }}"></i>
                                            </button>
                                            <form action="{{ route('comments.destroy', $comment->id) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Sil">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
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

<!-- Comment Edit Modal -->
<div class="modal fade" id="commentModal" tabindex="-1" role="dialog" aria-labelledby="commentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="commentModalLabel">{{ __('menu.read_comment') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editCommentForm">
                    @csrf
                    <input type="hidden" id="edit_comment_id" name="comment_id">
                    
                    <div class="form-group">
                        <label for="edit_comment_text"><b>Yorum</b></label>
                        <textarea class="form-control" id="edit_comment_text" name="comment" rows="5" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><b>Durum</b></label>
                        <div>
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="edit_comment_approved" name="approved" value="1">
                                <span class="custom-control-indicator"></span>
                                <span class="custom-control-description">Yorumu Onayla</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><b>Yorum Bilgileri</b></label>
                        <div id="edit_comment_info" class="p-3 bg-light rounded">
                            <!-- Yorum bilgileri buraya yüklenecek -->
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="saveComment()">Kaydet</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script>
    function confirmDelete(event, form) {
        event.preventDefault();
        Swal.fire({
            title: 'Yorum silinecek, emin misiniz?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet!',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    function confirmToggleApproved(commentId, willApprove) {
        var title = willApprove ? 'Yorum onaylanacak, emin misiniz?' : 'Yorum onayı kaldırılacak, emin misiniz?';
        Swal.fire({
            title: title,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet!',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '{{ route("comments.toggle-approved", ":id") }}'.replace(':id', commentId);
            }
        });
    }

    function openCommentModal(commentId) {
        // Yorum bilgilerini yükle
        fetch('{{ route("comments.show", ":id") }}'.replace(':id', commentId), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                // Form alanlarını doldur
                document.getElementById('edit_comment_id').value = data.comment.id;
                document.getElementById('edit_comment_text').value = data.comment.comment || '';
                document.getElementById('edit_comment_approved').checked = data.comment.approved == 1;
                
                // Yorum bilgilerini göster
                let commentInfo = `
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td><b>Yorumcu:</b></td><td>${data.comment.name || '-'}</td></tr>
                        <tr><td><b>E-posta:</b></td><td>${data.comment.email || '-'}</td></tr>
                        <tr><td><b>Müşteri:</b></td><td>${data.comment.customer || '-'}</td></tr>
                        <tr><td><b>Website:</b></td><td>${data.comment.website || '-'}</td></tr>
                        <tr><td><b>İçerik:</b></td><td>${data.comment.post || '-'}</td></tr>
                        <tr><td><b>Tarih:</b></td><td>${data.comment.created_at || '-'}</td></tr>
                `;
                
                if (data.comment.parent_id > 0 && data.comment.parent_comment) {
                    commentInfo += `
                        <tr><td><b>Yanıt Verilen Yorum:</b></td><td><em>${data.comment.parent_comment}</em></td></tr>
                    `;
                }
                
                commentInfo += '</table>';
                document.getElementById('edit_comment_info').innerHTML = commentInfo;
                
                // Modal'ı aç - jQuery ve Bootstrap'in yüklü olduğundan emin ol
                if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                    jQuery('#commentModal').modal('show');
                } else {
                    console.error('jQuery veya Bootstrap modal yüklenmemiş!');
                    Swal.fire({
                        icon: 'error',
                        title: 'Hata!',
                        text: 'Sayfa yüklenirken bir sorun oluştu. Lütfen sayfayı yenileyin.'
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: data.message || 'Yorum bilgileri yüklenirken bir hata oluştu.'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: 'Yorum bilgileri yüklenirken bir hata oluştu.'
            });
        });
    }

    function saveComment() {
        const commentId = document.getElementById('edit_comment_id').value;
        const commentText = document.getElementById('edit_comment_text').value;
        const approved = document.getElementById('edit_comment_approved').checked ? 1 : 0;
        
        if (!commentText.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'Uyarı!',
                text: 'Lütfen yorum metnini giriniz.'
            });
            return;
        }
        
        // AJAX ile kaydet
        fetch('{{ route("comments.update", ":id") }}'.replace(':id', commentId), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                comment: commentText,
                approved: approved
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Başarılı!',
                    text: 'Yorum başarıyla güncellendi.',
                    timer: 1500
                }).then(() => {
                    // Modal'ı kapat
                    if (typeof jQuery !== 'undefined') {
                        jQuery('#commentModal').modal('hide');
                    }
                    setTimeout(() => {
                        location.reload();
                    }, 300);
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: data.message || 'Yorum güncellenirken bir hata oluştu.'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: 'Yorum güncellenirken bir hata oluştu.'
            });
        });
    }

    $(document).ready(function () {
        $('#comments-table').DataTable({
            "language": {
                "url": "{{url('/files/Turkish.json')}}"
            },
            "order": [[3, "desc"]],
            "autoWidth": false,
            "columnDefs": [
                { "orderable": false, "targets": [4] } // # kolonu sıralanamaz
            ]
        });
    });
</script>
@endsection
