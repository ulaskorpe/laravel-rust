<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\HttpResponses;
 
use App\Models\User;
use App\Models\Permission;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Str;
// use Illuminate\Support\Facades\Session;
  use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Log;
use App\Models\Counter;
use App\Models\Type as Type;
use Illuminate\Support\Facades\Session;
class DashboardController extends Controller
{

    public function __construct()
    {
         $this->middleware('checkAdmin');
     
    }

    public function index( Request $request, $type= 'menu_item' ){
 
        
      $dailyData = Counter::selectRaw('date, COUNT(DISTINCT ip_address) as unique_ips, SUM(count) as total_visits')
      ->groupBy('date')
      ->orderBy('date');

      // Customer ve website filtresi
      if(Session::get('customer_id')){
        $dailyData->where('customer_id', Session::get('customer_id'));
      }

      if(Session::get('website_id')){
        $dailyData->where('website_id', Session::get('website_id'));
      }

      // Country filtresi - request'ten al
      if($request->has('country') && $request->country){
        $dailyData->where('country', $request->country);
      }

      // Tarih aralığı filtresi - start ve end parametreleri
      if($request->has('start') && $request->start){
        $dailyData->where('date', '>=', $request->start);
      }

      if($request->has('end') && $request->end){
        $dailyData->where('date', '<=', $request->end);
      }

      $dailyData = $dailyData->get();
 
      // Country data için de aynı filtreleri uygula
      $countryData = Counter::selectRaw('country, SUM(count) as total_visits');

      // Customer ve website filtresi
      if(Session::get('customer_id')){
        $countryData->where('customer_id', Session::get('customer_id'));
      }

      if(Session::get('website_id')){
        $countryData->where('website_id', Session::get('website_id'));
      }

      // Country filtresi - request'ten al
      if($request->has('country') && $request->country){
        $countryData->where('country', $request->country);
      }

      // Tarih aralığı filtresi - start ve end parametreleri
      if($request->has('start') && $request->start){
        $countryData->where('date', '>=', $request->start);
      }

      if($request->has('end') && $request->end){
        $countryData->where('date', '<=', $request->end);
      }

      $countryData = $countryData->groupBy('country')
      ->orderByDesc('total_visits')
      ->get();
 
      $type = Type::where('slug','=',$type)->first();
      if(empty($type)){
          $type = Type::where('slug','=','top_banner')->first();
      }

      // Filtreleme için mevcut değerleri al
      $selectedCountry = $request->country ?? '';
      $selectedStart = $request->start ?? '';
      $selectedEnd = $request->end ?? '';

      // Ülke listesini al (filtreleme için)
      $countries = Counter::select('country')
          ->distinct()
          ->whereNotNull('country')
          ->where('country', '!=', '')
          ->orderBy('country')
          ->pluck('country');

      return view('admin_panel.index',[
          'type'=>$type, 
          'dailyData' => $dailyData,
          'countryData' => $countryData, 
          'selectedLink'=>'dashboard',
          'countries' => $countries,
          'selectedCountry' => $selectedCountry,
          'selectedStart' => $selectedStart,
          'selectedEnd' => $selectedEnd
      ]);
     }
}
