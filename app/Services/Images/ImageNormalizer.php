<?php

namespace App\Services\Images;

use App\Exceptions\ApiException;

final class ImageNormalizer
{
    public function toJpeg(string $absolutePath, int $maxDimension = 1600): string
    {
        $contents = @file_get_contents($absolutePath);

        if ($contents === false) {
            throw new ApiException('UNSUPPORTED_IMAGE', 'The image could not be read.', 422);
        }

        return $this->toJpegBytes($contents, $maxDimension);
    }

    public function toJpegBytes(string $bytes, int $maxDimension = 1600): string
    {
        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            throw new ApiException('UNSUPPORTED_IMAGE', 'Upload a JPEG or PNG image.', 422);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = intval(imagecolorallocate($canvas, 255, 255, 255));
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        imagejpeg($canvas, null, 85);
        $binary = (string) ob_get_clean();

        imagedestroy($canvas);

        return $binary;
    }
}
