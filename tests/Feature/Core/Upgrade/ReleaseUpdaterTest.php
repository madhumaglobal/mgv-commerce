<?php

namespace Tests\Feature\Core\Upgrade;

use App\Core\Upgrade\ReleaseUpdater;
use App\Exceptions\UpdateException;
use FilesystemIterator;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ReleaseUpdaterTest extends TestCase
{
    private string $root;

    private ?Connection $connection = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/mgv-commerce-update-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0755, true);
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null) {
            DB::purge('updater_test');
            $this->connection = null;
        }

        $this->deleteTree($this->root);
        $this->app->forgetInstance(ReleaseUpdater::class);

        parent::tearDown();
    }

    public function test_install_keeps_settings_and_uploads_then_runs_migrations(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database("it's done; still one");
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'app/Old.php' => 'NEW',
            'app/New.php' => 'FRESH',
            '.env' => 'package-env',
            'public/uploads/evil.txt' => 'nope',
        ]);
        $migrated = false;

        $updater = $this->updater(
            static fn (string $version): string => $zip,
            function () use (&$migrated): void {
                $migrated = true;
                $this->connection?->update('update notes set body = ?', ['migrated']);
            },
        );

        $updater->install('1.2.0');

        $this->assertTrue($migrated);
        $this->assertSame('NEW', file_get_contents($this->root.'/app/Old.php'));
        $this->assertSame('FRESH', file_get_contents($this->root.'/app/New.php'));
        $this->assertSame("1.2.0\n", file_get_contents($this->root.'/VERSION'));
        $this->assertSame('secret', file_get_contents($this->root.'/.env'));
        $this->assertSame('keep', file_get_contents($this->root.'/public/uploads/keep.txt'));
        $this->assertFileDoesNotExist($this->root.'/public/uploads/evil.txt');
        $this->assertSame('migrated', $this->note());
        $this->assertFileDoesNotExist($this->root.'/storage/app/mgv/updates/pending.json');
        $this->assertFileDoesNotExist($this->root.'/storage/app/mgv/updates/package.zip');

        $backups = glob($this->root.'/storage/app/mgv/backups/release-1.2.0-*', GLOB_ONLYDIR);
        $this->assertNotFalse($backups);
        $this->assertCount(1, $backups);
        $this->assertSame('OLD', file_get_contents($backups[0].'/files/app/Old.php'));
        $backupSql = (string) file_get_contents($backups[0].'/database.sql');
        $this->assertStringContainsString('MGVBACKUP', $backupSql);
        $this->assertStringContainsString('still one', $backupSql);
    }

    public function test_install_writes_the_version_file_when_the_package_omits_it(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'config/mgv.php' => "<?php\n\nreturn [\n    'version' => env('MGV_VERSION', '1.2.0'),\n];\n",
            'app/Old.php' => 'NEW',
        ]);

        $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
        )->install('1.2.0');

        $this->assertSame('NEW', file_get_contents($this->root.'/app/Old.php'));
        $this->assertSame("1.2.0\n", file_get_contents($this->root.'/VERSION'));
    }

    public function test_install_keeps_path_package_symlinks_instead_of_copying_onto_them(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->writeFile('extensions/mgv/hello-utility/src/Hello.php', 'OLD');
        mkdir($this->root.'/vendor/mgv', 0755, true);
        symlink('../../extensions/mgv/hello-utility/', $this->root.'/vendor/mgv/hello-utility');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'extensions/mgv/hello-utility/src/Hello.php' => 'NEW',
        ], null, [
            'vendor/mgv/hello-utility' => '../../extensions/mgv/hello-utility/',
        ]);

        $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
        )->install('1.2.0');

        $this->assertTrue(is_link($this->root.'/vendor/mgv/hello-utility'));
        $this->assertSame('../../extensions/mgv/hello-utility/', readlink($this->root.'/vendor/mgv/hello-utility'));
        $this->assertSame('NEW', file_get_contents($this->root.'/extensions/mgv/hello-utility/src/Hello.php'));
        $this->assertSame('NEW', file_get_contents($this->root.'/vendor/mgv/hello-utility/src/Hello.php'));
    }

    public function test_install_replaces_an_extracted_symlink_file_with_a_real_link(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->writeFile('extensions/mgv/hello-utility/src/Hello.php', 'OLD');
        $this->writeFile('vendor/mgv/hello-utility', '../../extensions/mgv/hello-utility/');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'extensions/mgv/hello-utility/src/Hello.php' => 'NEW',
        ], null, [
            'vendor/mgv/hello-utility' => '../../extensions/mgv/hello-utility/',
        ]);

        $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
        )->install('1.2.0');

        $this->assertTrue(is_link($this->root.'/vendor/mgv/hello-utility'));
        $this->assertSame('NEW', file_get_contents($this->root.'/vendor/mgv/hello-utility/src/Hello.php'));
    }

    public function test_successful_install_reports_the_download(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'app/Old.php' => 'NEW',
        ]);
        $reported = null;

        $updater = $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
            static function (string $version) use (&$reported): void {
                $reported = $version;
            },
        );

        $updater->install('1.2.0');

        $this->assertSame('1.2.0', $reported);
        $this->assertSame('NEW', file_get_contents($this->root.'/app/Old.php'));
    }

    public function test_failed_download_is_not_reported(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $reported = false;

        $updater = $this->updater(
            static fn (): string => sys_get_temp_dir().'/missing-mgv-commerce-release.zip',
            static function (): void {},
            static function () use (&$reported): void {
                $reported = true;
            },
        );

        try {
            $updater->install('1.2.0');
            $this->fail('A missing package should have stopped the install.');
        } catch (UpdateException $exception) {
            $this->assertStringContainsString('could not be downloaded', $exception->getMessage());
        }

        $this->assertFalse($reported);
        $this->assertSame('OLD', file_get_contents($this->root.'/app/Old.php'));
    }

    public function test_failed_download_report_does_not_stop_the_install(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'app/Old.php' => 'NEW',
        ]);

        $updater = $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
            static function (): void {
                throw new RuntimeException('Madhuma Global is unreachable');
            },
        );

        $updater->install('1.2.0');

        $this->assertSame('NEW', file_get_contents($this->root.'/app/Old.php'));
        $this->assertSame("1.2.0\n", file_get_contents($this->root.'/VERSION'));
    }

    public function test_failed_migration_restores_files_and_the_database(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $original = "it's done; still one";
        $this->connection = $this->database($original);
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'app/Old.php' => 'NEW',
            'app/New.php' => 'FRESH',
        ]);

        $updater = $this->updater(
            static fn (string $version): string => $zip,
            function (): void {
                $this->connection?->delete('delete from notes');

                throw new RuntimeException('migration exploded');
            },
        );

        try {
            $updater->install('1.2.0');
            $this->fail('The failed install should have been reported.');
        } catch (UpdateException $exception) {
            $this->assertSame('The update did not finish, so this store was restored to the previous release.', $exception->getMessage());
        }

        $this->assertSame('OLD', file_get_contents($this->root.'/app/Old.php'));
        $this->assertFileDoesNotExist($this->root.'/app/New.php');
        $this->assertSame("1.0.0\n", file_get_contents($this->root.'/VERSION'));
        $this->assertSame($original, $this->note());
        $this->assertFileDoesNotExist($this->root.'/storage/app/mgv/updates/pending.json');
        $this->assertNotEmpty(glob($this->root.'/storage/app/mgv/backups/release-1.2.0-*', GLOB_ONLYDIR));
    }

    public function test_archive_that_escapes_its_folder_is_rejected(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
        ], '../owned.php');

        $updater = $this->updater(
            static fn (): string => $zip,
            static function (): void {},
        );

        try {
            $updater->install('1.2.0');
            $this->fail('A zip slip should have been rejected.');
        } catch (UpdateException $exception) {
            $this->assertSame('The release archive is not valid.', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($this->root.'/owned.php');
        $this->assertFileDoesNotExist(dirname($this->root).'/owned.php');
        $this->assertSame('OLD', file_get_contents($this->root.'/app/Old.php'));
        $this->assertSame('before', $this->note());
    }

    public function test_package_for_a_different_version_is_rejected_before_anything_changes(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $this->connection = $this->database('before');
        $zip = $this->zipPackage('9.9.9', [
            'VERSION' => "9.9.9\n",
            'app/Old.php' => 'NEW',
        ]);

        $updater = $this->updater(
            static fn (): string => $zip,
            static function (): void {
                throw new RuntimeException('Migrations should not run.');
            },
        );

        try {
            $updater->install('1.2.0');
            $this->fail('A mismatched package should have been rejected.');
        } catch (UpdateException $exception) {
            $this->assertStringContainsString('does not match', $exception->getMessage());
            $this->assertStringContainsString('Nothing was changed', $exception->getMessage());
        }

        $this->assertSame('OLD', file_get_contents($this->root.'/app/Old.php'));
        $this->assertSame('before', $this->note());
        $this->assertSame([], glob($this->root.'/storage/app/mgv/backups/*', GLOB_ONLYDIR) ?: []);
    }

    public function test_installed_release_is_not_installed_again(): void
    {
        $this->seedStore('1.2.0');
        $this->connection = $this->database('before');
        $called = false;

        $updater = $this->updater(
            static function () use (&$called): string {
                $called = true;

                return '';
            },
        );

        try {
            $updater->install('v1.2.0');
            $this->fail('The current release should have been refused.');
        } catch (UpdateException $exception) {
            $this->assertSame('This store is already running that release.', $exception->getMessage());
        }

        $this->assertFalse($called);
    }

    public function test_version_that_is_not_a_release_number_is_refused(): void
    {
        $this->seedStore('1.0.0');

        try {
            $this->updater()->install('../1.2.0');
            $this->fail('An unsafe version should have been refused.');
        } catch (UpdateException $exception) {
            $this->assertSame('That release cannot be installed.', $exception->getMessage());
        }
    }

    public function test_interrupted_install_is_restored_on_the_next_request(): void
    {
        $this->requireZip();
        $this->seedStore('1.0.0');
        $original = "it's done; still one";
        $this->connection = $this->database($original);
        $zip = $this->zipPackage('1.2.0', [
            'VERSION' => "1.2.0\n",
            'app/Old.php' => 'NEW',
            'app/New.php' => 'FRESH',
        ]);

        $this->updater(
            static fn (string $version): string => $zip,
            static function (): void {},
        )->install('1.2.0');

        $backups = glob($this->root.'/storage/app/mgv/backups/release-1.2.0-*', GLOB_ONLYDIR);
        $this->assertNotFalse($backups);
        $this->assertCount(1, $backups);
        $backup = 'storage/app/mgv/backups/'.basename($backups[0]);

        file_put_contents($this->root.'/app/Old.php', 'CHANGED');
        file_put_contents($this->root.'/VERSION', "1.2.0\n");
        $this->connection->update('update notes set body = ?', ['changed']);
        file_put_contents($this->root.'/storage/app/mgv/updates/pending.json', json_encode([
            'backup' => $backup,
            'overwritten' => ['app/Old.php', 'VERSION'],
            'created' => ['app/New.php'],
        ], JSON_THROW_ON_ERROR));

        $this->updater()->recoverIfNeeded();

        $this->assertSame('OLD', file_get_contents($this->root.'/app/Old.php'));
        $this->assertFileDoesNotExist($this->root.'/app/New.php');
        $this->assertSame("1.0.0\n", file_get_contents($this->root.'/VERSION'));
        $this->assertSame($original, $this->note());
        $this->assertFileDoesNotExist($this->root.'/storage/app/mgv/updates/pending.json');
        $this->assertFileExists($backups[0].'/database.sql');
    }

    /**
     * @param  (callable(string): string)|null  $downloader
     * @param  (callable(): void)|null  $migrator
     * @param  (callable(string): void)|null  $reporter
     */
    private function updater(?callable $downloader = null, ?callable $migrator = null, ?callable $reporter = null): ReleaseUpdater
    {
        $updater = $this->app->make(ReleaseUpdater::class)
            ->usingRoot($this->root);

        if ($this->connection !== null) {
            $updater->usingDatabase($this->connection);
        }

        if ($downloader !== null) {
            $updater->downloadUsing($downloader(...));
        }

        if ($migrator !== null) {
            $updater->migrateUsing($migrator(...));
        }

        if ($reporter !== null) {
            $updater->reportDownloadUsing($reporter(...));
        }

        return $updater;
    }

    private function requireZip(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('The PHP zip extension is required.');
        }
    }

    private function seedStore(string $version): void
    {
        $this->writeFile('VERSION', $version."\n");
        $this->writeFile('artisan', "#!/usr/bin/env php\n");
        $this->writeFile('vendor/autoload.php', "<?php\n");
        $this->writeFile('app/Old.php', 'OLD');
        $this->writeFile('.env', 'secret');
        $this->writeFile('public/uploads/keep.txt', 'keep');
    }

    /**
     * @param  array<string, string>  $files
     * @param  array<string, string>  $links
     */
    private function zipPackage(string $version, array $files, ?string $extra = null, array $links = []): string
    {
        $path = $this->root.'/source.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('mgv-commerce-'.$version.'/artisan', "#!/usr/bin/env php\n");
        $zip->addFromString('mgv-commerce-'.$version.'/vendor/autoload.php', "<?php\n");

        foreach ($files as $name => $contents) {
            $zip->addFromString('mgv-commerce-'.$version.'/'.$name, $contents);
        }

        foreach ($links as $name => $target) {
            $entry = 'mgv-commerce-'.$version.'/'.$name;
            $zip->addFromString($entry, $target);
            $zip->setExternalAttributesName($entry, ZipArchive::OPSYS_UNIX, 0120777 << 16);
        }

        if ($extra !== null) {
            $zip->addFromString($extra, 'nope');
        }

        $zip->close();

        return $path;
    }

    private function database(string $body): Connection
    {
        $file = $this->root.'/data.sqlite';
        touch($file);

        config([
            'database.connections.updater_test' => [
                'driver' => 'sqlite',
                'database' => $file,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        $connection = DB::connection('updater_test');
        $connection->statement('CREATE TABLE notes (id INTEGER PRIMARY KEY, body TEXT)');
        $connection->insert('INSERT INTO notes (body) VALUES (?)', [$body]);

        return $connection;
    }

    private function note(): string
    {
        $row = $this->connection?->selectOne('SELECT body FROM notes');

        return is_object($row) ? (string) ($row->body ?? '') : '';
    }

    private function writeFile(string $relative, string $contents): void
    {
        $path = $this->root.'/'.$relative;
        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($path, $contents);
    }

    private function deleteTree(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isLink() || ! $item->isDir()) {
                @unlink($item->getPathname());
            } else {
                @rmdir($item->getPathname());
            }
        }

        @rmdir($directory);
    }
}
