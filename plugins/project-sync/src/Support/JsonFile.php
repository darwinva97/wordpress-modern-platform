<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Support;

use RuntimeException;

final class JsonFile
{
    /**
     * @return array<string,mixed>
     */
    public function read(string $path): array
    {
        if (!file_exists($path)) {
            throw new RuntimeException(sprintf('JSON file does not exist: %s', $path));
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException(sprintf('JSON file is not readable: %s', $path));
        }

        $data = json_decode($contents, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(sprintf('Invalid JSON in %s: %s', $path, json_last_error_msg()));
        }

        return $data;
    }

    /**
     * @param array<string,mixed> $data
     */
    public function write(string $path, array $data): void
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $encoded = self::encode($data);
        $current = file_exists($path) ? file_get_contents($path) : null;

        if ($current !== $encoded) {
            file_put_contents($path, $encoded);
        }
    }

    /**
     * @param mixed $data
     */
    public static function encode(mixed $data): string
    {
        $encoded = json_encode(
            self::sortKeys($data),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($encoded === false) {
            throw new RuntimeException('Unable to encode JSON: ' . json_last_error_msg());
        }

        return $encoded . "\n";
    }

    /**
     * @return list<string>
     */
    public function listJsonFiles(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'json') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public static function sortKeys(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = self::sortKeys($item);
        }

        if (array_is_list($value)) {
            return $value;
        }

        ksort($value, SORT_STRING);

        return $value;
    }
}
