<div class="row form-group">
    <div class="col col-md-3">
        <label for="website_id" class="form-control-label"><b>{{ __('content.website') }} <span class="text-danger">*</span></b></label>
    </div>
    <div class="col-12 col-md-9">
        <select name="website_id" id="website_id" class="form-control" required {{ (isset($isUpdate) && $isUpdate) ? 'disabled' : '' }} onchange="{{ isset($onchangeFunction) ? $onchangeFunction : 'loadTypes()' }}">
            <option value="">{{ __('content.select_website_option') }}</option>
            @foreach($websites as $website)
                <option value="{{ $website->id }}" {{ old('website_id', $selectedWebsiteId ?? null) == $website->id ? 'selected' : '' }}>
                    {{ $website->domain }}
                </option>
            @endforeach
        </select>
        @if(isset($isUpdate) && $isUpdate && isset($selectedWebsiteId))
            <input type="hidden" name="website_id" value="{{ $selectedWebsiteId }}">
        @endif
    </div>
</div>

