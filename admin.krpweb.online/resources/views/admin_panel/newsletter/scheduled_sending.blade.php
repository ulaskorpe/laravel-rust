@extends("admin_panel.main_layout")

@section("css")
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <a href="{{ route('newsletter.template-sendings', $template->id) }}" class="btn btn-sm btn-secondary mb-1"><i class="icon-arrow-left7"></i> {{ __('newsletter.back_to_list') }}</a>
                    <h3 class="mb-0 mt-1">{{ $template->name }} – {{ __('newsletter.scheduled_sending') }}</h3>
                </div>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif

                <div class="mb-4">
                    <label class="font-weight-bold">{{ __('newsletter.sending_time') }}</label>
                    <input type="text" class="form-control" style="max-width: 220px;" value="{{ $sending->sending_time ? $sending->sending_time->format('d.m.Y H:i') : '-' }}" disabled readonly>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0">{{ __('newsletter.emails_to_send') }}</h5>
                            </div>
                            <div class="card-body p-0">
                                @if($emailsToSend->isEmpty())
                                    <p class="text-muted p-3 mb-0">{{ __('newsletter.no_subscribers') }}</p>
                                @else
                                    <ul class="list-group list-group-flush">
                                        @foreach($emailsToSend as $item)
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span class="text-break">{{ $item->name ?: '-' }} <small class="text-muted">({{ $item->email }})</small></span>
                                        </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0">{{ __('newsletter.successful_sendings') }}</h5>
                            </div>
                            <div class="card-body p-0">
                                @if($processedEmails->isEmpty())
                                    <p class="text-muted p-3 mb-0">{{ __('newsletter.no_subscribers') }}</p>
                                @else
                                    <ul class="list-group list-group-flush">
                                        @foreach($processedEmails as $item)
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span class="text-break">{{ $item->name ?: '-' }} <small class="text-muted">({{ $item->email }})</small></span>
                                            <span class="badge badge-success">{{ __('newsletter.status_sent') }}</span>
                                        </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
