<form class="form ml-2" id="website-components-form" action="{{ $isCreate ? route('websites.store') : route('websites.update', $website->id) }}" method="post" onsubmit="return false;">
    @csrf
    @if(!$isCreate)
        @method('POST')
    @endif
    @if($isCreate)
        <input type="hidden" name="customer_id" value="{{ $customerId ?? '' }}">
    @endif
    <input type="hidden" name="domain" value="{{ !$isCreate ? $website->domain : '' }}">
    <input type="hidden" name="template_id" value="{{ !$isCreate ? $website->template_id : '' }}">
    
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label><strong>{{ __('menu.website_components') }}</strong></label>
                    <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-success" onclick="selectAllComponents()">{{ __('menu.select_all') }}</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="deselectAllComponents()">{{ __('menu.deselect_all') }}</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                @php
                    $selectedComponents = !$isCreate && $website->component_list ? $website->component_list : [];
                @endphp
                @if(count($components) > 0)
                    <div class="row">
                        @foreach($components as $component)
                            <div class="col-md-4 mb-3">
                                <div class="form-check ml-3">&nbsp; 
                                    <input class="form-check-input" type="checkbox" 
                                           name="component_list[]" 
                                           value="{{ $component->id }}" 
                                           id="component_{{ $component->id }}"
                                           {{ in_array($component->slug, $selectedComponents) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="component_{{ $component->id }}">
                                        <strong>{{ $component->name }}</strong>
                                        @if($component->description)
                                            <br><small class="text-muted">{{ \Illuminate\Support\Str::limit($component->description, 80) }}</small>
                                        @endif
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-info">
                        {{ __('menu.no_components') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="saveWebsiteComponents()">
            <i class="icon-check2"></i> {{ __('menu.save') }}
        </button>
    </div>
</form>

