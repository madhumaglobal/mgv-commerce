<?php

namespace Tests\Unit\Store;

use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Models\Store;
use App\Modules\Store\Services\StoreSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class StoreSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bootstraps_single_active_default_store(): void
    {
        /** @var StoreSettingsContract $settings */
        $settings = $this->app->make(StoreSettingsContract::class);

        $store = $settings->currentStore();

        $this->assertSame('default', $store->code);
        $this->assertTrue($store->is_active);
        $this->assertSame(1, Store::query()->count());
    }

    public function test_settings_are_cached_and_invalidated_on_update(): void
    {
        /** @var StoreSettingsService $settings */
        $settings = $this->app->make(StoreSettingsService::class);

        $first = $settings->current();
        $this->assertTrue(Cache::has(StoreSettingsService::CACHE_KEY));

        $settings->update(['name' => 'Updated Store Name']);

        $this->assertFalse(Cache::has(StoreSettingsService::CACHE_KEY));

        $second = $settings->current();
        $this->assertSame('Updated Store Name', $second->name);
        $this->assertNotSame($first->name, $second->name);
        $this->assertTrue(Cache::has(StoreSettingsService::CACHE_KEY));
    }

    public function test_settings_survive_a_serializing_cache_store(): void
    {
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        /** @var StoreSettingsService $settings */
        $settings = $this->app->make(StoreSettingsService::class);

        $first = $settings->current();
        $second = $settings->current();

        $this->assertNotSame($first, $second);
        $this->assertEquals($first, $second);
    }

    public function test_email_settings_are_encrypted_and_password_omitted_from_dto(): void
    {
        /** @var StoreSettingsContract $settings */
        $settings = $this->app->make(StoreSettingsContract::class);

        $settings->update([
            'email_settings' => [
                'mail_from_name' => 'MGV Mail',
                'mail_from_address' => 'orders@example.com',
                'mail_host' => 'smtp.example.com',
                'mail_port' => 587,
                'mail_username' => 'smtp-user',
                'mail_password' => 'super-secret',
                'mail_encryption' => 'tls',
            ],
        ]);

        $store = Store::query()->firstOrFail();
        $raw = $store->getAttributes()['email_settings'];
        $decoded = json_decode(Crypt::decryptString($raw), true);

        $this->assertNotEmpty($raw);
        $this->assertStringNotContainsString('super-secret', $raw);
        $this->assertSame('super-secret', $decoded['mail_password'] ?? null);

        $dto = $settings->current();
        $this->assertArrayNotHasKey('mail_password', $dto->email);
        $this->assertTrue($dto->email['mail_password_set'] ?? false);
        $this->assertSame('smtp.example.com', $dto->email['mail_host']);
    }

    public function test_v1_keeps_only_one_active_store(): void
    {
        /** @var StoreSettingsContract $settings */
        $settings = $this->app->make(StoreSettingsContract::class);
        $active = $settings->currentStore();

        $other = Store::query()->create([
            'code' => 'future-store',
            'is_active' => true,
            'name' => 'Future Store',
            'contact_email' => 'future@example.com',
            'country' => 'US',
            'currency' => 'USD',
            'currency_symbol' => '$',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'locale' => 'en',
        ]);

        $settings->update(['name' => $active->name.' (primary)']);

        $this->assertTrue($active->fresh()->is_active);
        $this->assertFalse($other->fresh()->is_active);
        $this->assertSame(1, Store::query()->active()->count());
    }
}
