<?php

namespace Tests\Feature\Core\Media;

use App\Core\Media\PublicUploads;
use App\Modules\Content\Models\Banner;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicUploadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_logo_and_banner_urls_use_uploads(): void
    {
        app(StoreSettingsContract::class)->update([
            'logo_path' => 'stores/logo/store-logo.png',
        ]);

        $banner = Banner::factory()->published()->create([
            'image_path' => 'content/banners/hero.webp',
            'title' => 'Uploads banner',
        ]);

        $this->assertSame(asset('uploads/stores/logo/store-logo.png'), app(StoreSettingsContract::class)->current()->toArray()['logo_url']);
        $this->assertSame(asset('uploads/content/banners/hero.webp'), $banner->imageUrl());

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee(asset('uploads/stores/logo/store-logo.png'), false)
            ->assertDontSee('/storage/stores/logo/store-logo.png', false);
    }

    public function test_legacy_public_media_is_copied_into_uploads(): void
    {
        $relative = 'content/banners/legacy-'.uniqid('', true).'.webp';
        $legacy = storage_path('app/public/'.$relative);
        $uploads = public_path('uploads/'.$relative);
        $marker = storage_path('app/mgv/public-uploads-relocated');
        $markerContents = is_file($marker) ? (string) file_get_contents($marker) : null;

        if (! is_dir(dirname($legacy))) {
            mkdir(dirname($legacy), 0775, true);
        }

        file_put_contents($legacy, 'legacy-banner');

        if (is_file($marker)) {
            unlink($marker);
        }

        PublicUploads::relocateLegacyMedia();

        $this->assertFileExists($uploads);
        $this->assertSame('legacy-banner', (string) file_get_contents($uploads));
        $this->assertFileExists($marker);

        @unlink($legacy);
        @unlink($uploads);

        if ($markerContents === null) {
            @unlink($marker);
        } else {
            file_put_contents($marker, $markerContents);
        }
    }
}
