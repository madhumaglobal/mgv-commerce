<?php

namespace Tests\Feature\MgOne;

use App\Services\MgOne\UpdateDownloadReport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpdateDownloadReportTest extends TestCase
{
    public function test_download_is_not_reported_during_tests_by_default(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/downloads' => Http::response([
                'data' => ['ok' => true],
            ], 201),
        ]);

        $this->app->make(UpdateDownloadReport::class)->record('0.6.0');

        Http::assertNothingSent();
    }

    public function test_download_report_posts_the_store_and_release(): void
    {
        config([
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.phone_home_in_tests' => true,
            'app.url' => 'https://store.example',
        ]);
        File::put((string) config('mgone.installation_store_path'), json_encode([
            'installation_key' => 'mgi_live_key',
        ]));

        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/downloads' => Http::response([
                'data' => ['ok' => true],
            ], 201),
        ]);

        $this->app->make(UpdateDownloadReport::class)->record('0.6.0');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/downloads'
                && $request['product_version'] === '0.6.0'
                && $request['installation_key'] === 'mgi_live_key';
        });
    }

    public function test_failed_download_report_does_not_throw(): void
    {
        config([
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.phone_home_in_tests' => true,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/downloads' => Http::failedConnection(),
        ]);

        $this->app->make(UpdateDownloadReport::class)->record('0.6.0');

        Http::assertSentCount(1);
    }
}
