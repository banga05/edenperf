<?php

namespace Tests\Feature;

use App\Support\Media;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResponsiveImageTest extends TestCase
{
    public function test_large_image_gets_smaller_webp_versions_and_dimensions(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(1600, 900);
        ob_start();
        imagejpeg($image);
        Storage::disk('public')->put('realisations/capture.jpg', ob_get_clean());

        $html = (string) Media::img('realisations/capture.jpg', '100vw', ['alt' => 'Capture', 'loading' => 'lazy']);

        $this->assertStringContainsString('width="1600" height="900"', $html);
        $this->assertStringContainsString('_tailles/480/realisations/capture.webp 480w', $html);
        $this->assertStringContainsString('_tailles/960/realisations/capture.webp 960w', $html);
        $this->assertStringContainsString('capture.jpg 1600w', $html);
        $this->assertStringContainsString('alt="Capture" loading="lazy"', $html);
        Storage::disk('public')->assertExists('_tailles/960/realisations/capture.webp');

        Media::delete('realisations/capture.jpg');
        Storage::disk('public')->assertMissing('_tailles/960/realisations/capture.webp');
    }

    public function test_small_or_missing_image_has_no_srcset(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(300, 200);
        ob_start();
        imagepng($image);
        Storage::disk('public')->put('logos/petit.png', ob_get_clean());

        $this->assertStringNotContainsString('srcset', (string) Media::img('logos/petit.png'));
        $this->assertStringContainsString('width="300" height="200"', (string) Media::img('logos/petit.png'));
        $this->assertSame('src="'.Storage::disk('public')->url('absente.jpg').'" alt=""', (string) Media::img('absente.jpg', '100vw', ['alt' => '']));
    }
}
