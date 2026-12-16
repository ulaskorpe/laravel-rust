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
                <h3 class="mb-0">{{ __('menu.customer_menus_title') }}</h3>
                <a href="{{ route('customer-menus.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> {{ __('menu.new_menu') }}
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
                        <table id="customer-menus-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('menu.customer') }}</th>
                                    <th>{{ __('menu.websites') }}</th>
                                    <th>{{ __('menu.menu_name') }}</th>
                                    <th>{{ __('menu.menu_url') }}</th>
                                   
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customerMenus as $menu)
                                    <tr>
                                        <td>{{ $menu->customer ? $menu->customer->name : '-' }}</td>
                                        <td>{{ $menu->website ? $menu->website->domain : '-' }}</td>
                                        <td>{{ $menu->name }}</td>
                                        <td>{{ $menu->url }}</td>
                                       
                                        <td class="text-nowrap">
                                            <a href="{{ route('customer-menus.edit', $menu->id) }}" class="btn btn-sm btn-success" title="{{ __('menu.edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('customer-menus.destroy', $menu->id) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('menu.delete') }}">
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
        Swal.fire({
            title: '{{ __('menu.delete_confirm') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('menu.yes') }}',
            cancelButtonText: '{{ __('menu.no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#customer-menus-table').DataTable({
            "language": {
                "url": "{{url('/files/Turkish.json')}}"
            },
            "order": [[0, "desc"]]
        });
    });
</script>
@endsection

