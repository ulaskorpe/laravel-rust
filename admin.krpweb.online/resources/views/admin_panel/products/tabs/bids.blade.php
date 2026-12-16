<div class="row">
    <div class="col-12">
        <h5 class="mb-4">Ürün Teklifleri</h5>
        
        @if($product->bids && $product->bids->count() > 0)
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 150px;">Kullanıcı</th>
                            <th style="width: 120px;">Teklif Tutarı</th>
                            <th style="width: 150px;">Tarih</th>
                            <th style="width: 100px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($product->bids as $bid)
                        <tr>
                            <td>{{ $bid->id }}</td>
                            <td>
                                @if($bid->user)
                                    <div class="d-flex align-items-center">
                                        @if($bid->user->avatar)
                                            <img src="{{ asset('files/users/'.$bid->user->id.'/50h'.$bid->user->avatar) }}" alt="Avatar" class="rounded-circle mr-2" style="width: 30px; height: 30px;">
                                        @endif
                                        <div>
                                            <div class="font-weight-bold">{{ $bid->user->name ?? '-' }}</div>
                                            <small class="text-muted">{{ $bid->user->username ?? '-' }}</small>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-weight-bold text-success">{{ number_format($bid->bid_price, 2, ',', '.') }} TL</span>
                            </td>
                            <td>
                                <small>{{ $bid->created_at ? $bid->created_at->format('d.m.Y H:i') : '-' }}</small>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteBid({{ $bid->id }})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-right font-weight-bold">Toplam Teklif:</td>
                            <td class="font-weight-bold text-success">
                                {{ number_format($product->bids->sum('bid_price'), 2, ',', '.') }} TL
                            </td>
                            <td colspan="2"></td>
                        </tr>
                        @if($product->current_price || $product->start_price)
                        <tr>
                            <td colspan="2" class="text-right font-weight-bold">Başlangıç Fiyatı:</td>
                            <td>{{ number_format($product->start_price ?? 0, 2, ',', '.') }} TL</td>
                            <td colspan="2"></td>
                        </tr>
                        @endif
                        @if($product->current_price)
                        <tr>
                            <td colspan="2" class="text-right font-weight-bold">Güncel Fiyat:</td>
                            <td class="font-weight-bold text-primary">{{ number_format($product->current_price, 2, ',', '.') }} TL</td>
                            <td colspan="2"></td>
                        </tr>
                        @endif
                        @if($product->buy_now_price)
                        <tr>
                            <td colspan="2" class="text-right font-weight-bold">Satın Al Fiyatı:</td>
                            <td>{{ number_format($product->buy_now_price, 2, ',', '.') }} TL</td>
                            <td colspan="2"></td>
                        </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        @else
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> Bu ürün için henüz teklif yapılmamış.
            </div>
        @endif
    </div>
</div>

<script>
function deleteBid(bidId) {
    if (typeof Swal === 'undefined') {
        if (confirm('Bu teklifi silmek istediğinize emin misiniz?')) {
            // AJAX ile silme işlemi
            fetch('{{ route('products.delete-bid', '') }}/' + bidId, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success' || data === 'ok') {
                    location.reload();
                } else {
                    alert('Teklif silinirken bir hata oluştu.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Teklif silinirken bir hata oluştu.');
            });
        }
        return false;
    }
    
    Swal.fire({
        title: 'Teklifi Sil',
        text: 'Bu teklifi silmek istediğinize emin misiniz?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            // AJAX ile silme işlemi
            fetch('{{ route('products.delete-bid', '') }}/' + bidId, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success' || data === 'ok') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Başarılı!',
                        text: 'Teklif başarıyla silindi.',
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Hata!',
                        text: data.message || 'Teklif silinirken bir hata oluştu.'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: 'Teklif silinirken bir hata oluştu.'
                });
            });
        }
    });
    return false;
}
</script>

