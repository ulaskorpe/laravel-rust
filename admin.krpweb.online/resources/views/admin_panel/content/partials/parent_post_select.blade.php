{{-- Alt tip için üst tipe ait post seçimi; posts.category_id = seçilen post id --}}
@php
    $parentPosts = $parentPosts ?? collect();
    $parentType = $parentType ?? null;
@endphp
@if($parentType)
<div class="col col-md-3">
    <label for="category_id" class="form-control-label">
        <b>{{ __('content.parent_type_post') }}</b>
        <span class="text-muted">({{ $parentType->name }})</span>
    </label>
</div>
<div class="col-12 col-md-9">
    @if($parentPosts->count() > 0)
        <select name="category_id" id="category_id" class="form-control" required>
            <option value="">{{ __('content.select_parent_post') }}</option>
            @foreach($parentPosts as $p)
                <option value="{{ $p->id }}" {{ ($post && (int) ($post->category_id ?? 0) === (int) $p->id) ? 'selected' : '' }}>
                    {{ $p->title ?: ('#'.$p->id) }}
                </option>
            @endforeach
        </select>
    @else
        <div class="alert alert-warning mb-0">{{ __('content.parent_posts_empty') }}</div>
        <input type="hidden" name="category_id" id="category_id" value="">
    @endif
</div>
@endif
