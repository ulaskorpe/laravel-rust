<?php

namespace App\Services;

class ImageThumbnail
{
    /**
     * Fit the image inside the box, keep its aspect ratio, and do not enlarge it.
     */
    public static function write(string $source, string $destination, int $maxWidth, int $maxHeight): bool
    {
        if ($maxWidth < 1 || $maxHeight < 1 || ! is_file($source)) {
            return false;
        }

        $info = @getimagesize($source);

        if ($info === false) {
            return false;
        }

        [$width, $height, $type] = $info;
        $image = self::open($source, $type);

        if ($image === false) {
            return false;
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1);
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($canvas === false) {
            imagedestroy($image);

            return false;
        }

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        $saved = self::save($canvas, $destination, $type);
        imagedestroy($image);
        imagedestroy($canvas);

        return $saved;
    }

    private static function open(string $source, int $type): \GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_GIF => @imagecreatefromgif($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
    }

    private static function save(\GdImage $image, string $destination, int $type): bool
    {
        return match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $destination, 85),
            IMAGETYPE_PNG => imagepng($image, $destination),
            IMAGETYPE_GIF => imagegif($image, $destination),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($image, $destination, 85) : false,
            default => false,
        };
    }
}
