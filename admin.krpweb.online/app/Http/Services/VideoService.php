<?php

namespace App\Http\Services;

use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg;
use FFMpeg\Format\Video\X264;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class VideoService
{
    protected $ffmpeg;

    public function __construct()
    {
        $this->ffmpeg = FFMpeg::create([
            'ffmpeg.binaries' => base_path('bin/ffmpeg'),
            'ffprobe.binaries' => base_path('bin/ffprobe'),
            'timeout' => 3600,
        ]);
    }

    public function open(string $path)
    {
        return $this->ffmpeg->open($path);
    }

    /**
     * Yüklenen dosyayı FLV (H.264 + AAC) ve JPG küçük resim olarak storage/app/public altına yazar (geçici; sonra IMAGE_SERVER'a gönderilir).
     *
     * @return array{flv_relative: string, thumb_relative: string} public disk göreli yollar
     */
    public function convertUploadToFlvAndThumbnail(UploadedFile $file, int $postId, ?float $thumbAtSecond = null): array
    {
        $thumbAtSecond = $thumbAtSecond ?? (float) config('video.thumb_at_second', 1.0);
        $allowed = config('video.allowed_extensions', ['mp4', 'mov']);
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: ''));
        if ($ext === '') {
            $ext = strtolower((string) ($file->extension() ?: ''));
        }
        if (! in_array($ext, $allowed, true)) {
            throw new RuntimeException('Desteklenmeyen video uzantısı.');
        }

        $inputPath = $file->getRealPath();
        if (! $inputPath || ! is_readable($inputPath)) {
            throw new RuntimeException('Yükleme dosyası okunamadı.');
        }

        $baseDir = 'videos/posts/'.$postId;
        Storage::disk('public')->makeDirectory($baseDir);

        $token = Str::uuid()->toString();
        $flvRelative = $baseDir.'/'.$token.'.flv';
        $thumbRelative = $baseDir.'/'.$token.'_thumb.jpg';

        $publicRoot = storage_path('app/public');
        $flvAbsolute = $publicRoot.'/'.$flvRelative;
        $thumbAbsolute = $publicRoot.'/'.$thumbRelative;

        $parentDir = dirname($flvAbsolute);
        if (! is_dir($parentDir)) {
            mkdir($parentDir, 0755, true);
        }

        // Çıktı .flv uzantısı ile FLV mux kullanılır (H.264 + AAC)
        $format = (new X264('aac'))
            ->setKiloBitrate((int) config('video.video_kilobitrate', 1000))
            ->setAudioKiloBitrate((int) config('video.audio_kilobitrate', 128))
            ->setPasses(1);

        $this->ffmpeg->open($inputPath)->save($format, $flvAbsolute);

        if (! is_file($flvAbsolute) || filesize($flvAbsolute) === 0) {
            throw new RuntimeException('FLV dosyası oluşturulamadı.');
        }

        // Küçük resim kaynak dosyadan (orijinal zaman damgası)
        $this->ffmpeg->open($inputPath)
            ->frame(TimeCode::fromSeconds(max(0.0, $thumbAtSecond)))
            ->save($thumbAbsolute);

        if (! is_file($thumbAbsolute) || filesize($thumbAbsolute) === 0) {
            @unlink($flvAbsolute);
            throw new RuntimeException('Önizleme görseli oluşturulamadı.');
        }

        return [
            'flv_relative' => $flvRelative,
            'thumb_relative' => $thumbRelative,
        ];
    }
}
