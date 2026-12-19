<?php

namespace App\Actions\Garments;

use App\DTOs\Garments\CreateGarmentData;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Services\Images\ImageNormalizer;
use App\Support\Disks;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class CreateGarment
{
    private const MAX_BYTES = 4 * 1024 * 1024;

    public function __construct(private readonly ImageNormalizer $images) {}

    public function handle(CreateGarmentData $data, ?UploadedFile $file): Garment
    {
        if ($file instanceof UploadedFile) {
            $source = 'upload';
            $binary = $this->images->toJpeg($file->getRealPath());
        } else {
            if ($data->productUrl === null) {
                throw new ApiException('INVALID_IMAGE_URL', 'A garment image is required.', 422);
            }

            $source = 'url';
            $binary = $this->download($data->productUrl);
        }

        $path = 'garments/'.Str::ulid().'.jpg';
        Disks::publicDisk()->put($path, $binary, ['visibility' => 'public']);

        return Garment::create([
            'source' => $source,
            'merchant' => $data->merchant,
            'product_url' => $data->productUrl,
            'title' => $data->title,
            'category' => $data->category,
            'price_minor' => $data->priceMinor,
            'currency' => $data->currency,
            'image_path' => $path,
            'image_sha256' => hash('sha256', $binary),
            'vto_supported' => true,
        ]);
    }

    private function download(string $url): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if ($scheme !== 'https' || ! is_string($host) || $host === '') {
            throw new ApiException('INVALID_IMAGE_URL', 'Garment images must be fetched over HTTPS.', 422);
        }

        $ip = gethostbyname($host);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new ApiException('INVALID_IMAGE_URL', 'That image host is not allowed.', 422);
        }

        $response = Http::timeout(15)->get($url);

        if ($response->failed()) {
            throw new ApiException('IMAGE_DOWNLOAD_FAILED', 'The garment image could not be downloaded.', 422);
        }

        $contentType = $response->header('Content-Type');

        if (! str_starts_with($contentType, 'image/')) {
            throw new ApiException('UNSUPPORTED_IMAGE', 'The URL did not return an image.', 422);
        }

        if (strlen($response->body()) > self::MAX_BYTES) {
            throw new ApiException('IMAGE_TOO_LARGE', 'Garment images must be 4 MB or smaller.', 413);
        }

        return $this->images->toJpegBytes($response->body());
    }
}
