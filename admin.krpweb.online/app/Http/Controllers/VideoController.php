<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * IMAGE_SERVER üzerinde video API (şimdilik simülasyon).
 * Admin panel gönderici; gerçek depolama sonradan eklenebilir.
 */
class VideoController extends Controller
{
    /**
     * FLV (veya video) yükleme — simülasyon: dosya doğrulanır, sabit JSON döner.
     * POST /api/video-upload
     */
    public function upload(Request $request)
    {
        $token = $request->header('x-api-token');
        if (is_array($token)) {
            $token = $token[0] ?? '';
        }
        $expected = env('IMAGE_SERVER_TOKEN');
        if (! $token || $token !== $expected) {
            return response()->json(['success' => false, 'error' => 'x-api-token not ready or invalid'], 401);
        }

        $file = null;
        $allFiles = $request->allFiles();
        if (isset($allFiles['file'])) {
            $f = $allFiles['file'];
            $file = is_array($f) ? ($f[0] ?? null) : $f;
        }
        if (! $file && isset($allFiles['files'])) {
            $f = $allFiles['files'];
            $file = is_array($f) ? ($f[0] ?? null) : $f;
        }
        if (! $file || ! $file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Dosya bulunamadı'], 400);
        }

        $postId = (int) $request->input('post_id', 0);
        $simId = 800000000 + ($postId % 100000) * 1000 + random_int(0, 999);

        return response()->json([
            'success' => true,
            'message' => 'Video simülasyon: dosya kabul edildi (kalıcı kayıt yok).',
            'uploaded' => [[
                'id' => $simId,
                'name' => $file->getClientOriginalName(),
                'path' => 'public/simulation/video_'.$simId.'.flv',
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]],
        ], 200);
    }

    /**
     * Simülasyon: video kaydı silindi kabul edilir.
     * DELETE /api/delete-video/{id}
     */
    public function delete(Request $request, int|string $id)
    {
        $token = $request->header('x-api-token');
        if (is_array($token)) {
            $token = $token[0] ?? '';
        }
        if (! $token || $token !== env('IMAGE_SERVER_TOKEN')) {
            return response()->json(['success' => false, 'error' => 'x-api-token not ready or invalid'], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Video simülasyon: silindi.',
            'id' => $id,
        ], 200);
    }

    /**
     * Simülasyon: video dosyası meta bilgisi.
     * GET /api/get-video-file/{id}
     */
    public function getFile(Request $request, int|string $id)
    {
        $token = $request->header('x-api-token');
        if (is_array($token)) {
            $token = $token[0] ?? '';
        }
        if (! $token || $token !== env('IMAGE_SERVER_TOKEN')) {
            return response()->json(['success' => false, 'error' => 'x-api-token not ready or invalid'], 401);
        }

        return response()->json([
            'success' => true,
            'simulation' => true,
            'id' => $id,
            'path' => 'public/simulation/video_'.$id.'.flv',
        ], 200);
    }
}
