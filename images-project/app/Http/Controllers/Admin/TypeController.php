<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Type;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use App\Models\WebSite;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class TypeController extends Controller
{
     /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $query = Type::with('customer', 'website');

        // Session'dan customer_id ve website_id al
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');

        $website = null;
        $customer = null;
        // Filtreleme
        if ($customerId) {
            $customer = Customer::find($customerId);
            $query->where('customer_id', $customerId);
        }

        if ($websiteId) {
            $website = WebSite::find($websiteId);
            $query->where('website_id', $websiteId);
        }

        $types = $query->orderBy('count')->get();
// $i=1;
// foreach($types as $type){
//     $type->count  =$i;
//     $type->save();
//     $i++;
// }


        return view('admin_panel.types.type_list', [
            'types' => $types,

            'customer' => $customer,
            'website' => $website,
            'selectedLink' => 'sudo-types',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');

        $customers = Customer::all();
        $websites = [];
        if ($customerId) {
            $websites = WebSite::where('customer_id', $customerId)->get();
        }

        $type = new Type();
        $type->customer_id = $customerId;
        $type->website_id = $websiteId;

        // Count için otomatik değer - show_in_menu true ise maksimum count + 1
        $defaultCount = 1;
        $maxCount = 1;
        if ($customerId && $websiteId) {
            $maxCount = Type::where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('show_in_menu', true)
                ->max('count') ?? 0;
            $defaultCount = $maxCount + 1;
            $maxCount = $defaultCount; // Create için +1
        }
        $type->count = $defaultCount;

        return view('admin_panel.types.type_form', [
            'type' => $type,
            'formAction' => route('sudo.types.store'),
            'isEdit' => false,
            'fieldOptions' => $this->getPostFieldOptions(),
            'selectedFields' => [],
            'customers' => $customers,
            'websites' => $websites,
            'maxCount' => $maxCount,
            'selectedLink' => 'sudo-types',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            [$validated, $resizeFields] = $this->validatedData($request);

            // Count sıralama mantığı
            $customerId = $validated['customer_id'];
            $websiteId = $validated['website_id'];

            // Eğer count belirtilmemişse, maksimum count + 1 yap
            if (empty($validated['count']) || $validated['count'] < 1) {
                $maxCount = Type::where('customer_id', $customerId)
                    ->where('website_id', $websiteId)
                    ->max('count') ?? 0;
                $validated['count'] = $maxCount + 1;
            }

            $count = $validated['count'];

            // Aynı customer_id ve website_id'ye sahip, count >= yeni count olan diğer types'ların count'unu increment et
            Type::where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('count', '>=', $count)
                ->increment('count', 1);


            $type = Type::create($validated);

            $message = __('Type created successfully.');

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }

            return redirect()
                ->route('sudo.types.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bir hata oluştu: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Customer'a ait websites'leri getir (AJAX) - Type form için
     */
    public function getWebsitesForType($customerId)
    {
        $websites = WebSite::where('customer_id', $customerId)->get();

        // Query string'den onchange fonksiyonunu al
        $onchangeFunction = request()->get('onchange', 'updateCountForType()');

        return view('admin_panel.types.partials.websites', [
            'websites' => $websites,
            'selectedWebsiteId' => null,
            'onchangeFunction' => $onchangeFunction
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Type $type): View
    {
        $customers = Customer::all();
        $websites = [];
        if ($type->customer_id) {
            $websites = WebSite::where('customer_id', $type->customer_id)->get();
        }

        // Count select için maksimum değer hesapla
        $maxCount = 1;
        if ($type->customer_id && $type->website_id) {
            $maxCount = Type::where('customer_id', $type->customer_id)
                ->where('website_id', $type->website_id)
                ->where('show_in_menu', true)
                ->where('id', '!=', $type->id)
                ->max('count') ?? 0;
            $maxCount = max($maxCount, $type->count ?? 1);
        }

        return view('admin_panel.types.type_form', [
            'type' => $type,
            'formAction' => route('sudo.types.update', $type),
            'isEdit' => true,
            'fieldOptions' => $this->getPostFieldOptions(),
            'selectedFields' => $this->parseFields($type->fields),
            'customers' => $customers,
            'websites' => $websites,
            'maxCount' => $maxCount,
            'selectedLink' => 'sudo-types',
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     */
    public function update(Request $request, Type $type): RedirectResponse|JsonResponse
    {
        try {
            [$validated, $resizeFields] = $this->validatedData($request, $type);

            $oldCount = $type->count;
            $oldShowInMenu = $type->show_in_menu;
            $oldCustomerId = $type->customer_id;
            $oldWebsiteId = $type->website_id;

            // Count sıralama mantığı
            // Update mode'da customer_id ve website_id değiştirilemez, type'dan alınır
            $customerId = $type->customer_id;
            $websiteId = $type->website_id;

            if ($validated['show_in_menu'] && isset($validated['count'])) {
                $newCount = $validated['count'];

                // Customer veya website değişmediyse
                if ($oldCustomerId == $customerId && $oldWebsiteId == $websiteId) {
                    if ($oldShowInMenu && $oldCount > 0) {
                        // Aynı data set içinde sıralama değişti
                        if ($newCount > $oldCount) {
                            // Yeni count daha büyük - aradakileri decrement et
                            Type::where('id', '!=', $type->id)
                                ->where('customer_id', $customerId)
                                ->where('website_id', $websiteId)
                                ->where('show_in_menu', true)
                                ->where('count', '>', $oldCount)
                                ->where('count', '<=', $newCount)
                                ->decrement('count', 1);
                        } else {
                            // Yeni count daha küçük - aradakileri increment et
                            Type::where('id', '!=', $type->id)
                                ->where('customer_id', $customerId)
                                ->where('website_id', $websiteId)
                                ->where('show_in_menu', true)
                                ->where('count', '>=', $newCount)
                                ->where('count', '<', $oldCount)
                                ->increment('count', 1);
                        }
                    } else {
                        // Önceden show_in_menu false idi, şimdi true - araya ekle
                        Type::where('id', '!=', $type->id)
                            ->where('customer_id', $customerId)
                            ->where('website_id', $websiteId)
                            ->where('show_in_menu', true)
                            ->where('count', '>=', $newCount)
                            ->increment('count', 1);
                    }
                } else {
                    // Customer veya website değişti
                    // Eski data set'ten çıkar
                    if ($oldShowInMenu && $oldCount > 0) {
                        Type::where('id', '!=', $type->id)
                            ->where('customer_id', $oldCustomerId)
                            ->where('website_id', $oldWebsiteId)
                            ->where('show_in_menu', true)
                            ->where('count', '>', $oldCount)
                            ->decrement('count', 1);
                    }

                    // Yeni data set'e ekle
                    Type::where('id', '!=', $type->id)
                        ->where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('show_in_menu', true)
                        ->where('count', '>=', $newCount)
                        ->increment('count', 1);
                }
            } else {
                // Show in menu false oldu - eski data set'ten çıkar
                if ($oldShowInMenu && $oldCount > 0) {
                    Type::where('id', '!=', $type->id)
                        ->where('customer_id', $oldCustomerId)
                        ->where('website_id', $oldWebsiteId)
                        ->where('show_in_menu', true)
                        ->where('count', '>', $oldCount)
                        ->decrement('count', 1);
                }
            }

            $type->update($validated);

            $message = __('Type updated successfully.');

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }

            return redirect()
                ->route('sudo.types.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bir hata oluştu: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Get max count for count select
     */
    public function getMaxCount(Request $request)
    {
        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');

        $maxCount = 0;
        if ($customerId && $websiteId) {
            $maxCount = Type::where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('show_in_menu', true)
                ->max('count') ?? 0;
        }

        return response()->json(['maxCount' => $maxCount]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Type $type): RedirectResponse
    {
        // Count sıralama mantığı - aynı customer_id ve website_id'ye sahip, count > silinen count olan diğer types'ların count'unu decrement et
        if ($type->count > 0) {
            Type::where('id', '!=', $type->id)
                ->where('customer_id', $type->customer_id)
                ->where('website_id', $type->website_id)
                ->where('count', '>', $type->count)
                ->decrement('count', 1);
        }

        Post::where('type_id', $type->id)
        ->where('customer_id', $type->customer_id)
        ->where('website_id', $type->website_id)
        ->delete();

        $type->delete();

        return redirect()
            ->route('sudo.types.index')
            ->with('success', __('Type deleted successfully.'));
    }

    /**
     * Validate incoming request data for creating/updating types.
     *
     * @return array{0: array<string, mixed>, 1: array<int, array{width:int,height:int}>}
     */
    protected function validatedData(Request $request, ?Type $type = null): array
    {
        // Session'dan customer_id ve website_id al
        $sessionCustomerId = Session::get('customer_id');
        $sessionWebsiteId = Session::get('website_id');

        // Create için: request'te varsa onu kullan, yoksa session'dan al
        if (!$type) {
            // Create mode - request'te varsa onu kullan, yoksa session'dan al
            $customerId = $request->input('customer_id') ?: $sessionCustomerId;
            $websiteId = $request->input('website_id') ?: $sessionWebsiteId;

            $request->merge([
                'customer_id' => $customerId,
                'website_id' => $websiteId,
            ]);
        } else {
            // Update mode - mevcut değerleri koru
            $request->merge([
                'customer_id' => $type->customer_id,
                'website_id' => $type->website_id,
            ]);
        }

        $fieldsInput = $request->input('fields');
        if (is_string($fieldsInput) && $fieldsInput !== '') {
            $request->merge([
                'fields' => $this->parseFields($fieldsInput),
            ]);
        }
        // Show in menu kontrolü
        $showInMenu = $request->boolean('show_in_menu');

        // Title alanlarını hazırla
        $titleTr = $request->input('title_tr');
        $titleEn = $request->input('title_en');

        // Validation kuralları - update mode'da customer_id ve website_id yok
        $validationRules = [
            'title_tr' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'fields' => ['nullable', 'array'],
            'fields.*' => ['string'],
            'single' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'has_keywords' => ['nullable', 'boolean'],
            'has_images' => ['nullable', 'boolean'],
            'show_in_menu' => ['nullable', 'boolean'],
            'count' => $showInMenu ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'icon' => $showInMenu ? ['required', 'string', 'max:255'] : ['nullable', 'string', 'max:255'],
        ];

        // Create mode'da customer_id ve website_id zorunlu
        if (!$type) {
            $validationRules['customer_id'] = ['required', 'integer', 'exists:customers,id'];
            $validationRules['website_id'] = ['required', 'integer', 'exists:web_sites,id'];
        }

        $validated = $request->validate($validationRules);

        // Title JSON yapısını oluştur
        $validated['title'] = [
            'tr' => $titleTr,
            'en' => $titleEn,
        ];

        // Name alanını title.tr ile doldur
        $validated['name'] = $titleTr;

        // Slug'ı title.tr'den oluştur
        $validated['slug'] = Str::slug((string) $titleTr);

        // Unique kontrolü
        $slugExists = Type::where('slug', $validated['slug'])
            ->when($type, fn($q) => $q->where('id', '!=', $type->id))
            ->exists();

        if ($slugExists) {
            $validated['slug'] = $validated['slug'] . '-' . time();
        }

        // Boolean değerleri ayarla
        $validated['single'] = $request->boolean('single');
        $validated['active'] = $request->boolean('active');
        $validated['has_keywords'] = $request->boolean('has_keywords');
        $validated['has_images'] = $request->boolean('has_images');
        $validated['show_in_menu'] = $request->boolean('show_in_menu');

        // Show in menu false ise count ve icon'u sıfırla
        if (!$validated['show_in_menu']) {
            $validated['count'] = null;
            $validated['icon'] = null;
        } else {
            // Show in menu true ise count ve icon zorunlu
            if (empty($validated['count'])) {
                $validated['count'] = 1;
            }
            if (empty($validated['icon'])) {
                $validated['icon'] = '';
            }
        }

        // Fields'ı stringify yap
        $fields = $validated['fields'] ?? null;
        $validated['fields'] = $this->stringifyFields(is_array($fields) ? $fields : null);

        // Update mode'da customer_id ve website_id'yi validated'dan çıkar (değiştirilemez)
        if ($type) {
            unset($validated['customer_id']);
            unset($validated['website_id']);
        }

    return [$validated, []];
    }

    /**
     * Retrieve the list of selectable post fields.
     */
    protected function getPostFieldOptions(): array
    {
        return (new Post())->getFillable();
    }

    /**
     * Convert stored field string to an array.
     */
    protected function parseFields(?string $fields): array
    {
        if (empty($fields)) {
            return [];
        }

        return collect(explode(',', $fields))
            ->map(fn ($field) => trim($field, " '"))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Convert selected field array to the persisted string format.
     */
    protected function stringifyFields(?array $fields): ?string
    {
        if (empty($fields)) {
            return null;
        }

        $items = collect($fields)
            ->map(fn ($field) => trim((string) $field))
            ->filter()
            ->unique()
            ->values()
            ->map(fn ($field) => "'{$field}'")
            ->implode(',');

        return $items !== '' ? $items : null;
    }

}
