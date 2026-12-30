<?php

namespace Tests\Feature\Extensions;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Enums\ExtensionStatus;
use App\Core\Extensions\Exceptions\ExtensionException;
use App\Core\Extensions\Models\InstalledExtension;
use App\Core\Extensions\Services\ExtensionDiscovery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Mgv\HelloUtility\HelloGreeter;
use Tests\TestCase;

class ExtensionSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_hello_utility_is_discovered_and_trusted_when_composer_autoloaded(): void
    {
        $extensions = app(ExtensionManagerContract::class);
        $manifest = $extensions->find('mgv/hello-utility');

        $this->assertNotNull($manifest);
        $this->assertSame('utility', $manifest->type->value);
        $this->assertSame('Mgv\\HelloUtility\\HelloUtilityServiceProvider', $manifest->provider);

        $validation = $extensions->validate('mgv/hello-utility');
        $this->assertTrue($validation->trusted, implode('; ', $validation->errors));
        $this->assertTrue($validation->compatible, implode('; ', $validation->errors));
    }

    public function test_install_activate_registers_provider_and_extension_table(): void
    {
        $extensions = app(ExtensionManagerContract::class);

        $installed = $extensions->install('mgv/hello-utility');
        $this->assertSame(ExtensionStatus::Installed, $installed->status);
        $this->assertTrue(Schema::hasTable('ext_hello_messages'));

        $active = $extensions->activate('mgv/hello-utility');
        $this->assertSame(ExtensionStatus::Active, $active->status);
        $this->assertTrue($extensions->isActive('mgv/hello-utility'));
        $this->assertInstanceOf(HelloGreeter::class, app(HelloGreeter::class));
        $this->assertSame('Hello from MGV extensions', app(HelloGreeter::class)->greet());
    }

    public function test_deactivate_and_uninstall_lifecycle(): void
    {
        $extensions = app(ExtensionManagerContract::class);
        $extensions->activate('mgv/hello-utility');

        $extensions->deactivate('mgv/hello-utility');
        $this->assertFalse($extensions->isActive('mgv/hello-utility'));
        $this->assertSame(
            ExtensionStatus::Installed,
            InstalledExtension::query()->where('identifier', 'mgv/hello-utility')->firstOrFail()->status,
        );

        $extensions->uninstall('mgv/hello-utility');
        $this->assertNull(InstalledExtension::query()->where('identifier', 'mgv/hello-utility')->first());
    }

    public function test_duplicate_identifier_is_rejected_during_discovery(): void
    {
        $path = config('mgv.extensions.path');
        $dupDir = $path.'/other/hello-utility';
        @mkdir($dupDir, 0777, true);
        file_put_contents($dupDir.'/composer.json', json_encode([
            'name' => 'other/hello-utility',
            'type' => 'mgv-extension',
            'autoload' => ['psr-4' => ['Other\\Hello\\' => 'src/']],
        ], JSON_PRETTY_PRINT));
        file_put_contents($dupDir.'/extension.json', json_encode([
            'id' => 'mgv/hello-utility',
            'name' => 'Dup',
            'version' => '1.0.0',
            'type' => 'utility',
            'provider' => 'Mgv\\HelloUtility\\HelloUtilityServiceProvider',
            'requires' => ['mgv' => '^1.0', 'php' => '^8.3'],
        ], JSON_PRETTY_PRINT));

        try {
            app(ExtensionDiscovery::class)->flush();
            $this->expectException(ExtensionException::class);
            app(ExtensionManagerContract::class)->discover();
        } finally {
            @unlink($dupDir.'/extension.json');
            @unlink($dupDir.'/composer.json');
            @rmdir($dupDir);
            @rmdir(dirname($dupDir));
        }
    }

    public function test_admin_can_list_and_activate_with_permission(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $this->actingAs($admin, 'web')
            ->get(route('admin.extensions.index'))
            ->assertOk()
            ->assertSee('Hello Utility')
            ->assertSee('mgv/hello-utility');

        $this->actingAs($admin, 'web')
            ->post(route('admin.extensions.install'), ['identifier' => 'mgv/hello-utility'])
            ->assertRedirect(route('admin.extensions.index'));

        $this->actingAs($admin, 'web')
            ->post(route('admin.extensions.activate'), ['identifier' => 'mgv/hello-utility'])
            ->assertRedirect(route('admin.extensions.index'));

        $this->assertTrue(app(ExtensionManagerContract::class)->isActive('mgv/hello-utility'));
    }

    public function test_user_without_permission_cannot_manage_extensions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('order_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.extensions.index'))
            ->assertForbidden();
    }
}
