<?php

namespace Tests\Unit\Install;

use App\Core\Install\ExtensionsChecker;
use App\Core\Install\PermissionsChecker;
use App\Core\Install\RequirementsChecker;
use Tests\TestCase;

class RequirementsCheckerTest extends TestCase
{
    public function test_server_requirements_include_php_version_result(): void
    {
        $report = $this->app->make(RequirementsChecker::class)->check();

        $this->assertArrayHasKey('passed', $report);
        $this->assertNotEmpty($report['checks']);

        $php = collect($report['checks'])->firstWhere('name', 'PHP version');

        $this->assertNotNull($php);
        $this->assertTrue($php['passed']);
        $this->assertTrue(version_compare(PHP_VERSION, '8.3.0', '>='));
    }

    public function test_extension_checker_requires_core_extensions(): void
    {
        $report = $this->app->make(ExtensionsChecker::class)->check();

        $this->assertTrue($report['passed']);

        $names = collect($report['checks'])->pluck('name');

        $this->assertTrue($names->contains('mbstring'));
        $this->assertTrue($names->contains('openssl'));
        $this->assertTrue($names->contains('zip'));
    }

    public function test_permissions_checker_validates_storage_paths(): void
    {
        $report = $this->app->make(PermissionsChecker::class)->check();

        $this->assertTrue($report['passed']);

        $storage = collect($report['checks'])->firstWhere('path', 'storage');

        $this->assertNotNull($storage);
        $this->assertTrue($storage['passed']);
    }
}
