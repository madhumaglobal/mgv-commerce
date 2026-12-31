<?php

namespace App\Core\Upgrade;

use App\Core\Install\InstallationLock;
use App\Core\Version\ApplicationVersion;
use App\Exceptions\UpdateException;
use App\Services\MgOne\UpdateDownloadReport;
use Closure;
use FilesystemIterator;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use ZipArchive;

/**
 * Installs a newer MGV Commerce release from the admin Updates page.
 *
 * The store files and database are backed up first. Settings and uploads are
 * left in place. Database migrations run after the new files are in place.
 * If the install does not finish, the backup is put back. A later request
 * also restores a backup when a previous install stopped halfway.
 */
class ReleaseUpdater
{
    /**
     * Local data an update must not replace.
     *
     * @var list<string>
     */
    private const PRESERVE = [
        '.env',
        '.env.backup',
        '.env.production',
        'storage',
        'public/uploads',
        'node_modules',
        '.git',
    ];

    private ?string $rootPath = null;

    /** @var (Closure(string): string)|null */
    private ?Closure $downloader = null;

    /** @var (Closure(): void)|null */
    private ?Closure $migrator = null;

    private ?Connection $database = null;

    /** @var (Closure(string): void)|null */
    private ?Closure $downloadReporter = null;

    public function __construct(
        private readonly UpgradeManager $upgrades,
        private readonly InstallationLock $lock,
        private readonly UpdateDownloadReport $downloads,
        private readonly ApplicationVersion $version,
    ) {}

    public function usingRoot(string $root): static
    {
        $this->rootPath = $root;

        return $this;
    }

    /**
     * @param  Closure(string): string  $downloader
     */
    public function downloadUsing(Closure $downloader): static
    {
        $this->downloader = $downloader;

        return $this;
    }

    /**
     * @param  Closure(): void  $migrator
     */
    public function migrateUsing(Closure $migrator): static
    {
        $this->migrator = $migrator;

        return $this;
    }

    public function usingDatabase(Connection $database): static
    {
        $this->database = $database;

        return $this;
    }

    /**
     * @param  Closure(string): void  $reporter
     */
    public function reportDownloadUsing(Closure $reporter): static
    {
        $this->downloadReporter = $reporter;

        return $this;
    }

    /**
     * Restores the previous release when an install stopped after it had
     * started changing the store. Does nothing while an install is still running.
     */
    public function recoverIfNeeded(): void
    {
        if (! is_file($this->pendingPath())) {
            return;
        }

        $this->withLock(function (): void {
            $this->recoverUnlocked();
        }, true);
    }

    /**
     * Downloads the release, backs up this store, installs the files, and migrates.
     */
    public function install(string $version): void
    {
        $this->withLock(function () use ($version): void {
            $this->recoverUnlocked();
            $this->installUnlocked($version);
        });
    }

    private function installUnlocked(string $version): void
    {
        @set_time_limit(0);
        ignore_user_abort(true);

        $version = $this->normalizeVersion($version);

        if ($version === null) {
            throw new UpdateException('That release cannot be installed.');
        }

        $installed = $this->installedVersion();

        if ($installed !== null && version_compare($installed, $version, '>=')) {
            throw new UpdateException('This store is already running that release.');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new UpdateException('This server needs the PHP zip extension before an update can be installed. Nothing was changed.');
        }

        $this->ensureDirectory($this->updatesPath());
        $packageZip = $this->updatesPath().DIRECTORY_SEPARATOR.'package.zip';
        $extracted = $this->updatesPath().DIRECTORY_SEPARATOR.'package';
        $maintenanceEnabled = false;

        try {
            $this->download($version, $packageZip);
            $this->reportDownload($version);
            $this->extract($packageZip, $extracted);
            $packageRoot = $this->packageRoot($extracted);
            $packaged = $this->packageVersion($packageRoot);

            if ($packaged !== $version) {
                throw new UpdateException('The downloaded release does not match the update. Nothing was changed.');
            }

            if (! is_file($packageRoot.'vendor'.DIRECTORY_SEPARATOR.'autoload.php')) {
                throw new UpdateException('The downloaded release is incomplete. Nothing was changed.');
            }

            $backupRelative = 'storage/app/mgv/backups/release-'.$version.'-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
            $this->ensureDirectory($this->path($backupRelative).DIRECTORY_SEPARATOR.'files');
            $this->backupDatabase($this->path($backupRelative).DIRECTORY_SEPARATOR.'database.sql');

            $manifest = ['overwritten' => [], 'created' => []];
            $this->savePending($backupRelative, $manifest);
            $maintenanceEnabled = $this->enableMaintenance();
            $this->applyPackage($packageRoot, $backupRelative, $manifest);
            $this->stampVersion($version, $backupRelative, $manifest);
            $this->migrate($version);
            $this->clearCaches();
            $this->clearPending();
        } catch (UpdateException $exception) {
            $this->restorePending($exception);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Release install failed: '.$exception->getMessage());
            $this->restorePending(null);

            throw new UpdateException('The update could not be installed.');
        } finally {
            if ($maintenanceEnabled) {
                $this->disableMaintenance();
            }

            $this->deleteTree($extracted);
            if (is_file($packageZip)) {
                @unlink($packageZip);
            }
        }
    }

    private function restorePending(?UpdateException $already): void
    {
        if (! is_file($this->pendingPath())) {
            if ($already !== null) {
                return;
            }

            throw new UpdateException('The update could not be installed. Nothing was changed.');
        }

        try {
            $this->recoverUnlocked();
        } catch (Throwable $exception) {
            Log::error('Release rollback failed: '.$exception->getMessage());

            throw new UpdateException('The update failed and the store could not be restored. A backup is still stored on the server.');
        }

        throw new UpdateException('The update did not finish, so this store was restored to the previous release.');
    }

    private function recoverUnlocked(): void
    {
        $pending = $this->pendingPath();

        if (! is_file($pending)) {
            return;
        }

        $decoded = json_decode((string) file_get_contents($pending), true);

        if (! is_array($decoded) || ! is_string($decoded['backup'] ?? null)) {
            throw new UpdateException('The backup could not be read.');
        }

        $backup = $this->safeRelative($decoded['backup']);
        $manifest = [
            'overwritten' => $this->relativeList($decoded['overwritten'] ?? []),
            'created' => $this->relativeList($decoded['created'] ?? []),
        ];

        foreach (array_reverse($manifest['created']) as $relative) {
            $this->removePath($this->path($relative));
        }

        foreach ($manifest['overwritten'] as $relative) {
            $from = $this->path($backup).DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $to = $this->path($relative);

            if (! $this->restorePath($from, $to)) {
                throw new UpdateException('The previous files could not be restored.');
            }

            $this->invalidate($to);
        }

        $database = $this->path($backup).DIRECTORY_SEPARATOR.'database.sql';

        if (! is_file($database)) {
            throw new UpdateException('The database backup could not be restored.');
        }

        $this->restoreDatabase($database);
        $this->clearPending();
        $this->disableMaintenance();
    }

    /**
     * @param  list<mixed>  $values
     * @return list<string>
     */
    private function relativeList(mixed $values): array
    {
        if (! is_array($values)) {
            throw new UpdateException('The backup could not be read.');
        }

        $relative = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                throw new UpdateException('The backup could not be read.');
            }

            $relative[] = $this->safeRelative($value);
        }

        return $relative;
    }

    private function download(string $version, string $target): void
    {
        if ($this->downloader !== null) {
            $source = ($this->downloader)($version);

            if (! is_file($source) || ! copy($source, $target)) {
                throw new UpdateException('The release could not be downloaded.');
            }

            return;
        }

        $asset = $this->releaseAssetUrl($version);
        $archive = $this->archiveUrl($version);

        if ($this->downloadUrl($asset, $target) || $this->downloadUrl($archive, $target)) {
            return;
        }

        throw new UpdateException('The release could not be downloaded. Try again in a few minutes. Nothing was changed.');
    }

    private function releaseAssetUrl(string $version): string
    {
        return 'https://github.com/'.$this->repository().'/releases/download/v'.$version.'/mgv-commerce-'.$version.'.zip';
    }

    private function archiveUrl(string $version): string
    {
        return 'https://github.com/'.$this->repository().'/archive/refs/tags/v'.$version.'.zip';
    }

    private function repository(): string
    {
        $repository = (string) config('mgv.update.repository', 'madhumaglobal/mgv-commerce');

        if (preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repository) !== 1) {
            return 'madhumaglobal/mgv-commerce';
        }

        return $repository;
    }

    private function allowedDownloadUrl(string $url): bool
    {
        return str_starts_with($url, 'https://github.com/'.$this->repository().'/');
    }

    private function downloadUrl(string $url, string $target): bool
    {
        if (! $this->allowedDownloadUrl($url)) {
            return false;
        }

        try {
            $response = Http::connectTimeout(15)
                ->timeout(300)
                ->withUserAgent('MGV-Commerce/'.($this->installedVersion() ?? 'update'))
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 5,
                        'protocols' => ['https'],
                    ],
                    'sink' => $target,
                ])
                ->get($url);

            $header = is_file($target) ? (string) file_get_contents($target, false, null, 0, 2) : '';

            if ($response->successful() && $header === 'PK') {
                return true;
            }
        } catch (Throwable) {
            // Try the next published archive.
        }

        if (is_file($target)) {
            @unlink($target);
        }

        return false;
    }

    private function reportDownload(string $version): void
    {
        try {
            if ($this->downloadReporter !== null) {
                ($this->downloadReporter)($version);

                return;
            }

            $this->downloads->record($version);
        } catch (Throwable) {
            // The update must continue if Madhuma Global is unreachable.
        }
    }

    private function extract(string $zipPath, string $destination): void
    {
        $this->deleteTree($destination);
        $this->ensureDirectory($destination);

        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new UpdateException('The release archive is not valid.');
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if (! is_string($name) || $this->unsafeArchiveName($name)) {
                $zip->close();

                throw new UpdateException('The release archive is not valid.');
            }
        }

        $extracted = $zip->extractTo($destination);

        if ($extracted === true) {
            $this->restoreArchiveLinks($zip, $destination);
        }

        $zip->close();

        if ($extracted !== true) {
            throw new UpdateException('The release archive is not valid.');
        }
    }

    private function restoreArchiveLinks(ZipArchive $zip, string $destination): void
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if (! is_string($name) || str_ends_with(str_replace('\\', '/', $name), '/') || ! $this->archiveEntryIsLink($zip, $index)) {
                continue;
            }

            $path = $destination.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, str_replace('\\', '/', $name));
            $target = $zip->getFromIndex($index);

            if (! is_string($target) || $target === '' || $this->unsafeLinkTarget($target)) {
                throw new UpdateException('The release archive is not valid.');
            }

            $this->removePath($path);
            $this->ensureDirectory(dirname($path));

            if (! @symlink($target, $path)) {
                throw new UpdateException('The release archive is not valid.');
            }
        }
    }

    private function archiveEntryIsLink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attributes = 0;

        if (! $zip->getExternalAttributesIndex($index, $opsys, $attributes) || $opsys !== ZipArchive::OPSYS_UNIX) {
            return false;
        }

        return (($attributes >> 16) & 0xF000) === 0xA000;
    }

    private function unsafeLinkTarget(string $target): bool
    {
        $target = str_replace('\\', '/', $target);

        return $target === ''
            || str_starts_with($target, '/')
            || str_contains($target, "\0");
    }

    private function unsafeArchiveName(string $name): bool
    {
        $name = str_replace('\\', '/', $name);

        return $name === ''
            || str_starts_with($name, '/')
            || str_contains($name, '../')
            || str_starts_with($name, '../');
    }

    private function packageRoot(string $extracted): string
    {
        $candidates = [rtrim($extracted, '/\\')];

        foreach (scandir($extracted) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $path = $extracted.DIRECTORY_SEPARATOR.$name;

            if (is_dir($path)) {
                $candidates[] = $path;
            }
        }

        foreach ($candidates as $directory) {
            if (is_file($directory.DIRECTORY_SEPARATOR.'artisan')) {
                return rtrim($directory, '/\\').DIRECTORY_SEPARATOR;
            }
        }

        throw new UpdateException('The release archive is not valid.');
    }

    /**
     * @param  array{overwritten: list<string>, created: list<string>}  $manifest
     */
    private function applyPackage(string $packageRoot, string $backupRelative, array &$manifest): void
    {
        foreach ($this->packageFiles($packageRoot) as $relative) {
            $source = $packageRoot.str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $destination = $this->path($relative);

            if (is_link($source)) {
                $this->applyLink($source, $destination, $relative, $backupRelative, $manifest);

                continue;
            }

            if (! is_file($source)) {
                continue;
            }

            if (is_dir($destination) && ! is_link($destination)) {
                throw new UpdateException('The release could not be copied into place.');
            }

            if (is_link($destination) || is_file($destination)) {
                $this->backupPath($destination, $relative, $backupRelative);
                $manifest['overwritten'][] = $relative;
            } else {
                $manifest['created'][] = $relative;
            }

            $this->savePending($backupRelative, $manifest);
            $this->ensureDirectory(dirname($destination));
            $this->removePath($destination);

            if (! copy($source, $destination)) {
                throw new UpdateException('The release could not be copied into place.');
            }

            $this->invalidate($destination);
        }
    }

    /**
     * @return list<string>
     */
    private function packageFiles(string $packageRoot): array
    {
        $files = [];

        $walk = function (string $directory, string $prefix) use (&$walk, &$files): void {
            foreach (scandir($directory) ?: [] as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }

                $relative = $prefix === '' ? $name : $prefix.'/'.$name;

                if ($this->preserved($relative)) {
                    continue;
                }

                $path = $directory.DIRECTORY_SEPARATOR.$name;

                if (is_link($path) || is_file($path)) {
                    $files[] = $relative;
                } elseif (is_dir($path)) {
                    $walk($path, $relative);
                }
            }
        };

        $walk(rtrim($packageRoot, '/\\'), '');

        return $files;
    }

    private function preserved(string $relative): bool
    {
        foreach (self::PRESERVE as $keep) {
            if ($relative === $keep || str_starts_with($relative, $keep.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{overwritten: list<string>, created: list<string>}  $manifest
     */
    private function stampVersion(string $version, string $backupRelative, array &$manifest): void
    {
        $relative = 'VERSION';
        $destination = $this->path($relative);
        $contents = $version."\n";

        if (is_file($destination) && trim((string) file_get_contents($destination)) === $version) {
            return;
        }

        if (is_file($destination)) {
            $backup = $this->path($backupRelative).DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.$relative;
            $this->ensureDirectory(dirname($backup));

            if (! is_file($backup) && ! copy($destination, $backup)) {
                throw new UpdateException('The backup could not be saved.');
            }

            if (! in_array($relative, $manifest['overwritten'], true)) {
                $manifest['overwritten'][] = $relative;
            }
        } elseif (! in_array($relative, $manifest['created'], true)) {
            $manifest['created'][] = $relative;
        }

        $this->savePending($backupRelative, $manifest);

        if (file_put_contents($destination, $contents) === false) {
            throw new UpdateException('The release could not be copied into place.');
        }
    }

    /**
     * @param  array{overwritten: list<string>, created: list<string>}  $manifest
     */
    private function applyLink(string $source, string $destination, string $relative, string $backupRelative, array &$manifest): void
    {
        $target = readlink($source);

        if (! is_string($target) || $this->unsafeLinkTarget($target)) {
            throw new UpdateException('The release archive is not valid.');
        }

        if (is_dir($destination) && ! is_link($destination)) {
            return;
        }

        if (is_link($destination) || is_file($destination)) {
            $this->backupPath($destination, $relative, $backupRelative);
            $manifest['overwritten'][] = $relative;
        } else {
            $manifest['created'][] = $relative;
        }

        $this->savePending($backupRelative, $manifest);
        $this->ensureDirectory(dirname($destination));
        $this->removePath($destination);

        if (! @symlink($target, $destination)) {
            throw new UpdateException('The release could not be copied into place.');
        }
    }

    private function backupPath(string $destination, string $relative, string $backupRelative): void
    {
        $backup = $this->path($backupRelative).DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $this->ensureDirectory(dirname($backup));
        $this->removePath($backup);

        if (is_link($destination)) {
            $target = readlink($destination);

            if (! is_string($target) || ! @symlink($target, $backup)) {
                throw new UpdateException('The backup could not be saved.');
            }

            return;
        }

        if (! is_file($destination) || ! copy($destination, $backup)) {
            throw new UpdateException('The backup could not be saved.');
        }
    }

    private function restorePath(string $from, string $to): bool
    {
        $this->ensureDirectory(dirname($to));
        $this->removePath($to);

        if (is_link($from)) {
            $target = readlink($from);

            return is_string($target) && @symlink($target, $to);
        }

        return is_file($from) && copy($from, $to);
    }

    private function removePath(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);
        }
    }

    private function migrate(string $version): void
    {
        if ($this->migrator !== null) {
            ($this->migrator)();
            $this->recordInstalledVersion($version);

            return;
        }

        $this->upgrades->run(dryRun: false, useMaintenance: false);
        $this->recordInstalledVersion($version);
    }

    private function recordInstalledVersion(string $version): void
    {
        if (! $this->lock->installed()) {
            return;
        }

        $this->lock->updateMeta([
            'version' => $version,
            'upgraded_at' => now()->toIso8601String(),
        ]);
    }

    private function backupDatabase(string $file): void
    {
        $connection = $this->connection();
        $token = bin2hex(random_bytes(16));
        $handle = fopen($file, 'wb');

        if ($handle === false) {
            throw new UpdateException('The database backup could not be created.');
        }

        $write = static function (string $sql) use ($handle, $token): void {
            if (fwrite($handle, $token."\n".trim($sql)."\n") === false) {
                throw new UpdateException('The database backup could not be created.');
            }
        };

        try {
            fwrite($handle, 'MGVBACKUP '.$token."\n");
            $write($this->foreignKeySql($connection, false));

            $tables = $this->tableNames($connection);

            foreach ($tables as $table) {
                $write('DROP TABLE IF EXISTS '.$this->quoteIdentifier($connection, $table));
            }

            foreach ($tables as $table) {
                $write($this->createTableSql($connection, $table));
                $this->writeInserts($connection, $table, $write);
            }

            $write($this->foreignKeySql($connection, true));
        } catch (UpdateException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Database backup failed: '.$exception->getMessage());

            throw new UpdateException('The database backup could not be created.');
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  Closure(string): void  $write
     */
    private function writeInserts(Connection $connection, string $table, Closure $write): void
    {
        $rows = $connection->table($table)->get();

        foreach ($rows as $row) {
            $columns = [];
            $values = [];

            foreach ((array) $row as $column => $value) {
                $columns[] = $this->quoteIdentifier($connection, (string) $column);
                $values[] = $this->quoteValue($connection, $value);
            }

            $write(
                'INSERT INTO '.$this->quoteIdentifier($connection, $table)
                .' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).')'
            );
        }
    }

    private function createTableSql(Connection $connection, string $table): string
    {
        if ($connection->getDriverName() === 'sqlite') {
            $row = $connection->selectOne(
                'SELECT sql FROM sqlite_master WHERE type = ? AND name = ?',
                ['table', $table]
            );
            $sql = is_object($row) ? (string) ($row->sql ?? '') : '';

            if ($sql === '') {
                throw new UpdateException('The database backup could not be created.');
            }

            return $sql;
        }

        $row = $connection->selectOne('SHOW CREATE TABLE '.$this->quoteIdentifier($connection, $table));

        if (is_object($row)) {
            foreach ((array) $row as $key => $value) {
                if (is_string($key) && strcasecmp($key, 'Create Table') === 0 && is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        throw new UpdateException('The database backup could not be created.');
    }

    private function restoreDatabase(string $file): void
    {
        $raw = file_get_contents($file);

        if (! is_string($raw) || preg_match('/\AMGVBACKUP ([a-f0-9]{32})\n/', $raw, $matches) !== 1) {
            throw new UpdateException('The database backup could not be restored.');
        }

        $connection = $this->connection();
        $connection->unprepared($this->foreignKeySql($connection, false));

        foreach ($this->tableNames($connection) as $table) {
            $connection->unprepared('DROP TABLE IF EXISTS '.$this->quoteIdentifier($connection, $table));
        }

        $parts = explode($matches[1]."\n", substr($raw, strlen($matches[0])));

        foreach ($parts as $statement) {
            $statement = trim($statement);

            if ($statement === '') {
                continue;
            }

            try {
                $connection->unprepared($statement);
            } catch (Throwable $exception) {
                Log::error('Database restore failed: '.$exception->getMessage());

                throw new UpdateException('The database backup could not be restored.');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function tableNames(Connection $connection): array
    {
        $tables = $connection->getSchemaBuilder()->getTableListing(schemaQualified: false);

        return array_values(array_filter(
            $tables,
            static fn (string $table): bool => ! str_starts_with($table, 'sqlite_')
        ));
    }

    private function quoteIdentifier(Connection $connection, string $name): string
    {
        return $connection->getQueryGrammar()->wrap($name);
    }

    private function quoteValue(Connection $connection, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $connection->getPdo()->quote((string) $value);
    }

    private function foreignKeySql(Connection $connection, bool $enabled): string
    {
        if ($connection->getDriverName() === 'sqlite') {
            return $enabled ? 'PRAGMA foreign_keys=ON' : 'PRAGMA foreign_keys=OFF';
        }

        return $enabled ? 'SET FOREIGN_KEY_CHECKS=1' : 'SET FOREIGN_KEY_CHECKS=0';
    }

    private function connection(): Connection
    {
        return $this->database ?? DB::connection();
    }

    /**
     * @param  array{overwritten: list<string>, created: list<string>}  $manifest
     */
    private function savePending(string $backupRelative, array $manifest): void
    {
        $payload = json_encode([
            'backup' => $this->safeRelative($backupRelative),
            'overwritten' => $manifest['overwritten'],
            'created' => $manifest['created'],
        ], JSON_THROW_ON_ERROR);
        $path = $this->pendingPath();
        $temp = $path.'.tmp';

        $this->ensureDirectory(dirname($path));

        if (file_put_contents($temp, $payload) === false || ! rename($temp, $path)) {
            throw new UpdateException('The backup could not be saved.');
        }
    }

    private function clearPending(): void
    {
        $path = $this->pendingPath();

        if (! is_file($path)) {
            return;
        }

        if (! @unlink($path) && is_file($path)) {
            @rename($path, $path.'.done');
        }
    }

    private function pendingPath(): string
    {
        return $this->updatesPath().DIRECTORY_SEPARATOR.'pending.json';
    }

    private function updatesPath(): string
    {
        return $this->root().'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'mgv'.DIRECTORY_SEPARATOR.'updates';
    }

    /**
     * @param  Closure(): void  $action
     */
    private function withLock(Closure $action, bool $quiet = false): void
    {
        $this->ensureDirectory($this->updatesPath());
        $handle = fopen($this->updatesPath().DIRECTORY_SEPARATOR.'update.lock', 'c');

        if ($handle === false || ! flock($handle, LOCK_EX | LOCK_NB)) {
            if (is_resource($handle)) {
                fclose($handle);
            }

            if ($quiet) {
                return;
            }

            throw new UpdateException('An update is already running.');
        }

        try {
            $action();
        } catch (Throwable $exception) {
            if (! $quiet) {
                throw $exception;
            }

            Log::error('Update recovery failed: '.$exception->getMessage());
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function installedVersion(): ?string
    {
        if ($this->rootPath !== null) {
            return $this->packageVersion($this->root());
        }

        return $this->normalizeVersion($this->version->current());
    }

    private function packageVersion(string $root): ?string
    {
        $versionFile = rtrim($root, '/\\').DIRECTORY_SEPARATOR.'VERSION';

        if (is_file($versionFile)) {
            $contents = trim((string) file_get_contents($versionFile));

            if ($contents !== '') {
                return $this->normalizeVersion($contents);
            }
        }

        $config = rtrim($root, '/\\').DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'mgv.php';
        $contents = @file_get_contents($config);

        if (! is_string($contents) || preg_match("/'version'\\s*=>\\s*env\\(\\s*'MGV_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $contents, $matches) !== 1) {
            return null;
        }

        return $this->normalizeVersion($matches[1]);
    }

    private function normalizeVersion(string $version): ?string
    {
        $version = preg_replace('/^[vV]/', '', trim($version)) ?? '';

        if (! preg_match('/^\d+\.\d+\.\d+(?:[-.][0-9A-Za-z.]+)?$/', $version)) {
            return null;
        }

        return $version;
    }

    private function safeRelative(string $relative): string
    {
        $relative = str_replace('\\', '/', $relative);

        if (
            $relative === ''
            || str_starts_with($relative, '/')
            || str_contains($relative, "\0")
            || preg_match('#(^|/)\.\.(/|$)#', $relative) === 1
        ) {
            throw new UpdateException('The backup could not be read.');
        }

        return $relative;
    }

    private function path(string $relative): string
    {
        return $this->root().str_replace('/', DIRECTORY_SEPARATOR, $this->safeRelative($relative));
    }

    private function root(): string
    {
        $root = $this->rootPath ?? base_path();

        return rtrim($root, '/\\').DIRECTORY_SEPARATOR;
    }

    private function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        if (! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new UpdateException('The backup could not be saved.');
        }
    }

    private function invalidate(string $file): void
    {
        if (function_exists('opcache_invalidate') && str_ends_with($file, '.php')) {
            opcache_invalidate($file, true);
        }
    }

    private function enableMaintenance(): bool
    {
        if (app()->runningUnitTests() || $this->rootPath !== null) {
            return false;
        }

        try {
            Artisan::call('down', [
                '--retry' => 60,
                '--secret' => 'mgv-upgrade-'.substr(hash('sha256', (string) config('app.key')), 0, 16),
                '--render' => 'errors::503',
            ]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function disableMaintenance(): void
    {
        if (app()->runningUnitTests() || $this->rootPath !== null) {
            return;
        }

        try {
            Artisan::call('up');
        } catch (Throwable) {
            // A later request can bring the store back up.
        }
    }

    private function clearCaches(): void
    {
        if (app()->runningUnitTests() || $this->rootPath !== null) {
            return;
        }

        try {
            Artisan::call('optimize:clear');
        } catch (Throwable) {
            // The store can rebuild caches on the next request.
        }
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
