@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
  .admins-mobile-name-only {
    display: none;
  }
  @media (max-width: 767.98px) {
    table#admins-table.admins-list-table thead {
      display: none;
    }
    table#admins-table.admins-list-table tbody tr {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      margin-bottom: 0.85rem;
      padding: 0.65rem 0.5rem;
      border: 1px solid #dee2e6 !important;
      border-radius: 6px;
      background: #fff;
    }
    table#admins-table.admins-list-table tbody td {
      display: block;
      width: 100% !important;
      border: none !important;
      padding: 0.25rem 0 !important;
    }
    table#admins-table.admins-list-table .cl-col-code,
    table#admins-table.admins-list-table .cl-col-date {
      display: none !important;
    }
    table#admins-table.admins-list-table .cl-col-name {
      order: 1;
    }
    table#admins-table.admins-list-table .admins-desktop-full {
      display: none !important;
    }
    table#admins-table.admins-list-table .admins-mobile-name-only {
      display: block !important;
      font-weight: 600;
      font-size: 1rem;
    }
    table#admins-table.admins-list-table .cl-col-actions {
      order: 2;
      margin-top: 0.35rem;
      padding-top: 0.5rem !important;
      border-top: 1px solid #eee;
      white-space: normal !important;
    }
  }
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('admins.title') }}</h3>
                <a href="{{ route('sudo.admin-create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> {{ __('admins.create') }}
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
                        <table id="admins-table" class="table table-striped table-bordered admins-list-table">
                            <thead>
                                <tr>
                                    <th class="cl-col-name">{{ __('admins.name') }}</th>
                                    <th class="cl-col-code">{{ __('admins.admin_code') }}</th>
                                    <th class="cl-col-date">{{ __('admins.created_at') }}</th>
                                    <th class="cl-col-actions">{{ __('admins.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($admins as $admin)
                                    <tr>
                                        <td class="cl-col-name">
                                            <span class="admins-desktop-full">{{ $admin->name }} / {{ $admin->email }} <br> {{ $admin->phone_number ?? '-' }}</span>
                                            <span class="admins-mobile-name-only">{{ $admin->name }}</span>
                                        </td>
                                        <td class="cl-col-code">{{ $admin->admin_code }}</td>
                                        <td class="cl-col-date">{{ $admin->created_at?->format('d.m.Y H:i') }}</td>
                                        <td class="cl-col-actions text-nowrap">
                                            <a href="{{ route('sudo.admin-edit', $admin) }}" class="btn btn-sm btn-success" title="{{ __('admins.edit_admin') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('sudo.admin-delete', $admin) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admins.delete_admin') }}">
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
            title: '{{ __('admins.delete_confirm') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('admins.delete_confirm_yes') }}',
            cancelButtonText: '{{ __('admins.delete_confirm_no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#admins-table').DataTable({
            autoWidth: false,
            columnDefs: [
                { orderable: false, targets: [3] }
            ]
        });
    });
</script>
@endsection