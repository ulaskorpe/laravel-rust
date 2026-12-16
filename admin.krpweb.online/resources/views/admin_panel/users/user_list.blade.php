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
                <h3 class="mb-0">{{ __('users.title') }}</h3>
                <a href="{{ route('Users.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> {{ __('users.create') }}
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
                        <table id="users-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th> </th>
                                    <th>{{ __('users.name') }}</th>
                                    <th>{{ __('users.email') }}</th>
                                    <th>{{ __('users.created_at') }}</th>
                                    <th>{{ __('users.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <td>
@if($user->avatar && $user->avatar > 0)
                                             
<img src="{{ config('app.image_server') }}/get-file/{{ $user->avatar }}"
                                                     alt="{{ $user->name }}"
                                                     class="rounded-circle"
                                                     style="width: 40px; height: 40px; object-fit: cover;"
                                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'%3E%3Crect width=\'40\' height=\'40\' fill=\'%23ddd\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\'%3E{{ substr($user->name, 0, 1) }}%3C/text%3E%3C/svg%3E';">
                                            @else
                                            <i class="bi bi-person" style="font-size: 20px;"></i>
                                            @endif
                                        </td>
                                        <td>{{ $user->name }}<br>{{ $user->username ?? '-' }}</td>

                                        <td>{{ $user->email }}<br>{{ $user->phone_number ?? '-' }}</td>

                                        <td>{{ $user->created_at?->format('d.m.Y') }}</td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('Users.edit', $user) }}" class="btn btn-sm btn-success" title="{{ __('users.edit_user') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('Users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('users.delete_user') }}">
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
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script>
    function confirmDelete(event, form) {
        event.preventDefault();
        Swal.fire({
            title: '{{ __('users.delete_confirm') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('users.delete_confirm_yes') }}',
            cancelButtonText: '{{ __('users.delete_confirm_no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#users-table').DataTable();
    });
</script>
@endsection
