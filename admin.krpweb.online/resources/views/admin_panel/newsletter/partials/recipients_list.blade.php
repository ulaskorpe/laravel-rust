{{-- Alıcı listesi: satırda 4 kutu, name + email (AJAX ile yüklenir) --}}
@if(count($newsletters) > 0)
<div class="row" id="recipients-grid">
    <div class="col-12 mb-2">
         
    </div>
    @foreach($newsletters as $newsletter)
    <div class="col-6 col-md-3 mb-3">
        <div class="border rounded p-2 bg-light recipient-box h-100">
            <label class="form-check mb-0 d-block cursor-pointer" for="cb_{{ $newsletter->id }}">
                <input type="checkbox" name="sent_ids[]" value="{{ $newsletter->id }}" checked class="form-check-input recipient-cb" id="cb_{{ $newsletter->id }}">
                <span class="form-check-label d-block small text-break pt-1">
                    {{ $newsletter->name ?: '-' }}<br>
                    <span class="text-muted">{{ $newsletter->email }}</span>
                </span>
            </label>
        </div>
    </div>
    @endforeach
</div>
@else
<div data-recipients-empty="1"></div>
@endif
