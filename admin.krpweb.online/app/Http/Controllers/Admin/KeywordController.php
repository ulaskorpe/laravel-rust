<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Session;
class KeywordController extends Controller
{
    /**
     * Display a listing of keywords.
     */
    public function index(Request $request)
    {
        $customerId = Session::get('customer_id');
        $keywordsQuery = Keyword::where('customer_id', $customerId)->orderBy('name');

        // Onay bekleyen filtresi (pending=1) - sadece approved=0
        $pendingApproval = $request->has('pending') && $request->get('pending') == '1';
        if ($pendingApproval) {
            $keywordsQuery->where('approved', 0);
        }

        $keywords = $keywordsQuery->get();

        return view('admin_panel.keywords', [
            'keywords' => $keywords,
            'pendingApproval' => $pendingApproval,
            'selectedCustomerId' => $customerId,
            'selectedLink' => 'keywords',
        ]);
    }

    /**
     * Store a newly created keyword.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $customerId = (int) (Session::get('customer_id') ?: 0);
        if ($customerId <= 0) {
            return response()->json([
                'success' => false,
                'message' => __('menu.keyword_customer_required'),
            ], 422);
        }
        $name = trim($request->name);
        $slug = \Illuminate\Support\Str::slug($name);

        // Eğer keyword aynı customer için zaten varsa onu döndür, yoksa yenisini oluştur
        $keyword = Keyword::firstOrCreate(
            ['slug' => $slug, 'customer_id' => $customerId],
            ['name' => $name, 'approved' => 1]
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
            $keyword->delete();
            
            return redirect()->route('keywords.index')->with('success', __('menu.keyword_deleted'));
        } catch (\Exception $e) {
            return redirect()->route('keywords.index')->with('error', __('menu.keyword_delete_error'));
        }
    }

    /**
     * Keyword approved durumunu değiştir (1/0)
     */
    public function toggleApproved($id): JsonResponse
    {
        try {
            $keyword = Keyword::findOrFail($id);
            $sessionCustomerId = Session::get('customer_id');
            if ($keyword->customer_id != $sessionCustomerId) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('menu.keyword_no_permission'),
                    'data' => []
                ], 403);
            }

            // DEMO_MODE: güncelleme yapma, sadece ekranda değişecek değeri döndür
            if (env('DEMO_MODE')) {
                $displayApproved = $keyword->approved == 1 ? 0 : 1;
                return response()->json([
                    'status' => 'successfull',
                    'message' => __('menu.keyword_updated'),
                    'data' => ['keyword' => $keyword, 'approved' => $displayApproved]
                ], 200);
            }

            $keyword->approved = $keyword->approved == 1 ? 0 : 1;
            $keyword->save();

            return response()->json([
                'status' => 'successfull',
                'message' => __('menu.keyword_updated'),
                'data' => ['keyword' => $keyword, 'approved' => $keyword->approved]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('menu.keyword_update_error'),
                'data' => []
            ], 500);
        }
    }

    /**
     * Autocomplete search for keywords.
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        
        $keywords = Keyword::where('name', 'LIKE', "%{$query}%")
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json($keywords);
    }
}
