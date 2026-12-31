<?php

namespace Tests\Feature\Install;

use App\Core\Install\InstallationLock;
use App\Core\Install\Installer;
use App\Core\Install\InstallException;
use App\Models\User;
use Tests\TestCase;

class InstallerFlowTest extends TestCase
{
    protected bool $withInstallationLock = false;

    public function test_database_test_response_never_exposes_credentials(): void
    {
        $this->advanceToDatabaseStep();

        $this->post('/install/database', [
            'connection' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '1',
            'database' => 'does_not_exist_mgv',
            'username' => 'secret-user',
            'password' => 'super-secret-password',
        ])->assertRedirect(route('install.database-test'));

        $response = $this->postJson('/install/database-test');

        $response->assertStatus(422)
            ->assertJsonStructure(['ok', 'message']);

        $content = (string) $response->getContent();

        $this->assertStringNotContainsString('super-secret-password', $content);
        $this->assertStringNotContainsString('secret-user', $content);
        $this->assertArrayNotHasKey('password', $response->json());
        $this->assertArrayNotHasKey('username', $response->json());
        $this->assertFalse($response->json('ok'));
    }

    public function test_complete_installation_flow_with_sqlite(): void
    {
        $sqlite = storage_path('framework/testing/mgv-install-'.uniqid('', true).'.sqlite');

        $this->advanceToDatabaseStep();

        $this->post('/install/database', [
            'connection' => 'sqlite',
            'database' => $sqlite,
        ])->assertRedirect(route('install.database-test'));

        $this->post('/install/database-test')
            ->assertRedirect(route('install.migrate'));

        $this->post('/install/migrate')
            ->assertRedirect(route('install.store'));

        $this->post('/install/store', [
            'name' => 'Demo Store',
            'email' => 'store@example.com',
            'currency' => 'USD',
            'locale' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
        ])->assertRedirect(route('install.admin'));

        $this->post('/install/admin', [
            'name' => 'Store Owner',
            'email' => 'owner@example.com',
            'password' => 'secure-password-123',
            'password_confirmation' => 'secure-password-123',
        ])->assertRedirect(route('install.application'));

        $admin = User::query()->where('email', 'owner@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($admin->email_verified_at);

        $this->post('/install/application', [
            'app_name' => 'MGV Commerce',
            'app_url' => 'http://localhost',
            'debug' => '0',
        ])->assertRedirect(route('install.complete'));

        $this->assertMatchesRegularExpression(
            '/^SESSION_SECURE_COOKIE=false$/m',
            (string) file_get_contents($this->testingEnvPath),
        );

        $this->post('/install/complete')
            ->assertRedirect('/');

        $this->assertTrue($this->app->make(InstallationLock::class)->installed());
        $this->assertTrue(User::query()->where('email', 'owner@example.com')->exists());

        $this->post('/admin/login', [
            'email' => 'owner@example.com',
            'password' => 'secure-password-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk();

        $this->get('/install')->assertRedirect('/');

        if (file_exists($sqlite)) {
            @unlink($sqlite);
        }
    }

    public function test_installer_rejects_completion_when_steps_incomplete(): void
    {
        $this->expectException(InstallException::class);

        $this->app->make(Installer::class)->complete();
    }

    public function test_public_state_snapshot_redacts_database_secrets(): void
    {
        $this->advanceToDatabaseStep();

        $this->post('/install/database', [
            'connection' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'mgv',
            'username' => 'secret-user',
            'password' => 'super-secret-password',
        ])->assertRedirect(route('install.database-test'));

        $response = $this->get('/install/database-test');

        $response->assertOk()
            ->assertDontSee('super-secret-password')
            ->assertDontSee('secret-user')
            ->assertSee('•••• (set)');
    }

    private function advanceToDatabaseStep(): void
    {
        $this->post('/install/welcome', ['accepted' => '1'])
            ->assertRedirect(route('install.requirements'));

        $this->post('/install/requirements')
            ->assertRedirect(route('install.extensions'));

        $this->post('/install/extensions')
            ->assertRedirect(route('install.permissions'));

        $this->post('/install/permissions')
            ->assertRedirect(route('install.database'));
    }
}
