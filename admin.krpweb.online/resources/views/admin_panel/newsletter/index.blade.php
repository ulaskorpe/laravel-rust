@extends("admin_panel.main_layout")

@section("css")
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('newsletter.title') }}</h3>
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-newsletters" data-toggle="tab" href="#panel-newsletters" role="tab">{{ __('newsletter.tab_subscribers') }}</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-templates" data-toggle="tab" href="#panel-templates" role="tab">{{ __('newsletter.tab_templates') }}</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-sendings" data-toggle="tab" href="#panel-sendings" role="tab">{{ __('newsletter.tab_sendings') }}</a>
                    </li>
                </ul>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 50px; padding-right: 50px;">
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
                    @if($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="tab-content">
                        <!-- Sekme 1: Newsletter (e-posta kayıtları) -->
                        <div class="tab-pane fade in active" id="panel-newsletters" role="tabpanel">
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#subscriberCreateModal">
                                    <i class="bi bi-plus-circle"></i> {{ __('newsletter.new_subscriber') }}
                                </button>
                            </div>
                            <div class="table-responsive">
                                @if(count($newsletters) > 0)
                                <table id="newsletters-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            
                                            <th>{{ __('newsletter.website') }}</th>
                                            <th>{{ __('newsletter.name') }}</th>
                                            <th>{{ __('newsletter.email') }}</th>
                                            <th>{{ __('newsletter.ip') }}</th>
                                          
                                            <th style="width: 100px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($newsletters as $item)
                                        <tr>
                                           
                                            <td>{{ $item->website ? $item->website->domain : '-' }}</td>
                                            <td>{{ $item->name }}</td>
                                            <td>{{ $item->email }}</td>
                                            <td>{{ $item->ip ?? '-' }}</td>
                                           
                                            <td>
                                                <form action="{{ route('newsletter.destroy-subscriber', $item->id) }}" method="POST" class="d-inline" id="delete-subscriber-form-{{ $item->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-danger" title="{{ __('newsletter.delete') }}" onclick="deleteSubscriber({{ $item->id }})">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @else
                                <div class="alert alert-info">
                                    {{ __('newsletter.no_subscribers') }}
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Sekme 2: E-posta şablonları -->
                        <div class="tab-pane fade" id="panel-templates" role="tabpanel">
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#newsletterCreateModal">
                                    <i class="bi bi-plus-circle"></i> {{ __('newsletter.new_template') }}
                                </button>
                            </div>
                            <div class="table-responsive">
                                @if(count($templates) > 0)
                                <table id="templates-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            
                                            <th>{{ __('newsletter.website') }}</th>
                                            <th>{{ __('newsletter.name') }}</th>
                                             
                                            <th>{{ __('newsletter.creation_date') }}</th>
                                            <th style="width: 180px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($templates as $template)
                                        <tr data-template-id="{{ $template->id }}"
                                            data-customer-id="{{ $template->customer_id }}"
                                            data-website-id="{{ $template->website_id }}"
                                            data-name="{{ e($template->name) }}"
                                            data-subject="{{ e($template->subject) }}">
                                             
                                            <td>{{ $template->website ? $template->website->domain : '-' }}</td>
                                            <td>{{ $template->name }}</td>
                                            
                                            <td>{{ \Carbon\Carbon::parse($template->created_at)->format('d.m.Y H:i') }}</td>
                                            <td>
                                                <a href="{{ route('newsletter.template-sendings', $template->id) }}" class="btn btn-sm btn-primary" title="{{ __('newsletter.send') }}">
                                                    <i class="icon-android-send"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-success" title="{{ __('newsletter.edit') }}" onclick="editTemplate({{ $template->id }})">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="{{ route('newsletter.destroy', $template->id) }}" method="POST" class="d-inline" id="delete-form-{{ $template->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-danger" title="{{ __('newsletter.delete') }}" onclick="deleteTemplate({{ $template->id }})">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @else
                                <div class="alert alert-info">
                                    {{ __('newsletter.no_records') }}
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Sekme 3: E-posta gönderimleri -->
                        <div class="tab-pane fade" id="panel-sendings" role="tabpanel">
                            <p class="text-muted mb-3">{{ __('newsletter.sendings_tab_note') }}</p>
                            <div class="d-flex justify-content-end mb-2">
                                <a href="{{ route('newsletter.new-saving') }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-calendar-plus"></i> {{ __('newsletter.schedule_new_sending') }}
                                </a>
                            </div>
                            <div class="table-responsive">
                                @if(isset($sendings) && count($sendings) > 0)
                                <table id="sendings-index-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>{{ __('newsletter.template') }}</th>
                                            <th>{{ __('newsletter.website') }}</th>
                                            <th>{{ __('newsletter.creation_date') }}</th>
                                            <th>{{ __('newsletter.recipient_count') }}</th>
                                            <th>{{ __('newsletter.status') }}</th>
                                            <th style="width: 200px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sendings as $sending)
                                        @php
                                            $sentCount = is_array($sending->sent_ids) ? count($sending->sent_ids) : 0;
                                            $processedCount = is_array($sending->processed_ids) ? count($sending->processed_ids) : 0;
                                            $displaySent = ($sentCount > 0 && $sentCount == $processedCount) || $sending->status === \App\Models\NewsletterSending::STATUS_SENT;
                                        @endphp
                                        <tr>
                                            <td>{{ $sending->template ? $sending->template->name : '-' }}</td>
                                            <td>{{ $sending->website ? $sending->website->domain : '-' }}</td>
                                            <td>{{ $sending->created_at ? \Carbon\Carbon::parse($sending->created_at)->format('d.m.Y H:i') : '-' }}</td>
                                            <td>{{ $sentCount }} / {{ $processedCount }}</td>
                                            <td>
                                                @if($displaySent)
                                                    <span class="badge badge-success"><i class="bi bi-check-circle-fill"></i> {{ __('newsletter.status_sent') }}</span>
                                                @elseif($sending->status === \App\Models\NewsletterSending::STATUS_WAITING)
                                                    <span class="badge badge-secondary"><i class="bi bi-exclamation-circle-fill"></i> {{ __('newsletter.status_waiting') }}</span>
                                                @else
                                                    <span class="badge badge-warning text-dark"><i class="bi bi-arrow-right-circle-fill"></i> {{ __('newsletter.status_sending') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($sending->template_id)
                                                <a href="{{ route('newsletter.sending-show', [$sending->template_id, $sending->id]) }}" class="btn btn-sm btn-primary" title="{{ __('newsletter.view') }}">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                @endif
                                                @if($sending->status === \App\Models\NewsletterSending::STATUS_PENDING)
                                                <form action="{{ route('newsletter.sending-wait', $sending->id) }}" method="POST" class="d-inline" id="wait-saving-form-{{ $sending->id }}">
                                                    @csrf
                                                    <button type="button" class="btn btn-sm btn-secondary" title="{{ __('newsletter.wait_btn') }}" onclick="waitSending({{ $sending->id }})">
                                                        <i class="bi bi-pause-circle"></i>
                                                    </button>
                                                </form>
                                                @endif
                                                @if($sending->status === \App\Models\NewsletterSending::STATUS_WAITING)
                                                <form action="{{ route('newsletter.sending-continue', $sending->id) }}" method="POST" class="d-inline" id="continue-saving-form-{{ $sending->id }}">
                                                    @csrf
                                                    <button type="button" class="btn btn-sm btn-info" title="{{ __('newsletter.continue_btn') }}" onclick="continueSending({{ $sending->id }})">
                                                        <i class="bi bi-play-circle"></i>
                                                    </button>
                                                </form>
                                                @endif
                                                <form action="{{ route('newsletter.destroy-saving', $sending->id) }}" method="POST" class="d-inline" id="delete-saving-form-{{ $sending->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-danger" title="{{ __('newsletter.delete') }}" onclick="deleteSending({{ $sending->id }})">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @else
                                <div class="alert alert-info">
                                    {{ __('newsletter.no_sendings') }}
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Yeni e-posta kaydı (abone) ekleme modal -->
<div class="modal fade" id="subscriberCreateModal" tabindex="-1" role="dialog" aria-labelledby="subscriberCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('newsletter.store-subscriber') }}" method="POST" id="subscriber-store-form">
                @csrf
                <input type="hidden" name="customer_id" value="{{ session('customer_id') }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="subscriberCreateModalLabel">{{ __('newsletter.new_subscriber') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="subscriber_modal_website_id"><b>{{ __('newsletter.website') }} <span class="text-danger">*</span></b></label>
                        <select name="website_id" id="subscriber_modal_website_id" class="form-control" required>
                            <option value="">{{ __('newsletter.select_website') }}</option>
                            @foreach($session_websites ?? [] as $w)
                                <option value="{{ $w->id }}" {{ (session('website_id') == $w->id) ? 'selected' : '' }}>{{ $w->domain }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="subscriber_modal_name"><b>{{ __('newsletter.name') }} <span class="text-danger">*</span></b></label>
                        <input type="text" name="name" id="subscriber_modal_name" class="form-control" value="{{ old('name') }}" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="subscriber_modal_email"><b>{{ __('newsletter.email') }} <span class="text-danger">*</span></b></label>
                        <input type="email" name="email" id="subscriber_modal_email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('newsletter.close') }}</button>
                    <button type="submit" class="btn btn-primary" id="submit_button_subscriber">
                        <span id="submit_text_subscriber">{{ __('newsletter.save') }}</span>
                        <span id="submit_loading_subscriber" style="display: none;"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Yeni şablon ekleme modal -->
<div class="modal fade" id="newsletterCreateModal" tabindex="-1" role="dialog" aria-labelledby="newsletterCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('newsletter.store') }}" method="POST" id="newsletter-store-form">
                @csrf
                <input type="hidden" name="customer_id" value="{{ session('customer_id') }}">
                <input type="hidden" name="_method" id="template_form_method" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="newsletterCreateModalLabel">{{ __('newsletter.new_template') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group" id="modal_website_wrap">
                        <label for="modal_website_id"><b>{{ __('newsletter.website') }} <span class="text-danger">*</span></b></label>
                        <select name="website_id" id="modal_website_id" class="form-control" required>
                            <option value="">{{ __('newsletter.select_website') }}</option>
                            @foreach($session_websites ?? [] as $w)
                                <option value="{{ $w->id }}" {{ (session('website_id') == $w->id) ? 'selected' : '' }}>{{ $w->domain }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modal_name"><b>{{ __('newsletter.name') }} <span class="text-danger">*</span></b></label>
                        <input type="text" name="name" id="modal_name" class="form-control" value="{{ old('name') }}" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="modal_subject"><b>{{ __('newsletter.subject') }} <span class="text-danger">*</span></b></label>
                        <input type="text" name="subject" id="modal_subject" class="form-control" value="{{ old('subject') }}" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="modal_content"><b>{{ __('newsletter.content') }} <span class="text-danger">*</span></b></label>
                        <p class="text-muted small mb-1">{!! __('newsletter.template_placeholders_info') !!}</p>
                        <textarea name="content" id="modal_content" class="form-control tinymce-modal-content" rows="8">{{ old('content') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('newsletter.close') }}</button>
                    <button type="submit" class="btn btn-primary" id="submit_button_template">
                        <span id="submit_text_template">{{ __('newsletter.save') }}</span>
                        <span id="submit_loading_template" style="display: none;"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    var templatesForEdit = @json($templates->keyBy('id'));
    var templateEditId = null;
</script>
<script src="{{ url('/robust-assets/js/plugins/editors/tinymce/tinymce.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
    var sessionCustomerId = {!! json_encode(session('customer_id')) !!};
    var sessionWebsiteId = {!! json_encode(session('website_id')) !!};

    $('#newsletterCreateModal').on('show.bs.modal', function() {
        if (window.templateEditId) {
            return;
        }
        if (window.newsletterModalOpenWithErrors) {
            window.newsletterModalOpenWithErrors = false;
            return;
        }
        $('#newsletter-store-form').attr('action', '{{ route("newsletter.store") }}');
        $('#template_form_method').val('');
        $('#modal_name, #modal_subject').val('');
        $('#modal_content').val('');
        $('#newsletterCreateModalLabel').text('{{ __("newsletter.new_template") }}');
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        if (sessionWebsiteId) {
            $('#modal_website_id').val(sessionWebsiteId);
        }
    });

    $('#newsletterCreateModal').on('shown.bs.modal', function() {
        initTemplateModalTinyMCE();
    });

    $('#newsletterCreateModal').on('hidden.bs.modal', function() {
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        templateEditId = null;
    });

    function editTemplate(id) {
        var t = templatesForEdit[id];
        if (!t) return;
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        var updateUrl = '{{ route("newsletter.update", ["id" => ":id"]) }}'.replace(':id', id);
        $('#newsletter-store-form').attr('action', updateUrl);
        $('#template_form_method').val('PUT');
        $('#modal_website_id').val(t.website_id);
        $('#modal_name').val(t.name);
        $('#modal_subject').val(t.subject);
        $('#modal_content').val(t.content || '');
        $('#newsletterCreateModalLabel').text('{{ __("newsletter.edit_template") }}');
        templateEditId = id;
        $('#newsletterCreateModal').modal('show');
    }

    function initTemplateModalTinyMCE() {
        if (typeof tinymce === 'undefined') {
            setTimeout(initTemplateModalTinyMCE, 100);
            return;
        }
        if (tinymce.get('modal_content')) {
            return;
        }
        var el = document.getElementById('modal_content');
        if (!el) {
            setTimeout(initTemplateModalTinyMCE, 200);
            return;
        }
        tinymce.init({
            selector: '#modal_content',
            height: 320,
            menubar: false,
            base_url: '{{ url("/robust-assets/js/plugins/editors/tinymce") }}',
            suffix: '.min',
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code | fullscreen',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
        });
    }

    $('#newsletter-store-form').on('submit', function(e) {
        e.preventDefault();
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            var html = tinymce.get('modal_content').getContent();
            document.getElementById('modal_content').value = html;
        }
        var form = this;
        var formData = new FormData(form);
        var route = $(form).attr('action');
        save(formData, route, 'newsletter-store-form', 'submit_button_template', 'reload');
        return false;
    });

    $('#subscriber-store-form').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        save(formData, '{{ route("newsletter.store-subscriber") }}', 'subscriber-store-form', 'submit_button_subscriber', 'reload');
        return false;
    });

    $('#subscriberCreateModal').on('show.bs.modal', function() {
        $('#subscriber_modal_name, #subscriber_modal_email').val('');
        if (sessionWebsiteId) {
            $('#subscriber_modal_website_id').val(sessionWebsiteId);
        }
    });

    function deleteSubscriber(id) {
        Swal.fire({
            title: '{{ __("newsletter.delete_subscriber_confirm") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __("newsletter.yes") }}',
            cancelButtonText: '{{ __("newsletter.no") }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-subscriber-form-' + id).submit();
            }
        });
    }

    function deleteTemplate(id) {
        Swal.fire({
            title: '{{ __("newsletter.delete_confirm") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __("newsletter.yes") }}',
            cancelButtonText: '{{ __("newsletter.no") }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }

    function deleteSending(id) {
        Swal.fire({
            title: '{{ __("newsletter.delete_sending_confirm") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __("newsletter.yes") }}',
            cancelButtonText: '{{ __("newsletter.no") }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-saving-form-' + id).submit();
            }
        });
    }

    function waitSending(id) {
        Swal.fire({
            title: '{{ __("newsletter.confirm_wait") }}',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6c757d',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '{{ __("newsletter.yes") }}',
            cancelButtonText: '{{ __("newsletter.no") }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('wait-saving-form-' + id).submit();
            }
        });
    }

    function continueSending(id) {
        Swal.fire({
            title: '{{ __("newsletter.confirm_continue") }}',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#17a2b8',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '{{ __("newsletter.yes") }}',
            cancelButtonText: '{{ __("newsletter.no") }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('continue-saving-form-' + id).submit();
            }
        });
    }

    var dtNewsletters = null;
    var dtTemplates = null;
    var dtSendings = null;

    $(document).ready(function() {
        var dtLang = { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/tr.json' };

        if (window.location.hash === '#panel-sendings') {
            $('a[href="#panel-sendings"]').tab('show');
        }

        @if(isset($newsletters) && count($newsletters) > 0)
        dtNewsletters = $('#newsletters-table').DataTable({
            order: [[1, 'asc']],
            language: dtLang,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "{{ __('newsletter.all') }}"]]
        });
        @endif

        @if(isset($templates) && count($templates) > 0)
        dtTemplates = $('#templates-table').DataTable({
            order: [[2, 'desc']],
            language: dtLang,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "{{ __('newsletter.all') }}"]]
        });
        @endif

        @if(isset($sendings) && count($sendings) > 0)
        dtSendings = $('#sendings-index-table').DataTable({
            order: [[2, 'desc']],
            language: dtLang
        });
        @endif

        @if($errors->any())
        @if(old('subject') !== null)
        $('a[href="#panel-templates"]').tab('show');
        window.newsletterModalOpenWithErrors = true;
        $('#newsletterCreateModal').modal('show');
        var oldWebsiteId = '{{ old("website_id") }}';
        if (oldWebsiteId) $('#modal_website_id').val(oldWebsiteId);
        @else
        $('a[href="#panel-newsletters"]').tab('show');
        $('#subscriberCreateModal').modal('show');
        var oldWebsiteId = '{{ old("website_id") }}';
        if (oldWebsiteId) $('#subscriber_modal_website_id').val(oldWebsiteId);
        @endif
        @endif
    });
</script>
@endsection
