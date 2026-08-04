<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use WordPressPlatform\ProjectSync\Support\JsonFile;

final class JsonFileTest extends TestCase
{
    public function testItWritesDeterministicJsonWithSortedObjectKeys(): void
    {
        $directory = $this->temporaryDirectory();
        $path = $directory . '/content/pages/home.json';
        $json = new JsonFile();

        $json->write($path, [
            'title' => 'Home',
            'slug' => 'home',
            'nested' => [
                'z' => true,
                'a' => 'first',
            ],
        ]);

        self::assertSame(
            <<<'JSON'
{
    "nested": {
        "a": "first",
        "z": true
    },
    "slug": "home",
    "title": "Home"
}

JSON,
            file_get_contents($path)
        );

        $firstWrite = file_get_contents($path);

        $json->write($path, [
            'slug' => 'home',
            'nested' => [
                'a' => 'first',
                'z' => true,
            ],
            'title' => 'Home',
        ]);

        self::assertSame($firstWrite, file_get_contents($path));
        $this->removeDirectory($directory);
    }

    public function testItRejectsInvalidJson(): void
    {
        $directory = $this->temporaryDirectory();
        $path = $directory . '/broken.json';
        file_put_contents($path, '{"slug":');
        $json = new JsonFile();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON');

        try {
            $json->read($path);
        } finally {
            $this->removeDirectory($directory);
        }
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/project-sync-test-' . bin2hex(random_bytes(8));
        mkdir($directory, 0775, true);

        return $directory;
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
