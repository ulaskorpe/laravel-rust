<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Traits\HttpResponses;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ServiceController extends Controller
{
    use HttpResponses;

    /**
     * Servis listesi
     */
    public function index()
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $services = Service::orderBy('id', 'desc')->get();
        
        return view('admin_panel.services.index', [
            'services' => $services,
            'selectedLink' => 'services'
        ]);
    }

    /**
     * Yeni servis oluşturma formu
     */
    public function create()
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        return view('admin_panel.services.create', [
            'selectedLink' => 'services'
        ]);
    }

    /**
     * Yeni servis kaydetme
     */
    public function store(Request $request)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'lang_data' => 'nullable|array',
            'lang_data.tr' => 'nullable|array',
            'lang_data.tr.name' => 'nullable|string|max:255',
            'lang_data.tr.description' => 'nullable|string',
            'lang_data.en' => 'nullable|array',
            'lang_data.en.name' => 'nullable|string|max:255',
            'lang_data.en.description' => 'nullable|string',
        ]);

        $imageName = null;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('files/services'), $imageName);
        }

        // lang_data oluştur - name ve description değerlerini tr ve en node'larına yaz
        $langData = [
            'tr' => [
                'name' => $request->name,
                'description' => $request->description,
            ],
            'en' => [
                'name' => $request->name,
                'description' => $request->description,
            ],
        ];

        Service::create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image' => $imageName,
            'lang_data' => $langData,
        ]);

        return redirect()->route('services.index')
            ->with('success', 'Servis başarıyla oluşturuldu');
    }

    /**
     * Servis düzenleme formu
     */
    public function edit($id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $service = Service::findOrFail($id);
        
        return view('admin_panel.services.update', [
            'service' => $service,
            'selectedLink' => 'services'
        ]);
    }

    /**
     * Servis güncelleme
     */
    public function update(Request $request, $id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'lang_data' => 'nullable|array',
            'lang_data.tr' => 'nullable|array',
            'lang_data.tr.name' => 'nullable|string|max:255',
            'lang_data.tr.description' => 'nullable|string',
            'lang_data.en' => 'nullable|array',
            'lang_data.en.name' => 'nullable|string|max:255',
            'lang_data.en.description' => 'nullable|string',
        ]);

        $service = Service::findOrFail($id);
        
        $imageName = $service->image;
        if ($request->hasFile('image')) {
            // Eski resmi sil
            if ($service->image && file_exists(public_path('files/services/' . $service->image))) {
                unlink(public_path('files/services/' . $service->image));
            }
            
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('files/services'), $imageName);
        }
        
        // lang_data güncelle - eğer gönderilmişse kullan, yoksa mevcut veriyi koru
        $langData = $service->lang_data ?? [
            'tr' => ['name' => '', 'description' => ''],
            'en' => ['name' => '', 'description' => ''],
        ];

        if ($request->has('lang_data')) {
            $langData = [
                'tr' => [
                    'name' => $request->input('lang_data.tr.name', $langData['tr']['name'] ?? ''),
                    'description' => $request->input('lang_data.tr.description', $langData['tr']['description'] ?? ''),
                ],
                'en' => [
                    'name' => $request->input('lang_data.en.name', $langData['en']['name'] ?? ''),
                    'description' => $request->input('lang_data.en.description', $langData['en']['description'] ?? ''),
                ],
            ];
        }

        $service->update([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image' => $imageName,
            'lang_data' => $langData,
        ]);

        return redirect()->route('services.index')
            ->with('success', 'Servis başarıyla güncellendi');
    }

    /**
     * Servis silme
     */
    public function destroy($id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $service = Service::findOrFail($id);
        
        // Resmi sil
        if ($service->image && file_exists(public_path('files/services/' . $service->image))) {
            unlink(public_path('files/services/' . $service->image));
        }
        
        $service->delete();

        return redirect()->route('services.index')
            ->with('success', 'Servis silindi');
    }
}

