<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
class KeywordController extends Controller
{
    /**
     * Display a listing of keywords.
     */
    public function index()
    {
        $keywords = Keyword::orderBy('name')->get();
        return view('admin_panel.keywords', compact('keywords'));
    }

    /**
     * Store a newly created keyword.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $customerId = $request->get('customer_id', 0);

        // Eğer keyword zaten varsa onu döndür, yoksa yenisini oluştur
        // customer_id ile birlikte kontrol et
        $keyword = Keyword::firstOrCreate(
            [
                'name' => trim($request->name),
                'customer_id' => $customerId
            ],
            [
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'customer_id' => $customerId
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $keyword->wasRecentlyCreated ? 'Keyword başarıyla eklendi.' : 'Keyword zaten mevcut.',
            'keyword' => $keyword
        ]);
    }

    /**
     * Remove the specified keyword.
     */
    public function destroy($id)
    {
        try {
            $keyword = Keyword::findOrFail($id);
            DB::table('keywordables')->where('keyword_id', $keyword->id)->delete();
            $keyword->delete();
            
            return redirect()->route('keywords')->with('success', 'Keyword başarıyla silindi.');
        } catch (\Exception $e) {
            return redirect()->route('keywords')->with('error', 'Keyword silinirken bir hata oluştu.');
        }
    }

    /**
     * Autocomplete search for keywords.
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $customerId = $request->get('customer_id', 0);
        
        $keywordsQuery = Keyword::where('name', 'LIKE', "%{$query}%");
        
        // customer_id filtresi ekle
        if ($customerId > 0) {
            $keywordsQuery->where('customer_id', $customerId);
        }
        
        $keywords = $keywordsQuery->orderBy('name')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json($keywords);
    }
}
