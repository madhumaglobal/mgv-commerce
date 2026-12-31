<?php

namespace Tests\Feature\Admin;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Upgrade\ReleaseUpdater;
use App\Exceptions\UpdateException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpdatesInstallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.phone_home_in_tests' => true,
        ]);
    }

    public function test_guest_cannot_install_an_update(): void
    {
        $this->post(route('admin.updates.install'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_user_without_admin_access_cannot_install_an_update(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->post(route('admin.updates.install'))
            ->assertForbidden();
    }

    public function test_update_now_installs_the_release_from_the_notice(): void
    {
        Http::preventStrayRequests();
        $this->fakeAvailableRelease();

        $this->mock(ReleaseUpdater::class, function ($mock): void {
            $mock->shouldReceive('recoverIfNeeded')->andReturnNull();
            $mock->shouldReceive('install')->once()->with('0.7.0');
        });

        $this->actingAs($this->admin(), 'web')
            ->post(route('admin.updates.install'))
            ->assertRedirect(route('admin.updates.index'))
            ->assertSessionHas('status', 'MGV Commerce 0.7.0 is installed. A backup of the previous release was saved first.');
    }

    public function test_failed_install_shows_the_restore_message(): void
    {
        Http::preventStrayRequests();
        $this->fakeAvailableRelease();

        $this->mock(ReleaseUpdater::class, function ($mock): void {
            $mock->shouldReceive('recoverIfNeeded')->andReturnNull();
            $mock->shouldReceive('install')
                ->once()
                ->with('0.7.0')
                ->andThrow(new UpdateException('The update did not finish, so this store was restored to the previous release.'));
        });

        $this->actingAs($this->admin(), 'web')
            ->from(route('admin.updates.index'))
            ->post(route('admin.updates.install'))
            ->assertRedirect(route('admin.updates.index'))
            ->assertSessionHas('error', 'The update did not finish, so this store was restored to the previous release.');
    }

    public function test_install_does_nothing_when_the_store_is_current(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => [
                    'latest_version' => trim((string) file_get_contents(base_path('VERSION'))),
                ],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_test'],
            ], 201),
        ]);

        $this->mock(ReleaseUpdater::class, function ($mock): void {
            $mock->shouldReceive('recoverIfNeeded')->andReturnNull();
            $mock->shouldReceive('install')->never();
        });

        $this->actingAs($this->admin(), 'web')
            ->post(route('admin.updates.install'))
            ->assertRedirect(route('admin.updates.index'))
            ->assertSessionHas('error', 'There is no update to install.');
    }

    private function fakeAvailableRelease(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => [
                    'latest_version' => '0.7.0',
                    'latest_release' => [
                        'version' => '0.7.0',
                        'changelog' => 'Adds shipping labels.',
                    ],
                ],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_test'],
            ], 201),
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
