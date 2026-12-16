<div class="row mt-2" id="product-images-list">
    @if($images && $images->count() > 0)
        @foreach($images as $image)
        <div class="col-md-3 mb-3" id="image-item-{{ $image->id }}">
            <div class="card">
                <div class="card-body text-center">
                    <label for="order-select-{{ $image->id }}" class="small mb-1">{{ __('products.order') }}</label>
                    <select id="order-select-{{ $image->id }}" 
                            class="form-control form-control-sm mb-2" 
                            style="width: 80px; margin: 0 auto;"
                            onchange="updateImageOrder({{ $image->id }}, {{ $image->count }}, this.value, {{ $product->id }})">
                        @for($i = 1; $i <= $count; $i++)
                            <option value="{{ $i }}" {{ ($image->count ?? $loop->iteration) == $i ? 'selected' : '' }}>
                                {{ $i }}
                            </option>
                        @endfor
                    </select>
                    @php
                        $thumbUrl = route('product-media.show', $image->id);
                        $originalUrl = route('product-media.show', $image->id) . '?original=1';
                    @endphp
                   
                    <img src="{{ $thumbUrl }}" 
                         alt="Resim" 
                         style="max-width: 100%; max-height: 200px; cursor: pointer;" 
                         onclick="openImageModal({{ $image->id }})"
                         title="Resme tıklayarak büyütün"
                         data-image-id="{{ $image->id }}"
                         data-thumb-url="{{ $thumbUrl }}"
                         data-original-url="{{ $originalUrl }}"
                         data-retry-count="0"
                         onerror="handleImageError(this)"><br>
                    <button type="button" class="btn btn-sm btn-danger mt-2" onclick="deleteProductImage({{ $image->id }}, event)">
                        <span class="glyphicon glyphicon-trash"></span> {{ __('products.delete_image') }}
                    </button>
                </div>
            </div>
        </div>
        @endforeach
    @else
        <div class="col-12">
            <div class="alert alert-info">{{ __('products.no_images_uploaded') }}</div>
        </div>
    @endif
</div>
