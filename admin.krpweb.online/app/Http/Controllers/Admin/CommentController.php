<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CommentController extends Controller
{
    /**
     * Yorumlar listesi
     */

     private $submit_form = false;
    public function index(Request $request)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Her zaman login olmuş kullanıcının customer_id'sini kullan
        $customerId = $adminUser->customer_id;
        // Her zaman login olmuş kullanıcının customer_id'sine ait websites'lerin ilkini kullan
        $websiteId = null;
        if ($adminUser->customer) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        // Tüm yorumları getir (parent_id>0 olanlar da dahil)
        $query = Comment::with(['customer', 'website', 'post', 'parent'])
            ->where('customer_id', $customerId)
            ->orderBy('created_at', 'desc');

        if ($websiteId) {
            $query->where('website_id', $websiteId);
        }

        // Sadece onay bekleyenleri filtrele (pending=1)
        $filterPending = $request->boolean('pending');
        if ($filterPending) {
            $query->where('approved', false);
        }

        $comments = $query->get();

        // Onay bekleyen yorum sayısı (filtre uygulanmadan)
        $pendingCommentsCount = 0;
        if ($customerId) {
            $pendingQuery = Comment::where('customer_id', $customerId)->where('approved', false);
            if ($websiteId) {
                $pendingQuery->where('website_id', $websiteId);
            }
            $pendingCommentsCount = $pendingQuery->count();
        }

        return view('admin_panel.comments.index', [
            'comments' => $comments,
            'selectedLink' => 'comments',
            'pending_comments_count' => $pendingCommentsCount,
            'filter_pending' => $filterPending,
        ]);
    }

    /**
     * Yorum onaylama/onay kaldırma
     */
    public function toggleApproved($id)
    {
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        $comment = Comment::findOrFail($id);

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo değilse sadece kendi customer_id'sine ait yorumları işleyebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return redirect()->route('comments.index')
                ->with('error', 'Bu yorumu işleme yetkiniz yok.');
        }
        */

        if (!env('DEMO_MODE')) {
            $comment->approved = !$comment->approved;
            $comment->save();
        }
        $displayApproved = env('DEMO_MODE') ? !$comment->approved : $comment->approved;

        return redirect()->route('comments.index')
            ->with('success', $displayApproved ? 'Yorum onaylandı.' : 'Yorum onayı kaldırıldı.');
    }

    /**
     * Yorum silme
     */
    public function destroy($id)
    {
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        $comment = Comment::findOrFail($id);

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo değilse sadece kendi customer_id'sine ait yorumları silebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return redirect()->route('comments.index')
                ->with('error', 'Bu yorumu silme yetkiniz yok.');
        }
        */

        // Alt yorumları da sil
        $comment->replies()->delete();
        $comment->delete();

        return redirect()->route('comments.index')
            ->with('success', 'Yorum başarıyla silindi.');
    }

    /**
     * Yorum detaylarını getir (AJAX için)
     */
    public function show($id)
    {
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        $comment = Comment::with(['customer', 'website', 'post', 'parent'])->findOrFail($id);

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo değilse sadece kendi customer_id'sine ait yorumları görebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu yorumu görüntüleme yetkiniz yok.'
            ], 403);
        }
        */

        return response()->json([
            'status' => 'success',
            'comment' => [
                'id' => $comment->id,
                'name' => $comment->name,
                'email' => $comment->email,
                'comment' => $comment->comment,
                'approved' => $comment->approved,
                'parent_id' => $comment->parent_id,
                'parent_comment' => $comment->parent ? $comment->parent->comment : null,
                'customer' => $comment->customer ? $comment->customer->name : null,
                'website' => $comment->website ? $comment->website->domain : null,
                'post' => $comment->post ? $comment->post->title : null,
                'created_at' => $comment->created_at ? $comment->created_at->format('d.m.Y H:i') : null,
            ]
        ]);
    }

    /**
     * Yorum güncelleme
     */
    public function update(Request $request, $id)
    {
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        $comment = Comment::findOrFail($id);

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo değilse sadece kendi customer_id'sine ait yorumları güncelleyebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu yorumu güncelleme yetkiniz yok.'
            ], 403);
        }
        */

        $request->validate([
            'comment' => 'required|string',
            'approved' => 'boolean'
        ]);

        if (!env('DEMO_MODE')) {
            $comment->comment = $request->input('comment');
            if ($request->has('approved')) {
                $comment->approved = $request->input('approved');
            }
            $comment->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Yorum başarıyla güncellendi.'
        ]);
    }
}

