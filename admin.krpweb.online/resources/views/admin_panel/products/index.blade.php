@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/robust-assets/css/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="mb-0">
                        @if(isset($pendingApproval) && $pendingApproval)
                            {{ __('products.pending_approval_title') }}
                        @else
                            {{ __('products.products') }}
                        @endif
                    </h3>
                    <div>
                    @if($cat_id || (isset($pendingApproval) && $pendingApproval))
                        <a href="{{ route('Products.index') }}" class="btn btn-secondary me-2">
                            <i class="bi bi-x-lg"></i> {{ __('products.remove_filter') }}
                        </a>
                    @endif
                    @if(!isset($pendingApproval) || !$pendingApproval)
                        <a href="{{ route('Products.index', ['pending' => '1']) }}" class="btn btn-warning me-2">
                            <i class="bi bi-clock-history"></i> {{ __('products.pending_products') }}
                        </a>
                    @endif
                    <a href="{{ route('Products.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> {{ __('products.new_product') }}
                    </a>
                    </div>
                </div>
                @if($selectedCategory)
                    @php
                        $parentTree = \App\Models\Category::getParentTree($selectedCategory->id);
                    @endphp
                    <div id="category_selects_container" class="d-flex flex-wrap gap-2 align-items-center" style="display: none;">
                        <select name="category_level_0" id="category_level_0" class="form-control category-select-filter" data-level="0" style="min-width: 150px; max-width: 200px;">
                            <option value="0">{{ __('products.all_categories') ?? 'Tüm Kategoriler' }}</option>
                            @foreach($rootCategories ?? [] as $category)
                                @php
                                    $isSelected = false;
                                    if ($parentTree && $parentTree->count() > 0) {
                                        $firstCategory = $parentTree->first();
                                        $isSelected = $firstCategory && $firstCategory->id == $category->id;
                                    }
                                @endphp
                                <option value="{{ $category->id }}" {{ $isSelected ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div id="category_selects_container" class="d-flex flex-wrap gap-2 align-items-center" style="display: none;">
                        <select name="category_level_0" id="category_level_0" class="form-control category-select-filter" data-level="0" style="min-width: 150px; max-width: 200px;">
                            <option value="0">{{ __('products.all_categories') ?? 'Tüm Kategoriler' }}</option>
                            @foreach($rootCategories ?? [] as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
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
                        <table id="products-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    @if($selectedCategory)
                                        <th>{{ __('products.count_label') }}</th>
                                    @endif
                                    <th>{{ __('products.image') }}</th>
                                    <th>{{ __('products.title') }}</th>
                                    <th>{{ __('products.category') }}</th>
                                    <th>{{ __('products.customer_label') }}</th>
                                    <th>{{ __('products.verified') }}</th>
                                    <th>{{ __('products.created_at') }}</th>
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr>
                                        @if($selectedCategory)
                                            <td>{{ $product->count ?? '-' }}</td>
                                        @endif
                                        <td>
                                            @php
                                                $firstImage = $product->images()->orderBy('count')->orderBy('id')->first();
                                            @endphp
                                            @if($firstImage && $firstImage->id > 0)
                                                <img src="{{ route('product-media.show', $firstImage->id) }}" alt="{{ $product->title }}" style="width: 50px; height: 50px; object-fit: cover;">
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $product->title }}</td>
                                        <td>
                                            @if($product->category)
                                                @php
                                                    $parentTree = \App\Models\Category::getParentTree($product->category->id);
                                                @endphp
                                                @if($parentTree && $parentTree->count() > 0)
                                                    @foreach($parentTree as $index => $cat)
                                                        <a href="{{ route('Products.index.cat', ['cat_id' => $cat->id]) }}" class="text-primary">{{ $cat->name }}</a>
                                                        @if($index < $parentTree->count() - 1)
                                                            <span>></span>
                                                        @endif
                                                    @endforeach
                                                @else
                                                    <a href="{{ route('Products.index.cat', ['cat_id' => $product->category->id]) }}" class="text-primary">{{ $product->category->name }}</a>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($product->customer)
                                                <div>{{ $product->customer->name ?? '-' }}</div>
                                                @if($product->website)
                                                    <div class="small text-muted">{{ $product->website->domain ?? '-' }}</div>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($product->verified)
                                                <span class="tag tag-success">{{ __('products.yes') }}</span>
                                            @else
                                                <span class="tag tag-warning">{{ __('products.no') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $product->created_at?->format('d.m.Y H:i') }}</td>
                                        <td class="text-nowrap">
                                            @if(isset($pendingApproval) && $pendingApproval && !$product->verified)
                                                <button type="button" class="btn btn-sm btn-info" title="Onayla" onclick="approveProduct({{ $product->id }})">
                                                    <i class="bi bi-check-circle"></i> {{ __('products.approve') }}
                                                </button>
                                            @endif
                                            <a href="{{ route('Products.edit', $product->id) }}" class="btn btn-sm btn-success" title="{{ __('products.edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('Products.destroy', $product->id) }}" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('products.delete') }}">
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
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script>
    const CURRENT_CATEGORY_ID = {{ $selectedCategory ? (int) $selectedCategory->id : 0 }};
    const INDEX_URL = "{{ route('Products.index') }}";
    const CATEGORY_URL_TEMPLATE = "{{ route('Products.index.cat', ['cat_id' => ':id']) }}";

    function goToAllCategories() {
        if (CURRENT_CATEGORY_ID === 0) {
            return;
        }
        window.location.href = INDEX_URL;
    }

    function goToCategory(categoryId) {
        const targetCategoryId = parseInt(categoryId, 10) || 0;
        if (targetCategoryId === CURRENT_CATEGORY_ID) {
            return;
        }
        window.location.href = CATEGORY_URL_TEMPLATE.replace(':id', targetCategoryId);
    }

    function confirmDelete(event, form) {
        event.preventDefault();
        Swal.fire({
            title: '{{ __('products.delete_confirm_title') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('products.delete_confirm_yes') }}',
            cancelButtonText: '{{ __('products.delete_confirm_no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    function approveProduct(productId) {
        Swal.fire({
            title: '{{ __('products.approve_confirm_title') }}',
            text: '{{ __('products.approve_confirm_text') }}',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('products.approve_confirm_yes') }}',
            cancelButtonText: '{{ __('products.approve_confirm_no') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                var approveUrl = "{{ route('products.approve', ':id') }}".replace(':id', productId);
                window.location.href = approveUrl;
            }
        });
    }

    // Kategori filtreleme için selectbox yükleme fonksiyonu
    function loadCategoryLevelFilter(selectedCategoryId = 0, parentCategoryId = null, level = 1) {
        const selectedParentId = parentCategoryId || $('#category_level_' + (level - 1)).val();

        if (!selectedParentId || selectedParentId == 0) {
            // Parent seçilmediyse, bu seviyeden sonraki tüm select'leri temizle ve sayfayı yenile
            removeCategoryLevelsFilter(level);
            if (level === 1) {
                // İlk seviye seçilmediyse, tüm kategorilere git
                goToAllCategories();
            }
            return;
        }

        // Alt kategorileri yükle
        $.ajax({
            url: '{{ route("products.get-category-children", 0) }}'.replace('/0', '/' + selectedParentId),
            type: 'GET',
            dataType: 'json',
            timeout: 10000,
            success: function(data) {
                if (data && data.success && data.categories && data.categories.length > 0) {
                    // Mevcut alt seviyeleri temizle
                    removeCategoryLevelsFilter(level);

                    // Yeni select oluştur
                    const selectHtml = `
                        <span class="mx-1">></span>
                        <select name="category_level_${level}" id="category_level_${level}" class="form-control category-select-filter" data-level="${level}" style="min-width: 150px; max-width: 200px;">
                            <option value="0">{{ __('products.all_subcategories') ?? 'Tüm Alt Kategoriler' }}</option>
                            ${data.categories.map(cat => {
                                const isSelected = selectedCategoryId && selectedCategoryId > 0 && cat.id == selectedCategoryId;
                                return `<option value="${cat.id}" ${isSelected ? 'selected' : ''}>${cat.name}</option>`;
                            }).join('')}
                        </select>
                    `;

                    $('#category_selects_container').append(selectHtml);

                    // Eğer selectedCategoryId varsa ve bu seviyedeki kategorilerden biri ise, bir sonraki seviyeyi de yükle
                    if (selectedCategoryId && selectedCategoryId > 0 && data.categories.some(cat => cat.id == selectedCategoryId)) {
                        setTimeout(function() {
                            loadCategoryLevelFilter(selectedCategoryId, selectedCategoryId, level + 1);
                        }, 100);
                    }
                } else {
                    // Alt kategori yoksa, bu en alt seviye kategori - sayfayı filtrele
                    // Ancak sadece selectedCategoryId bu seviyede ise filtrele
                    if (selectedCategoryId && selectedCategoryId > 0 && selectedCategoryId == selectedParentId) {
                        goToCategory(selectedCategoryId);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Kategori yükleme hatası:', error);
            }
        });
    }

    // Belirli seviyeden sonraki tüm select'leri temizle
    function removeCategoryLevelsFilter(fromLevel) {
        for (let i = fromLevel; i < 10; i++) {
            $('#category_level_' + i).closest('span').remove();
        }
    }

    // Kategori selectbox değiştiğinde
    $(document).on('change', '.category-select-filter', function() {
        const selectedCategoryId = $(this).val();
        const level = parseInt($(this).data('level'));

        if (selectedCategoryId == 0) {
            // "Tüm Kategoriler" seçildiyse
            if (level === 0) {
                goToAllCategories();
            } else {
                // Üst seviyeye geri dön - alt seviyeleri temizle
                removeCategoryLevelsFilter(level);
                // Üst seviyedeki select'i sıfırla ve sayfayı filtrele
                const parentSelect = $('#category_level_' + (level - 1));
                if (parentSelect.length > 0) {
                    const parentValue = parentSelect.val();
                    if (parentValue && parentValue > 0) {
                        goToCategory(parentValue);
                    } else {
                        goToAllCategories();
                    }
                }
            }
        } else {
            // Kategori seçildiyse, alt kategorileri kontrol et
            const self = this;
            $.ajax({
                url: '{{ route("products.get-category-children", 0) }}'.replace('/0', '/' + selectedCategoryId),
                type: 'GET',
                dataType: 'json',
                timeout: 5000,
                success: function(data) {
                    if (data && data.success && data.categories && data.categories.length > 0) {
                        // Alt kategori var, yükle
                        loadCategoryLevelFilter(selectedCategoryId, selectedCategoryId, level + 1);
                    } else {
                        // Alt kategori yok, sayfayı filtrele
                        goToCategory(selectedCategoryId);
                    }
                },
                error: function() {
                    // Hata durumunda sayfayı filtrele
                    goToCategory(selectedCategoryId);
                }
            });
        }
    });

    // Sayfa yüklendiğinde mevcut kategori ağacını yükle
    @if($selectedCategory)
        @php
            $parentTree = \App\Models\Category::getParentTree($selectedCategory->id);
        @endphp
        @if($parentTree && $parentTree->count() > 0)
            @php
                $categoryArray = $parentTree->toArray();
                $currentCategoryId = $selectedCategory->id;
                $totalLevels = count($categoryArray);
            @endphp
            @foreach($categoryArray as $index => $cat)
                @if($index > 0)
                    setTimeout(function() {
                        loadCategoryLevelFilter({{ $cat['id'] }}, {{ $categoryArray[$index-1]['id'] }}, {{ $index }});
                    }, {{ $index * 200 }});
                @endif
            @endforeach
        @endif
    @endif

    $(document).ready(function () {
        const createdAtColumnIndex = {{ $selectedCategory ? 6 : 5 }};
        $('#products-table').DataTable({
            "language": {
                "url": "{{url('/files/Turkish.json')}}"
            },
            "order": [[createdAtColumnIndex, "desc"]]
        });
    });
</script>
@endsection
