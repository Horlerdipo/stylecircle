<?php

namespace Database\Seeders;

use App\Models\Garment;
use App\Support\Disks;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GarmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Garment::query()->exists()) {
            return;
        }

        $items = [
            ['Cropped denim jacket', 'outerwear', 'Lagos Denim Co', 45000],
            ['Silk slip dress', 'dress', 'Moorhouse', 72000],
            ['High-waist tailored trousers', 'bottom', 'Moorhouse', 38000],
            ['Ribbed tank', 'top', 'Studio Nine', 12000],
            ['Leather ankle boots', 'shoes', 'Abeo', 56000],
            ['Gold hoop earrings', 'accessory', 'Abeo', 9000],
        ];

        foreach ($items as $index => [$title, $category, $merchant, $price]) {
            $path = "garments/seed-{$index}.jpg";

            Disks::publicDisk()->put($path, $this->render($title), ['visibility' => 'public']);

            Garment::create([
                'source' => 'catalog',
                'merchant' => $merchant,
                'product_url' => null,
                'title' => $title,
                'category' => $category,
                'price_minor' => $price,
                'currency' => 'USD',
                'image_path' => $path,
                'image_sha256' => hash('sha256', 'seed-'.$index.'-'.Str::slug($title)),
                'vto_supported' => true,
            ]);
        }
    }

    private function render(string $title): string
    {
        $width = 600;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $shade = 225 - (int) (($y / $height) * 55);
            $color = intval(imagecolorallocate($image, $shade, $shade - 10, $shade - 20));
            imageline($image, 0, $y, $width, $y, $color);
        }

        $ink = intval(imagecolorallocate($image, 55, 55, 60));
        imagestring($image, 5, 40, 60, 'Style Circle catalog', $ink);
        imagestring($image, 4, 40, 100, Str::limit($title, 40), $ink);

        ob_start();
        imagejpeg($image, null, 85);
        $bytes = (string) ob_get_clean();

        imagedestroy($image);

        return $bytes;
    }
}
