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
            // Refresh only our generated placeholders, never real uploads.
            Garment::query()
                ->where('image_path', 'like', 'garments/seed-%')
                ->get()
                ->each(function (Garment $garment) {
                    Disks::publicDisk()->put(
                        $garment->image_path,
                        $this->render($garment->title, $garment->category->value),
                        ['visibility' => 'public'],
                    );
                });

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

            Disks::publicDisk()->put($path, $this->render($title, $category), ['visibility' => 'public']);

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

    private function render(string $title, string $category): string
    {
        $width = 600;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        [$from, $to] = match ($category) {
            'outerwear' => [[91, 33, 232], [46, 26, 107]],
            'dress' => [[225, 77, 77], [122, 18, 68]],
            'bottom' => [[27, 23, 53], [91, 33, 232]],
            'top' => [[207, 196, 246], [109, 59, 245]],
            'shoes' => [[230, 195, 74], [176, 103, 20]],
            default => [[241, 237, 253], [207, 196, 246]],
        };

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $color = intval(imagecolorallocate(
                $image,
                (int) ($from[0] + ($to[0] - $from[0]) * $ratio),
                (int) ($from[1] + ($to[1] - $from[1]) * $ratio),
                (int) ($from[2] + ($to[2] - $from[2]) * $ratio),
            ));
            imageline($image, 0, $y, $width, $y, $color);
        }

        $light = intval(imagecolorallocate($image, 255, 255, 255));
        $soft = intval(imagecolorallocate($image, 255, 255, 255));

        $this->silhouette($image, $category, $light);

        imagestring($image, 5, 36, 40, 'STYLE CIRCLE', $soft);
        imagestring($image, 4, 36, 66, Str::upper($category), $soft);
        imagestring($image, 5, 36, $height - 64, Str::limit($title, 42), $light);

        ob_start();
        imagejpeg($image, null, 88);
        $bytes = (string) ob_get_clean();

        imagedestroy($image);

        return $bytes;
    }

    private function silhouette(\GdImage $image, string $category, int $color): void
    {
        imagesetthickness($image, 5);

        match ($category) {
            'top' => imagepolygon($image, [190, 250, 260, 210, 300, 260, 420, 260, 460, 210, 530, 250, 500, 420, 470, 620, 230, 620, 200, 420], $color),
            'dress' => imagepolygon($image, [250, 220, 300, 250, 400, 250, 450, 220, 500, 300, 550, 620, 150, 620, 200, 300], $color),
            'bottom' => imagepolygon($image, [230, 240, 370, 240, 355, 620, 300, 620, 300, 400, 285, 620, 230, 620], $color),
            'outerwear' => imagepolygon($image, [200, 230, 270, 200, 330, 250, 400, 250, 460, 200, 530, 230, 560, 620, 160, 620], $color),
            'shoes' => imagefilledellipse($image, 280, 600, 260, 80, $color),
            default => imageellipse($image, 300, 450, 220, 220, $color),
        };
    }
}
