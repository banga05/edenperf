<?php

namespace Tests\Feature;

use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    public function test_large_image_is_resized_and_converted_to_webp(): void
    {
        Storage::fake('public');

        $path = Media::replace(UploadedFile::fake()->image('Devanture du resto.png', 4000, 3000), 'realisations');

        $this->assertStringStartsWith('realisations/devanture-du-resto-', $path);
        $this->assertStringEndsWith('.webp', $path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1920, 1440], [$width, $height]);
    }

    public function test_share_image_is_jpeg_with_its_own_size(): void
    {
        Storage::fake('public');

        $path = Media::replace(UploadedFile::fake()->image('partage.png', 3000, 1500), 'pages', null, 1200, 'jpg');

        $this->assertStringEndsWith('.jpg', $path);
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1200, 600, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
    }

    public function test_small_image_is_not_enlarged_and_old_file_is_removed(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('poles/ancienne.jpg', 'x');

        $path = Media::replace(UploadedFile::fake()->image('petite.jpg', 300, 200), 'poles', 'poles/ancienne.jpg');

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([300, 200], [$width, $height]);
        Storage::disk('public')->assertMissing('poles/ancienne.jpg');
    }

    public function test_unreadable_file_is_kept_as_is(): void
    {
        Storage::fake('public');

        $path = Media::replace(UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg'), 'pages');

        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith('.jpg', $path);
    }
}
