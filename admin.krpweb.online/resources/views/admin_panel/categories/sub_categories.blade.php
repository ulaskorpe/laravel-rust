<table class="table table-striped table-bordered" style="width:100%; margin-bottom: 0;">
@foreach($categories as $category)
<tr class="category-row" data-category-id="{{ $category->id }}" data-parent-id="{{ $category->parent_id }}" onclick="toggleSubCategory({{ $category->id }}, {{ $category->parent_id }})">
    <td>{{$category->count ?? 1}}</td>
    <td>
        @if ($category['icon'] && $category['icon'] > 0 && isset($category['iconMedia']) && $category['iconMedia'])
            @php
                $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                $imageServer = rtrim($imageServer, '/');
                $imageUrl = $imageServer . '/get-files/' . $category['icon'];
            @endphp
            <img src="{{ $imageUrl }}" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.style.display='none'">
        @else
            <span class="text-muted">-</span>
        @endif
    </td>
    <td>
        <i class="bi bi-chevron-right category-toggle" id="toggle-{{ $category->id }}" onclick="event.stopPropagation(); toggleSubCategory({{ $category->id }}, {{ $category->parent_id }})"></i>
        {{ $category['name'] }}
    </td>
    <td>{{ $category['description'] ?? '-' }}</td>
    <td class="category-actions">
        <a href="{{ route('categories.create', ['parent_id' => $category->id]) }}" class="btn btn-sm btn-success" title="{{ __('category.add_subcategory') }}" onclick="event.stopPropagation();">
            <i class="bi bi-plus-lg"></i>
        </a>
        <a href="{{ route('categories.edit', $category['id']) }}" class="btn btn-sm btn-primary" title="{{ __('category.update_action') }}" onclick="event.stopPropagation();">
            <i class="bi bi-pencil"></i>
        </a>
        <form action="{{ route('categories.destroy') }}" method="POST" class="d-inline" onsubmit="return toggleShow(event, this, {{ $category->id }});">
            @csrf
            @method('DELETE')
            <input type="hidden" name="id" value="{{ $category->id }}">
            <button type="submit" class="btn btn-sm {{ $category->show ? 'btn-danger' : 'btn-success' }}" title="{{ $category->show ? __('category.hide') : __('category.show_action') }}" onclick="event.stopPropagation();">
                <i class="bi {{ $category->show ? 'bi-eye' : 'bi-eye-slash' }}"></i>
            </button>
        </form>
    </td>
</tr>
<tr id="sub-{{ $category->id }}" style="display:none;" class="sub-category-row" data-parent-id="{{ $category->id }}">
    <td colspan="5" class="sub-categories-container">
        <div id="sub-content-{{ $category->id }}"></div>
    </td>
</tr>
@endforeach
</table>
