<?php

function generateSlug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return $text ?: 'item-' . time();
}

function createThumbnail($sourcePath, $destinationPath, $thumbWidth = 500, $thumbHeight = 700)
{
    if (!file_exists($sourcePath)) {
        return false;
    }

    if (!extension_loaded('gd')) {
        return false;
    }

    $destinationDir = dirname($destinationPath);
    if (!is_dir($destinationDir)) {
        if (!mkdir($destinationDir, 0777, true)) {
            return false;
        }
    }

    $imageInfo = getimagesize($sourcePath);
    if (!$imageInfo || empty($imageInfo['mime'])) {
        return false;
    }

    $mime = $imageInfo['mime'];
    $sourceImage = null;

    switch ($mime) {
        case 'image/jpeg':
            if (!function_exists('imagecreatefromjpeg')) {
                return false;
            }
            $sourceImage = @imagecreatefromjpeg($sourcePath);
            break;

        case 'image/png':
            if (!function_exists('imagecreatefrompng')) {
                return false;
            }
            $sourceImage = @imagecreatefrompng($sourcePath);
            break;

        case 'image/webp':
            if (!function_exists('imagecreatefromwebp')) {
                return false;
            }
            $sourceImage = @imagecreatefromwebp($sourcePath);
            break;

        default:
            return false;
    }

    if (!$sourceImage) {
        return false;
    }

    $sourceWidth = imagesx($sourceImage);
    $sourceHeight = imagesy($sourceImage);

    if ($sourceWidth <= 0 || $sourceHeight <= 0) {
        imagedestroy($sourceImage);
        return false;
    }

    $srcRatio = $sourceWidth / $sourceHeight;
    $thumbRatio = $thumbWidth / $thumbHeight;

    if ($srcRatio > $thumbRatio) {
        $resizeHeight = $thumbHeight;
        $resizeWidth = (int) ceil($thumbHeight * $srcRatio);
    } else {
        $resizeWidth = $thumbWidth;
        $resizeHeight = (int) ceil($thumbWidth / $srcRatio);
    }

    $tempImage = imagecreatetruecolor($resizeWidth, $resizeHeight);
    if (!$tempImage) {
        imagedestroy($sourceImage);
        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($tempImage, false);
        imagesavealpha($tempImage, true);
        $transparent = imagecolorallocatealpha($tempImage, 0, 0, 0, 127);
        imagefill($tempImage, 0, 0, $transparent);
    }

    $resampled = imagecopyresampled(
        $tempImage,
        $sourceImage,
        0,
        0,
        0,
        0,
        $resizeWidth,
        $resizeHeight,
        $sourceWidth,
        $sourceHeight
    );

    if (!$resampled) {
        imagedestroy($sourceImage);
        imagedestroy($tempImage);
        return false;
    }

    $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
    if (!$thumbImage) {
        imagedestroy($sourceImage);
        imagedestroy($tempImage);
        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($thumbImage, false);
        imagesavealpha($thumbImage, true);
        $transparent = imagecolorallocatealpha($thumbImage, 0, 0, 0, 127);
        imagefill($thumbImage, 0, 0, $transparent);
    }

    $cropX = (int) max(0, floor(($resizeWidth - $thumbWidth) / 2));
    $cropY = (int) max(0, floor(($resizeHeight - $thumbHeight) / 2));

    $cropped = imagecopy(
        $thumbImage,
        $tempImage,
        0,
        0,
        $cropX,
        $cropY,
        $thumbWidth,
        $thumbHeight
    );

    if (!$cropped) {
        imagedestroy($sourceImage);
        imagedestroy($tempImage);
        imagedestroy($thumbImage);
        return false;
    }

    $saved = false;

    switch ($mime) {
        case 'image/jpeg':
            $saved = imagejpeg($thumbImage, $destinationPath, 85);
            break;

        case 'image/png':
            $saved = imagepng($thumbImage, $destinationPath, 6);
            break;

        case 'image/webp':
            if (function_exists('imagewebp')) {
                $saved = imagewebp($thumbImage, $destinationPath, 85);
            }

            // Fallback: agar webp save fail ho jaye to jpeg try karo
            if (!$saved && function_exists('imagejpeg')) {
                $jpgDestination = preg_replace('/\.(webp)$/i', '.jpg', $destinationPath);
                $saved = imagejpeg($thumbImage, $jpgDestination, 85);

                if ($saved && file_exists($jpgDestination)) {
                    @unlink($destinationPath);
                    $destinationPath = $jpgDestination;
                }
            }
            break;
    }

    imagedestroy($sourceImage);
    imagedestroy($tempImage);
    imagedestroy($thumbImage);

    return $saved && file_exists($destinationPath);
}