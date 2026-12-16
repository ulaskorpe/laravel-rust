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
                <h3 class="mb-0">
                    @if(isset($pendingApproval) && $pendingApproval)
                        {{ __('menu.pending_keywords_title') }}
                    @else
                        {{ __('menu.keywords_title') }}
                    @endif
                </h3>
                <div class="d-flex align-items-center gap-2">
                    @if(isset($pendingApproval) && $pendingApproval)
                        <a href="{{ route('keywords.index') }}" class="btn btn-secondary">
                            <i class="icon-cross"></i> {{ __('products.remove_filter') }}
                        </a>
                    @endif
                    @if(!isset($pendingApproval) || !$pendingApproval)
                        <a href="{{ route('keywords.index', ['pending' => 1]) }}" class="btn btn-warning">
                            <i class="icon-clock"></i> {{ __('menu.pending_keywords_filter_btn') }}
                        </a>
                    @endif
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#keywordCreateModal">
                        <i class="icon-plus"></i> {{ __('menu.new_keyword') }}
                    </button>
                </div>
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
                        <table id="keywords-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('menu.keyword_name') }}</th>
                                    <th>{{ __('menu.keyword_slug') }}</th>
                                    <th>{{ __('menu.keyword_approved') }}</th>
                                    <th>{{ __('menu.creation_date') }}</th>
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($keywords as $keyword)
                                    <tr>
                                        <td>{{ $keyword->name }}</td>
                                        <td>{{ $keyword->slug }}</td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-sm {{ $keyword->approved == 1 ? 'btn-success' : 'btn-warning' }}" 
                                                    title="{{ $keyword->approved == 1 ? __('menu.keyword_approved') : __('menu.keyword_not_approved') }}" 
                                                    onclick="toggleApproved({{ $keyword->id }})">
                                                <i class="icon-{{ $keyword->approved == 1 ? 'check' : 'close' }}"></i>
                                                {{ $keyword->approved == 1 ? __('menu.keyword_approved') : __('menu.keyword_not_approved') }}
                                            </button>
                                        </td>
                                        <td>{{ $keyword->created_at->format('d.m.Y H:i') }}</td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-danger" title="{{ __('menu.delete') }}" onclick="deleteKeyword({{ $keyword->id }})">
                                                <i class="icon-trash"></i>
                                            </button>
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

<!-- Keyword Create Modal -->
<div class="modal fade" id="keywordCreateModal" tabindex="-1" aria-labelledby="keywordCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="keywordCreateModalLabel">{{ __('menu.new_keyword') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="keywordCreateForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="keyword_name" class="form-control-label"><b>{{ __('menu.keyword_name') }}</b></label>
                        <input type="text" class="form-control" id="keyword_name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('menu.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('menu.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script>
    function deleteKeyword(id) {
        Swal.fire({
            title: '{{ __('menu.keyword_delete_confirm') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('menu.yes') }}',
            cancelButtonText: '{{ __('menu.no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                // DELETE request gönder
                $.ajax({
                    url: '{{ route("keywords.destroy", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: '{{ __('menu.keyword_deleted') }}',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errorMessage = '{{ __('menu.keyword_delete_error') }}';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('menu.keyword_delete_error') }}',
                            text: errorMessage
                        });
                    }
                });
            }
        });
    }

    function toggleApproved(id) {
        Swal.fire({
            title: '{{ __('menu.keyword_toggle_approve_confirm_title') }}',
            text: '{{ __('menu.keyword_toggle_approve_confirm_text') }}',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('menu.yes') }}',
            cancelButtonText: '{{ __('menu.no') }}'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '{{ route("keywords.toggle-approved", ":id") }}'.replace(':id', id),
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status === 'successfull') {
                        Swal.fire({
                            icon: 'success',
                            title: '{{ __('menu.keyword_updated') }}',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('menu.keyword_update_error') }}',
                            text: response.message || '{{ __('menu.keyword_update_error') }}'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = '{{ __('menu.keyword_update_error') }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('menu.keyword_update_error') }}',
                        text: errorMessage
                    });
                }
            });
        });
    }

    $(document).ready(function () {
        $('#keywords-table').DataTable({
            "language": {
                "url": "{{url('/files/Turkish.json')}}"
            },
            "order": [[0, "desc"]]
        });

        // Keyword Create Form Submit
        $('#keywordCreateForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                name: $('#keyword_name').val(),
                _token: '{{ csrf_token() }}'
            };

            $.ajax({
                url: '{{ route("keywords.store") }}',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success === true || response.status === 'successfull') {
                        // Modal'ı kapat
                        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                            jQuery('#keywordCreateModal').modal('hide');
                        } else {
                            // Vanilla JS ile modal kapat
                            const modal = document.getElementById('keywordCreateModal');
                            if (modal) {
                                modal.style.display = 'none';
                                modal.classList.remove('show', 'in');
                                modal.setAttribute('aria-hidden', 'true');
                                document.body.classList.remove('modal-open');
                                const backdrop = document.querySelector('.modal-backdrop');
                                if (backdrop) {
                                    backdrop.remove();
                                }
                            }
                        }
                        
                        Swal.fire({
                            icon: 'success',
                            title: '{{ __('menu.keyword_created') }}',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('menu.keyword_update_error') }}',
                            text: response.message || '{{ __('menu.keyword_update_error') }}'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = '{{ __('menu.keyword_update_error') }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('menu.keyword_update_error') }}',
                        text: errorMessage
                    });
                }
            });
        });

        // Reset form when modal is closed
        $('#keywordCreateModal').on('hidden.bs.modal', function () {
            $('#keywordCreateForm')[0].reset();
            $('#keyword_name').removeClass('is-invalid');
            $('.invalid-feedback').text('');
        });
    });

  
</script>
@endsection
