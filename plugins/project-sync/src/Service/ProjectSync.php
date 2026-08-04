<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Service;

use RuntimeException;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final readonly class ProjectSync
{
    public function __construct(
        private ProjectPaths $paths,
        private JsonFile $json,
        private ExporterRegistry $registry
    ) {
    }

    /**
     * @return array<string,array{files:list<string>,count:int}>
     */
    public function export(): array
    {
        $this->paths->ensureContentSubdirs();
        $report = [];

        $this->dispatch('project_sync_before_export');

        foreach ($this->registry->all() as $exporter) {
            $report[$exporter->name()] = $exporter->export($this->paths, $this->json);
        }

        $this->dispatch('project_sync_after_export', $report);

        return $report;
    }

    /**
     * @return array<string,array{created:int,updated:int,skipped:int}>
     */
    public function import(): array
    {
        $report = [];

        $this->dispatch('project_sync_before_import');

        foreach ($this->registry->all() as $exporter) {
            $report[$exporter->name()] = $exporter->import($this->paths, $this->json);
        }

        $this->dispatch('project_sync_after_import', $report);

        return $report;
    }

    public function validate(): ValidationResult
    {
        $result = new ValidationResult();
        $hasJsonErrors = false;

        foreach ($this->json->listJsonFiles($this->paths->contentDir()) as $file) {
            try {
                $this->json->read($file);
            } catch (RuntimeException $exception) {
                $result->addError($this->relativeContentPath($file), $exception->getMessage());
                $hasJsonErrors = true;
            }
        }

        if ($hasJsonErrors) {
            return $result;
        }

        foreach ($this->registry->all() as $exporter) {
            $result->merge($exporter->validate($this->paths, $this->json));
        }

        return $result;
    }

    /**
     * @return array{new:list<string>,deleted:list<string>,modified:list<string>}
     */
    public function status(): array
    {
        $temporaryContentDir = sys_get_temp_dir() . '/project-sync-' . bin2hex(random_bytes(8));
        $temporaryPaths = $this->paths->withContentDir($temporaryContentDir);
        $temporarySync = new self($temporaryPaths, $this->json, $this->registry);

        $temporarySync->export();

        $actual = $this->hashFiles($this->paths->contentDir());
        $generated = $this->hashFiles($temporaryContentDir);
        $this->removeDirectory($temporaryContentDir);

        $new = [];
        $deleted = [];
        $modified = [];

        foreach ($generated as $path => $hash) {
            if (!array_key_exists($path, $actual)) {
                $new[] = $path;
                continue;
            }

            if ($actual[$path] !== $hash) {
                $modified[] = $path;
            }
        }

        foreach ($actual as $path => $_hash) {
            if (!array_key_exists($path, $generated)) {
                $deleted[] = $path;
            }
        }

        sort($new);
        sort($deleted);
        sort($modified);

        return [
            'new' => $new,
            'deleted' => $deleted,
            'modified' => $modified,
        ];
    }

    public function flush(): void
    {
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }

        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }

        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
    }

    /**
     * @return array<string,string>
     */
    private function hashFiles(string $directory): array
    {
        $hashes = [];

        foreach ($this->json->listJsonFiles($directory) as $file) {
            $relative = ltrim(str_replace(rtrim($directory, '/'), '', $file), '/');
            $hashes[$relative] = hash_file('sha256', $file) ?: '';
        }

        ksort($hashes);

        return $hashes;
    }

    private function relativeContentPath(string $file): string
    {
        return ltrim(str_replace(rtrim($this->paths->contentDir(), '/'), '', $file), '/');
    }

    /**
     * @param non-empty-string $hook
     */
    private function dispatch(string $hook, mixed $payload = null): void
    {
        if (function_exists('do_action')) {
            do_action($hook, $payload);
        }
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo) {
                continue;
            }

            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);
    }
}
