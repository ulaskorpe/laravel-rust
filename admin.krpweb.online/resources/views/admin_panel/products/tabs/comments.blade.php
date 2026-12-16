<div class="row">
    <div class="col-12">
        <h5 class="mb-4">Ürün Yorumları</h5>
        
        @if($product->comments && $product->comments->count() > 0)
            <div class="comments-list">
                @foreach($product->comments as $comment)
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2">
                                @if($comment->user)
                                    <div class="text-center mb-2">
                                        @if($comment->user->avatar)
                                            <img src="{{ asset('files/users/'.$comment->user->id.'/100h'.$comment->user->avatar) }}" alt="Avatar" class="rounded-circle mb-2" style="width: 60px; height: 60px;">
                                        @else
                                            <div class="bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                                                <i class="fa fa-user fa-2x"></i>
                                            </div>
                                        @endif
                                        <div class="font-weight-bold">{{ $comment->user->name ?? '-' }}</div>
                                        <small class="text-muted">{{ $comment->user->username ?? '-' }}</small>
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                            <div class="col-md-8">
                                <div style="cursor: pointer;" onclick="openEditCommentModal({{ $comment->id }})" title="Düzenlemek için tıklayın">
                                    <div class="mb-2">
                                        <span class="badge badge-secondary">ID: {{ $comment->id }}</span>
                                        @if($comment->verified)
                                            <span class="badge badge-success">Onaylı</span>
                                        @else
                                            <span class="badge badge-warning">Beklemede</span>
                                        @endif
                                    </div>
                                    <div class="mb-2">{{ $comment->comment }}</div>
                                    <small class="text-muted">{{ $comment->created_at ? $comment->created_at->format('d.m.Y H:i') : '-' }}</small>
                                </div>
                                
                                @if($comment->answers && $comment->answers->count() > 0)
                                    <div class="mt-3 pl-4 border-left" style="border-left-width: 3px !important; border-color: #dee2e6;">
                                        <strong class="text-muted mb-2 d-block">Yanıtlar ({{ $comment->answers->count() }}):</strong>
                                        @foreach($comment->answers as $answer)
                                        <div class="mb-3 p-2 bg-light rounded" style="cursor: pointer;" onclick="openEditCommentModal({{ $answer->id }})" title="Düzenlemek için tıklayın">
                                            <div class="d-flex align-items-center mb-1">
                                                @if($answer->user && $answer->user->avatar)
                                                    <img src="{{ asset('files/users/'.$answer->user->id.'/50h'.$answer->user->avatar) }}" alt="Avatar" class="rounded-circle mr-2" style="width: 25px; height: 25px;">
                                                @endif
                                                <strong class="small">{{ $answer->user ? $answer->user->name : 'Anonim' }}</strong>
                                                <small class="text-muted ml-2">{{ $answer->created_at ? $answer->created_at->format('d.m.Y H:i') : '-' }}</small>
                                            </div>
                                            <div>{{ $answer->comment }}</div>
                                        </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-2 text-right">
                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteComment({{ $comment->id }})" title="Sil">
                                    <i class="icon-trash"></i> Sil
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> Bu ürün için henüz yorum yapılmamış.
            </div>
        @endif
    </div>
</div>

<!-- Edit Comment Modal -->
<div class="modal fade" id="editCommentModal" tabindex="-1" role="dialog" aria-labelledby="editCommentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCommentModalLabel">Yorumu Düzenle</h5>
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
                                <input type="checkbox" class="custom-control-input" id="edit_comment_verified" name="verified" value="1">
                                <span class="custom-control-indicator"></span>
                                <span class="custom-control-description">Yorumu Onayla</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><b>Kullanıcı Bilgileri</b></label>
                        <div id="edit_comment_user_info" class="p-3 bg-light rounded">
                            <!-- Kullanıcı bilgileri buraya yüklenecek -->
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

<script>
let currentCommentData = null;

function openEditCommentModal(commentId) {
    // Yorum bilgilerini yükle
    fetch('{{ route('products.get-comment', 0) }}'.replace('0', commentId), {
        method: 'GET',
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            currentCommentData = data.comment;
            
            // Form alanlarını doldur
            document.getElementById('edit_comment_id').value = data.comment.id;
            document.getElementById('edit_comment_text').value = data.comment.comment || '';
            document.getElementById('edit_comment_verified').checked = data.comment.verified == 1;
            
            // Kullanıcı bilgilerini göster
            let userInfo = '';
            if (data.comment.user) {
                userInfo = `
                    <div class="row">
                        <div class="col-md-3">
                            ${data.comment.user.avatar ? 
                                `<img src="{{ asset('files/users') }}/${data.comment.user.id}/200h${data.comment.user.avatar}" class="img-thumbnail" style="max-width: 100px;">` :
                                '<div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; border-radius: 5px;"><i class="fa fa-user fa-3x"></i></div>'
                            }
                        </div>
                        <div class="col-md-9">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td><b>Ad Soyad:</b></td><td>${data.comment.user.name || '-'}</td></tr>
                                <tr><td><b>Kullanıcı Adı:</b></td><td>${data.comment.user.username || '-'}</td></tr>
                                <tr><td><b>E-posta:</b></td><td>${data.comment.user.email || '-'}</td></tr>
                                <tr><td><b>Tarih:</b></td><td>${data.comment.created_at || '-'}</td></tr>
                            </table>
                        </div>
                    </div>
                `;
            } else {
                userInfo = '<p class="text-muted">Kullanıcı bilgisi bulunamadı.</p>';
            }
            document.getElementById('edit_comment_user_info').innerHTML = userInfo;
            
            // Modal'ı aç
            $('#editCommentModal').modal('show');
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: data.message || 'Yorum bilgileri yüklenirken bir hata oluştu.'
                });
            } else {
                alert('Yorum bilgileri yüklenirken bir hata oluştu.');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: 'Yorum bilgileri yüklenirken bir hata oluştu.'
            });
        } else {
            alert('Yorum bilgileri yüklenirken bir hata oluştu.');
        }
    });
}

function saveComment() {
    const commentId = document.getElementById('edit_comment_id').value;
    const commentText = document.getElementById('edit_comment_text').value;
    const verified = document.getElementById('edit_comment_verified').checked ? 1 : 0;
    
    if (!commentText.trim()) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Uyarı!',
                text: 'Lütfen yorum metnini giriniz.'
            });
        } else {
            alert('Lütfen yorum metnini giriniz.');
        }
        return;
    }
    
    // AJAX ile kaydet
    fetch('{{ route('products.update-comment', 0) }}'.replace('0', commentId), {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            comment: commentText,
            verified: verified
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Başarılı!',
                    text: 'Yorum başarıyla güncellendi.',
                    timer: 1500
                }).then(() => {
                    $('#editCommentModal').modal('hide');
                    location.reload();
                });
            } else {
                alert('Yorum başarıyla güncellendi.');
                $('#editCommentModal').modal('hide');
                location.reload();
            }
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: data.message || 'Yorum güncellenirken bir hata oluştu.'
                });
            } else {
                alert('Yorum güncellenirken bir hata oluştu.');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: 'Yorum güncellenirken bir hata oluştu.'
            });
        } else {
            alert('Yorum güncellenirken bir hata oluştu.');
        }
    });
}
function deleteComment(commentId) {
    if (typeof Swal === 'undefined') {
        if (confirm('Bu yorumu silmek istediğinize emin misiniz?')) {
            // AJAX ile silme işlemi
            fetch('{{ route('admin-comment-delete', 0) }}'.replace('0', commentId), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    location.reload();
                } else {
                    alert('Yorum silinirken bir hata oluştu.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Yorum silinirken bir hata oluştu.');
            });
        }
        return false;
    }
    
    Swal.fire({
        title: 'Yorumu Sil',
        text: 'Bu yorumu silmek istediğinize emin misiniz?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            // AJAX ile silme işlemi
            fetch('{{ route('admin-comment-delete', 0) }}'.replace('0', commentId), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Başarılı!',
                        text: 'Yorum başarıyla silindi.',
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Hata!',
                        text: data.message || 'Yorum silinirken bir hata oluştu.'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: 'Yorum silinirken bir hata oluştu.'
                });
            });
        }
    });
    return false;
}
</script>

