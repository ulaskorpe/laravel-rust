<div class="row form-group">
    <div class="col col-md-3">
        <label for="website_id" class="form-control-label"><b>Web Site</b></label>
    </div>
    <div class="col-12 col-md-9">
        <select name="website_id" id="website_id" class="form-control" onchange="{{ isset($onchangeFunction) ? $onchangeFunction : 'updateCountForType()' }}">
            <option value="">Seçiniz</option>
            @foreach($websites as $website)
                <option value="{{ $website->id }}" {{ old('website_id', $selectedWebsiteId ?? null) == $website->id ? 'selected' : '' }}>
                    {{ $website->domain }}
                </option>
            @endforeach
        </select>
    </div>
</div>

