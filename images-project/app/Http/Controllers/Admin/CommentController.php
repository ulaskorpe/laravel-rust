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
    public function index()
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Session'dan customer_id ve website_id'yi al
        $sessionCustomerId = Session::get('customer_id');
        $sessionWebsiteId = Session::get('website_id');

        // Sudo ise tüm yorumları, değilse sadece kendi customer_id'sine ait yorumları getir
        // Tüm yorumları getir (parent_id>0 olanlar da dahil)
        $query = Comment::with(['customer', 'website', 'post', 'parent'])
            ->orderBy('created_at', 'desc');

        // Sudo olmayan kullanıcılar için customer_id filtresi
        if (!$isSudo) {
            if ($adminUser->customer_id) {
                $query->where('customer_id', $adminUser->customer_id);
            }
        } else {
            // Sudo ise session'dan gelen değerlere göre filtrele
            if ($sessionCustomerId) {
                $query->where('customer_id', $sessionCustomerId);
            }
            
            if ($sessionWebsiteId) {
                $query->where('website_id', $sessionWebsiteId);
            }
        }

        $comments = $query->get();

        return view('admin_panel.comments.index', [
            'comments' => $comments,
            'selectedLink' => 'comments'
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

        // Sudo değilse sadece kendi customer_id'sine ait yorumları işleyebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return redirect()->route('comments.index')
                ->with('error', 'Bu yorumu işleme yetkiniz yok.');
        }

        $comment->approved = !$comment->approved;
        $comment->save();

        return redirect()->route('comments.index')
            ->with('success', $comment->approved ? 'Yorum onaylandı.' : 'Yorum onayı kaldırıldı.');
    }

    /**
     * Yorum silme
     */
    public function destroy($id)
    {
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        $comment = Comment::findOrFail($id);

        // Sudo değilse sadece kendi customer_id'sine ait yorumları silebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return redirect()->route('comments.index')
                ->with('error', 'Bu yorumu silme yetkiniz yok.');
        }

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

        // Sudo değilse sadece kendi customer_id'sine ait yorumları görebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu yorumu görüntüleme yetkiniz yok.'
            ], 403);
        }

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

        // Sudo değilse sadece kendi customer_id'sine ait yorumları güncelleyebilir
        if (!$isSudo && $adminUser->customer_id && $comment->customer_id != $adminUser->customer_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu yorumu güncelleme yetkiniz yok.'
            ], 403);
        }

        $request->validate([
            'comment' => 'required|string',
            'approved' => 'boolean'
        ]);

        $comment->comment = $request->input('comment');
        if ($request->has('approved')) {
            $comment->approved = $request->input('approved');
        }
        $comment->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Yorum başarıyla güncellendi.'
        ]);
    }
}

