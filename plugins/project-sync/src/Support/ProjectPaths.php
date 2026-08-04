<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Support;

final readonly class ProjectPaths
{
    public function __construct(
        private string $rootDir,
        private string $contentDir
    ) {
    }

    public static function discover(): self
    {
        $rootDir = self::discoverRoot();
        $contentDir = self::env('PROJECT_SYNC_CONTENT_DIR', 'content');

        if (!str_starts_with($contentDir, '/')) {
            $contentDir = $rootDir . '/' . $contentDir;
        }

        return new self($rootDir, $contentDir);
    }

    public function withContentDir(string $contentDir): self
    {
        if (!str_starts_with($contentDir, '/')) {
            $contentDir = $this->rootDir . '/' . $contentDir;
        }

        return new self($this->rootDir, $contentDir);
    }

    public function rootDir(): string
    {
        return $this->rootDir;
    }

    public function contentDir(): string
    {
        return $this->contentDir;
    }

    public function rootPath(string $relativePath = ''): string
    {
        return $this->join($this->rootDir, $relativePath);
    }

    public function contentPath(string $relativePath = ''): string
    {
        return $this->join($this->contentDir, $relativePath);
    }

    public function ensureContentSubdirs(): void
    {
        foreach (
            [
            'pages',
            'posts',
            'templates',
            'menus',
            'options',
            'widgets',
            'forms',
            'media',
            'media/files',
            'taxonomies',
            'navigation',
            'users',
            ] as $directory
        ) {
            $path = $this->contentPath($directory);
            if (!is_dir($path)) {
                mkdir($path, 0775, true);
            }
        }
    }

    private static function discoverRoot(): string
    {
        if (defined('ABSPATH')) {
            return dirname((string) ABSPATH, 2);
        }

        $directory = __DIR__;
        while ($directory !== dirname($directory)) {
            if (file_exists($directory . '/composer.json') && is_dir($directory . '/content')) {
                return $directory;
            }

            $directory = dirname($directory);
        }

        return dirname(__DIR__, 4);
    }

    private static function env(string $key, string $default): string
    {
        if (function_exists('env_value')) {
            return (string) env_value($key, $default);
        }

        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private function join(string $base, string $relativePath): string
    {
        if ($relativePath === '') {
            return rtrim($base, '/');
        }

        return rtrim($base, '/') . '/' . ltrim($relativePath, '/');
    }
}
