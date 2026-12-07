<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class UpdateManager
{
    private const MAX_UPLOAD_BYTES = 100 * 1024 * 1024;
    private const MAX_EXPANDED_BYTES = 400 * 1024 * 1024;
    private const MAX_ARCHIVE_ENTRIES = 20000;

    private const ALLOWED_DIRECTORIES = ['app', 'public', 'vendor'];
    private const ALLOWED_FILES = ['composer.json', 'composer.lock', 'env', 'LICENSE', 'README.md', 'preload.php', 'spark', 'VERSION'];

    /** @return array{version: string, files: int, backup: string, migrations: list<string>} */
    public function apply(UploadedFile $upload): array
    {
        if (! $upload->isValid() || $upload->hasMoved()) {
            throw new RuntimeException(lang('Admin.updates.errors.uploadFailed'));
        }
        if ($upload->getSize() > self::MAX_UPLOAD_BYTES || strtolower($upload->getClientExtension()) !== 'zip') {
            throw new RuntimeException(lang('Admin.updates.errors.zipRequired'));
        }

        return $this->applyArchive($upload->getTempName(), (int) $upload->getSize());
    }

    public function applyArchive(string $archivePath, int $archiveSize, ?string $expectedTag = null): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(lang('Admin.updates.errors.zipExtension'));
        }
        if (! is_file($archivePath) || $archiveSize < 1 || $archiveSize > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException(lang('Admin.updates.errors.packageMissing'));
        }

        $root = realpath(ROOTPATH);
        if ($root === false) {
            throw new RuntimeException(lang('Admin.updates.errors.applicationRootMissing'));
        }

        $id = bin2hex(random_bytes(12));
        $work = WRITEPATH . 'updates' . DIRECTORY_SEPARATOR . 'work' . DIRECTORY_SEPARATOR . $id;
        $stage = $work . DIRECTORY_SEPARATOR . 'stage';
        $backup = $work . DIRECTORY_SEPARATOR . 'backup';
        $zip = new ZipArchive();
        $opened = false;
        $installed = [];
        try {
            $this->makeDirectory($stage);
            $this->makeDirectory($backup);
            if ($zip->open($archivePath) !== true) {
                throw new RuntimeException(lang('Admin.updates.errors.archiveOpenFailed'));
            }
            $opened = true;
            if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ARCHIVE_ENTRIES) {
                throw new RuntimeException(lang('Admin.updates.errors.entryCountInvalid'));
            }

            $entries = [];
            $seen = [];
            $expandedBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $rawName = $zip->getNameIndex($index);
                if (! is_string($rawName) || $rawName === '' || str_contains($rawName, "\0")) {
                    throw new RuntimeException(lang('Admin.updates.errors.invalidArchivePath'));
                }

                $name = str_replace('\\', '/', $rawName);
                if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
                    throw new RuntimeException(lang('Admin.updates.errors.absolutePath'));
                }
                $parts = array_values(array_filter(explode('/', trim($name, '/')), static fn (string $part): bool => $part !== ''));
                if ($parts === [] || in_array('.', $parts, true) || in_array('..', $parts, true)) {
                    throw new RuntimeException(lang('Admin.updates.errors.pathTraversal'));
                }
                $relative = implode('/', $parts);
                if (isset($seen[$relative])) {
                    throw new RuntimeException(lang('Admin.updates.errors.duplicatePath'));
                }
                $seen[$relative] = true;

                $top = $parts[0];
                if ($top === 'writable') {
                    $stat = $zip->statIndex($index);
                    $expandedBytes += (int) ($stat['size'] ?? 0);
                    if ($expandedBytes > self::MAX_EXPANDED_BYTES) {
                        throw new RuntimeException(lang('Admin.updates.errors.extractionTooLarge'));
                    }
                    continue;
                }
                if (! in_array($top, self::ALLOWED_DIRECTORIES, true) && ! in_array($relative, self::ALLOWED_FILES, true)) {
                    throw new RuntimeException(lang('Admin.updates.errors.pathNotAllowed', [$relative]));
                }

                $opsys = 0;
                $attributes = 0;
                if ($zip->getExternalAttributesIndex($index, $opsys, $attributes)
                    && $opsys === ZipArchive::OPSYS_UNIX
                    && (($attributes >> 16) & 0170000) === 0120000) {
                    throw new RuntimeException(lang('Admin.updates.errors.symlinksNotAllowed'));
                }

                $stat = $zip->statIndex($index);
                if (! is_array($stat)) {
                    throw new RuntimeException(lang('Admin.updates.errors.archiveSizeReadFailed'));
                }
                $expandedBytes += (int) ($stat['size'] ?? 0);
                if ($expandedBytes > self::MAX_EXPANDED_BYTES) {
                    throw new RuntimeException(lang('Admin.updates.errors.extractionTooLarge'));
                }
                $entries[] = $rawName;
            }

            foreach (['app/Controllers/Admin.php', 'app/Controllers/Installer.php', 'app/Libraries/UpdateManager.php', 'public/index.php'] as $required) {
                if (! isset($seen[$required])) {
                    throw new RuntimeException(lang('Admin.updates.errors.requiredFileMissing', [$required]));
                }
            }

            $isLegacy = ! is_file($root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'codeigniter4' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR . 'Boot.php');
            if ($isLegacy) {
                foreach (['vendor/autoload.php', 'vendor/codeigniter4/framework/system/Boot.php', 'VERSION'] as $required) {
                    if (! isset($seen[$required])) {
                        throw new RuntimeException(lang('Admin.updates.errors.requiredFileMissing', [$required]));
                    }
                }
            }

            if ($zip->extractTo($stage, $entries) !== true) {
                throw new RuntimeException(lang('Admin.updates.errors.extractFailed'));
            }
            $version = is_file($stage . DIRECTORY_SEPARATOR . 'VERSION')
                ? trim((string) @file_get_contents($stage . DIRECTORY_SEPARATOR . 'VERSION'))
                : '0.0.0-legacy-' . date('YmdHis');
            if (! preg_match('/^v?\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/', $version)) {
                throw new RuntimeException(lang('Admin.updates.errors.invalidPackageVersion'));
            }
            if ($expectedTag !== null && ltrim($version, 'vV') !== ltrim($expectedTag, 'vV')) {
                throw new RuntimeException(lang('Admin.updates.errors.tagVersionMismatch'));
            }

            $backupCount = 0;
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY,
            );
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->isLink()) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($stage) + 1));
                $relative = $this->validateRelativePath($relative);
                $destination = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $parent = dirname($destination);
                $this->makeDirectory($parent);
                $this->assertInsideRoot($root, $destination);

                if ($this->isProtectedRuntimePath($relative)) {
                    continue;
                }

                $backupPath = null;
                if (file_exists($destination) || is_link($destination)) {
                    if (is_link($destination) || ! is_file($destination)) {
                        throw new RuntimeException(lang('Admin.updates.errors.invalidFileDestination', [$relative]));
                    }
                    $backupPath = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    $this->makeDirectory(dirname($backupPath));
                    if (! copy($destination, $backupPath)) {
                        throw new RuntimeException(lang('Admin.updates.errors.backupFailed', [$relative]));
                    }
                    @chmod($backupPath, 0600);
                    $backupCount++;
                }

                $temporary = $parent . DIRECTORY_SEPARATOR . '.key-update-' . bin2hex(random_bytes(8));
                if (! copy($file->getPathname(), $temporary)) {
                    throw new RuntimeException(lang('Admin.updates.errors.prepareInstallFileFailed', [$relative]));
                }
                @chmod($temporary, 0644);
                if (! @rename($temporary, $destination)) {
                    @unlink($temporary);
                    throw new RuntimeException(lang('Admin.updates.errors.replaceFileFailed', [$relative]));
                }
                $installed[] = ['path' => $destination, 'backup' => $backupPath];
            }

            $backupLabel = lang('Admin.updates.noFilesReplaced');
            $migrations = $this->runMigrations();
            $this->recordUpdate($version, $backupCount);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            if ($backupCount > 0) {
                $backupLabel = $this->retainBackup($backup, $version);
            }
            $this->removeDirectory($stage);
            if (! str_starts_with($backupLabel, 'backup temporário')) {
                @rmdir($backup);
                @rmdir($work);
            }
            if ($opened) {
                $zip->close();
            }

            return ['version' => $version, 'files' => count($installed), 'backup' => $backupLabel, 'migrations' => $migrations];
        } catch (Throwable $exception) {
            $this->rollbackFiles($installed);
            if ($opened) {
                $zip->close();
            }
            $this->removeDirectory($work);
            throw $exception;
        }
    }

    private function runMigrations(): array
    {
        $db = db_connect();
        $db->query("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $files = glob(APPPATH . 'Database/Migrations/*.php') ?: [];
        sort($files, SORT_STRING);
        $applied = [];

        foreach ($files as $file) {
            $version = basename($file, '.php');
            $exists = $db->table('schema_migrations')->where('version', $version)->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $migration = require $file;
            if (! is_callable($migration)) {
                throw new RuntimeException(lang('Admin.updates.errors.migrationCallableInvalid', [$version]));
            }
            $db->transBegin();
            try {
                $migration($db);
                if ($db->transStatus() === false) {
                    throw new RuntimeException(lang('Admin.updates.errors.migrationFailed', [$version]));
                }
                $db->table('schema_migrations')->insert(['version' => $version]);
                $db->transCommit();
                $applied[] = $version;
            } catch (Throwable $exception) {
                $db->transRollback();
                log_message('error', 'Falha na migração {version}: {message}', ['version' => $version, 'message' => $exception->getMessage()]);
                throw new RuntimeException(lang('Admin.updates.errors.migrationFailed', [$version]), 0, $exception);
            }
        }

        return $applied;
    }

    private function recordUpdate(string $version, int $files): void
    {
        db_connect()->table('keyserver_updates')->insert([
            'version' => $version,
            'files_updated' => $files,
            'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function retainBackup(string $backup, string $version): string
    {
        $safeVersion = preg_replace('/[^A-Za-z0-9.-]/', '-', $version);
        $destination = WRITEPATH . 'updates' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $safeVersion . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $this->makeDirectory(dirname($destination));
        if (! @rename($backup, $destination)) {
            return lang('Admin.updates.temporaryBackup', [basename(dirname($backup))]);
        }

        return str_replace(WRITEPATH, 'writable/', $destination);
    }

    private function rollbackFiles(array $installed): void
    {
        foreach (array_reverse($installed) as $entry) {
            $path = $entry['path'];
            $backup = $entry['backup'];
            if (is_string($backup) && is_file($backup)) {
                @copy($backup, $path);
                @chmod($path, 0644);
            } else {
                @unlink($path);
            }
        }
    }

    private function validateRelativePath(string $relative): string
    {
        $normalized = str_replace('\\', '/', $relative);
        $parts = explode('/', $normalized);
        if ($normalized === '' || str_starts_with($normalized, '/') || in_array('..', $parts, true) || in_array('.', $parts, true)) {
                throw new RuntimeException(lang('Admin.updates.errors.invalidDestinationPath'));
        }
        $top = $parts[0];
        if (! in_array($top, self::ALLOWED_DIRECTORIES, true) && ! in_array($normalized, self::ALLOWED_FILES, true)) {
            throw new RuntimeException(lang('Admin.updates.errors.fileNotAllowed'));
        }

        return $normalized;
    }

    private function isProtectedRuntimePath(string $relative): bool
    {
        return $relative === 'app/Config/Database.php'
            || $relative === 'app/Config/App.php'
            || $relative === 'app/Config/Paths.php';
    }

    private function assertInsideRoot(string $root, string $destination): void
    {
        $parent = realpath(dirname($destination));
        if ($parent === false || ($parent !== $root && ! str_starts_with($parent, $root . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException(lang('Admin.updates.errors.outsideRoot'));
        }
    }

    private function makeDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }
        if (file_exists($directory) || is_link($directory) || (! @mkdir($directory, 0755, true) && ! is_dir($directory))) {
            throw new RuntimeException(lang('Admin.updates.errors.createDirectoryFailed'));
        }
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
    }
}
