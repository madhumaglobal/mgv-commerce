<?php

namespace Tests\Feature\Install;

use App\Core\Install\InstallationLock;
use Tests\TestCase;

class InstallerAccessTest extends TestCase
{
    protected bool $withInstallationLock = false;

    public function test_installer_welcome_is_available_when_not_installed(): void
    {
        $this->assertFalse($this->app->make(InstallationLock::class)->installed());

        $this->get('/install')
            ->assertOk()
            ->assertSee('Welcome to MGV Commerce');
    }

    public function test_home_redirects_to_installer_when_not_installed(): void
    {
        $this->get('/')
            ->assertRedirect(route('install.welcome'));
    }

    public function test_installer_is_blocked_after_installation_lock_exists(): void
    {
        $this->app->make(InstallationLock::class)->create(['testing' => true]);

        $this->get('/install')
            ->assertRedirect('/');

        $this->post('/install/welcome')
            ->assertRedirect('/');
    }

    public function test_json_installer_access_returns_forbidden_when_installed(): void
    {
        $this->app->make(InstallationLock::class)->create(['testing' => true]);

        $this->getJson('/install')
            ->assertForbidden()
            ->assertJson([
                'message' => 'MGV Commerce is already installed.',
            ]);
    }

    public function test_cannot_skip_ahead_to_database_step(): void
    {
        $this->get('/install/database')
            ->assertRedirect(route('install.welcome'));
    }
}
