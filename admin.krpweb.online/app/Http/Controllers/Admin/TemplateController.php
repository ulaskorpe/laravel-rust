<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ContentController;
use App\Models\Type;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class TemplateController extends Controller
{
    private $contentController;

    public function __construct(ContentController $contentController)
    {
        $this->contentController = $contentController;
    }

    /**
     * Template listesi
     */
    public function index($lang = 'TR', $parent_id = 0)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        // ContentController'ın list metodunu çağır
        $type = Type::where('slug', 'templates')->first();
        
        if (!$type) {
            return redirect()->route('dashboard')->with('error', 'Template type bulunamadı.');
        }

        // ContentController'ın list metodunu çağır ve selectedLink'i 'templates' olarak set et
        $response = $this->contentController->list('templates', $lang, $parent_id);
        
        // View'e selectedLink'i ekle
        if ($response instanceof \Illuminate\View\View) {
            $response->with('selectedLink', 'templates');
        }
        
        return $response;
    }

    /**
     * Yeni template oluşturma formu
     */
    public function create($lang = 'TR', $parent_id = 0)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        // ContentController'ın create metodunu çağır
        $response = $this->contentController->create('templates', $lang, $parent_id);
        
        // View'e selectedLink'i ekle
        if ($response instanceof \Illuminate\View\View) {
            $response->with('selectedLink', 'templates');
        }
        
        return $response;
    }

    /**
     * Template düzenleme formu
     */
    public function edit($id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        // ContentController'ın update metodunu çağır
        $response = $this->contentController->update($id);
        
        // View'e selectedLink'i ekle
        if ($response instanceof \Illuminate\View\View) {
            $response->with('selectedLink', 'templates');
        }
        
        return $response;
    }
}

