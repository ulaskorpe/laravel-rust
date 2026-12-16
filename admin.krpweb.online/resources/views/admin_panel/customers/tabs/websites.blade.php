<div class="row ml-2">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Web Siteleri</h5>
            <a href="{{ route('websites.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-primary">
                <i class="icon-plus"></i> Yeni Web Sitesi Ekle
            </a>
        </div>
        
        <div class="table-responsive">
            <table id="websites-table" class="table table-striped table-bordered">
                <thead>
                    <tr>
                       
                        <th>Domain</th>
                        <th>Template ID</th>
                        <th>Oluşturulma</th>
                        <th>#</th>
                    </tr>
                </thead>
                <tbody>
                    @if($customer->websites && $customer->websites->count() > 0)
                        @foreach($customer->websites as $website)
                            <tr>
                            
                                <td>{{ $website->domain ?? '-' }}</td>
                                <td>{{ $website->template ? $website->template->title : '-' }}</td>
                                <td>{{ $website->created_at?->format('d.m.Y H:i') }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('websites.edit', $website->id) }}" class="btn btn-sm btn-success" title="Düzenle">
                                        <i class="icon-pencil"></i>
                                    </a>
                                    <form action="{{ route('websites.destroy', $website->id) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteWebsite(event, this);">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Sil">
                                            <i class="icon-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="text-center text-muted">Henüz web sitesi eklenmemiş.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

