<?php

namespace Tests\Unit\Themes;

use App\Core\Themes\ThemeCompatibilityValidator;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ThemeCompatibilityValidatorTest extends TestCase
{
    private string $themesPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->themesPath = storage_path('framework/testing/themes-'.uniqid('', true));
        File::ensureDirectoryExists($this->themesPath);
        config([
            'mgv.themes.path' => $this->themesPath,
            'mgv.themes.fallback' => 'default',
            'mgv.themes.required_views' => ['layouts.storefront'],
        ]);

        $this->writeTheme('default', [
            'id' => 'default',
            'name' => 'Default',
            'version' => '1.0.0',
            'author' => 'MGV',
            'description' => 'Fallback',
            'min_core_version' => '1.0.0',
            'required_views' => ['layouts.storefront'],
        ], [
            'views/layouts/storefront.blade.php' => '<html>fallback</html>',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->themesPath);
        parent::tearDown();
    }

    public function test_valid_theme_passes_compatibility_checks(): void
    {
        $this->writeTheme('valid-theme', [
            'id' => 'valid-theme',
            'name' => 'Valid Theme',
            'version' => '1.0.0',
            'author' => 'Acme',
            'description' => 'A valid theme',
            'min_core_version' => '1.0.0',
            'required_views' => ['layouts.storefront'],
        ], [
            'views/layouts/storefront.blade.php' => '<html></html>',
        ]);

        $result = $this->app->make(ThemeCompatibilityValidator::class)
            ->validate($this->themesPath.'/valid-theme', 'valid-theme');

        $this->assertTrue($result->compatible);
        $this->assertSame('valid-theme', $result->manifest?->id);
    }

    public function test_theme_with_forbidden_payment_logic_is_rejected(): void
    {
        $this->writeTheme('bad-theme', [
            'id' => 'bad-theme',
            'name' => 'Bad Theme',
            'version' => '1.0.0',
            'author' => 'Acme',
            'description' => 'Contains payment logic',
            'min_core_version' => '1.0.0',
        ], [
            'views/layouts/storefront.blade.php' => '<html></html>',
            'Helpers.php' => "<?php\nclass Helpers { public function run(PaymentGateway \$g) { return \$g->charge([]); } }\n",
        ]);

        $result = $this->app->make(ThemeCompatibilityValidator::class)
            ->validate($this->themesPath.'/bad-theme', 'bad-theme');

        $this->assertTrue($result->failed());
        $this->assertNotEmpty($result->errors);
    }

    public function test_mismatched_directory_and_id_is_rejected(): void
    {
        $this->writeTheme('folder-a', [
            'id' => 'folder-b',
            'name' => 'Mismatch',
            'version' => '1.0.0',
            'author' => 'Acme',
            'description' => 'Mismatch',
            'min_core_version' => '1.0.0',
        ], [
            'views/layouts/storefront.blade.php' => '<html></html>',
        ]);

        $result = $this->app->make(ThemeCompatibilityValidator::class)
            ->validate($this->themesPath.'/folder-a', 'folder-a');

        $this->assertTrue($result->failed());
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, string>  $files
     */
    private function writeTheme(string $id, array $manifest, array $files): void
    {
        $root = $this->themesPath.'/'.$id;
        File::ensureDirectoryExists($root.'/views');

        File::put($root.'/theme.json', json_encode($manifest, JSON_PRETTY_PRINT));

        foreach ($files as $relative => $contents) {
            $path = $root.'/'.$relative;
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $contents);
        }
    }
}
