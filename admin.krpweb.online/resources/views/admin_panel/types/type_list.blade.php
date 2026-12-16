@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center">
                <h3 class="mb-0">İçerik Tipleri</h3>
                @if($customer || $website)
                    <span class="mx-3" style="color: #999; font-size: 14px;">
                        @if($customer)
                            {{ $customer->name }}
                        @endif
                        @if($customer && $website)
                            /
                        @endif
                        @if($website)
                            {{ $website->domain }}
                        @endif
                    </span>
                @endif
                
                    <a href="{{ route('sudo.types.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Yeni Type
                    </a>
                 
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    @if(session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table id="types-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                   
                                    <th>Sıra</th>    
                                    <th>Adı</th>    
                                    <th>Müşteri / Web Site</th>
                                 
                                    <th>Tekil</th>
                                     
                                 
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($types as $type)
                                    <tr>
                                        <td>{{ $type->count }}</td>
                                        <td> {{ $type->name }} [{{ $type->id }}]


                                            @if($type->single==1)
                                            -- count : {{ $type->posts()->count() }}
                                            @endif
                                        </td>
                                        <td>{{ $type->customer_id ? $type->customer()->first()->name : '-' }}
                                            @if($type->website_id)
                                               <br> <b>Web Site:</b> {{ $type->website->domain }}
                                            @endif
                                             </td>
                                    
                                        <td>
                                            @if($type->single)
                                                <span class="badge bg-success">Evet</span>
                                            @else
                                                <span class="badge bg-secondary">Hayır</span>
                                            @endif
                                        </td>
                                    
                                        <td class="text-nowrap">
                                            <a href="{{ route('sudo.types.edit', $type) }}" class="btn btn-sm btn-success" title="Düzenle">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('sudo.types.destroy', $type) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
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
<script>
    function confirmDelete(event, form) {
        event.preventDefault();
        Swal.fire({
            title: 'Type silinecek, emin misiniz?',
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

    $(document).ready(function () {
        if (typeof $.fn.DataTable !== 'undefined') {
            $('#types-table').DataTable({
                "language": {
                    "url": "{{ url('/files/Turkish.json') }}"
                },
                "order": [[0, "desc"]],
                "pageLength": 25,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"]]
            });
        }
    });
</script>
@endsection
