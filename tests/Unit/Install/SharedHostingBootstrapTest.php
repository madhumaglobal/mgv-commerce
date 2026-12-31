<?php

namespace Tests\Unit\Install;

use App\Core\Install\SharedHostingBootstrap;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class SharedHostingBootstrapTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/mgv-shared-hosting-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/vendor', 0775, true);
        mkdir($this->root.'/public', 0775, true);
        file_put_contents($this->root.'/vendor/autoload.php', "<?php\n");
        file_put_contents($this->root.'/public/index.php', "<?php\n");
        file_put_contents($this->root.'/.env.example', "APP_NAME=\"MGV Commerce\"\nAPP_KEY=\n");
    }

    protected function tearDown(): void
    {
        $this->deleteTree($this->root);

        parent::tearDown();
    }

    public function test_prepare_creates_env_and_application_key_for_a_fresh_upload(): void
    {
        $result = SharedHostingBootstrap::prepare($this->root);

        $this->assertSame(true, $result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertFileExists($this->root.'/.env');
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:[A-Za-z0-9+\/=]+$/m', (string) file_get_contents($this->root.'/.env'));
        $this->assertDirectoryExists($this->root.'/storage/logs');
        $this->assertDirectoryExists($this->root.'/bootstrap/cache');
        $this->assertDirectoryExists($this->root.'/public/uploads');
    }

    public function test_prepare_keeps_an_existing_application_key(): void
    {
        file_put_contents($this->root.'/.env', "APP_KEY=base64:existing-key-value\n");

        $result = SharedHostingBootstrap::prepare($this->root);

        $this->assertSame(true, $result['ok']);
        $this->assertSame("APP_KEY=base64:existing-key-value\n", (string) file_get_contents($this->root.'/.env'));
    }

    public function test_prepare_fails_when_the_vendor_folder_is_missing(): void
    {
        unlink($this->root.'/vendor/autoload.php');

        $result = SharedHostingBootstrap::prepare($this->root);

        $this->assertSame(false, $result['ok']);
        $this->assertSame(503, $result['status']);
        $this->assertStringContainsString('vendor', $result['message']);
        $this->assertFileDoesNotExist($this->root.'/.env');
    }

    public function test_prepare_fails_when_the_environment_template_is_missing(): void
    {
        unlink($this->root.'/.env.example');

        $result = SharedHostingBootstrap::prepare($this->root);

        $this->assertSame(false, $result['ok']);
        $this->assertSame(503, $result['status']);
        $this->assertStringContainsString('.env.example', $result['message']);
    }

    private function deleteTree(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($path);
    }
}
