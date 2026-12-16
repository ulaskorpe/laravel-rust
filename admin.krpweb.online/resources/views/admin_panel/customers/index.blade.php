@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">Müşteriler</h3>
                <a href="{{ route('customers.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Yeni Müşteri
                </a>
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

                    <div class="table-responsive">
                        <table id="customers-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>

                                    <th>Adı</th>
                                    <th>Müşteri Kodu</th>

                                    <th>Yasaklı Mı</th>
                                    <th>Oluşturulma</th>
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers as $customer)
                                    <tr>

                                        <td>{{ $customer->name }}</td>
                                        <td>{{ $customer->customer_code }}</td>

                                        <td>
                                            @if($customer->banned_until && $customer->banned_until > now())
                                                <span class="badge badge-danger">Evet</span>
                                            @else
                                                <span class="badge badge-success">Hayır</span>
                                            @endif
                                        </td>
                                        <td>{{ $customer->created_at?->format('d.m.Y H:i') }}</td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-sm btn-success" title="Düzenle">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('customers.destroy', $customer->id) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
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
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script>
    function confirmDelete(event, form) {
        event.preventDefault();
        
        // Butonu bul ve disabled yap, loading göster
        var submitBtn = $(form).find('button[type="submit"]');
        var originalHtml = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i>');
        
        Swal.fire({
            title: 'Müşteri silinecek, emin misiniz?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet!',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (result.isConfirmed) {
                // Onaylandıysa formu gönder
                form.submit();
            } else {
                // Vazgeçildiyse butonu tekrar aktif et
                submitBtn.prop('disabled', false).html(originalHtml);
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#customers-table').DataTable({
            "language": {
                "url": "{{url('/files/Turkish.json')}}"
            },
            "order": [[0, "desc"]]
        });
    });
</script>
@endsection

