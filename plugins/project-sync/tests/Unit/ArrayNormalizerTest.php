<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WordPressPlatform\ProjectSync\Support\ArrayNormalizer;

final class ArrayNormalizerTest extends TestCase
{
    public function testItRemovesVolatileAndEmptyValuesRecursively(): void
    {
        $normalizer = new ArrayNormalizer(['id', 'guid', 'updated_at']);

        $result = $normalizer->normalize([
            'title' => 'Home',
            'guid' => 'https://example.test/?p=1',
            'empty' => '',
            'nested' => [
                'updated_at' => '2026-08-04T00:00:00Z',
                'body' => 'Visible',
                'id' => 'random',
                'nullable' => null,
            ],
        ]);

        self::assertSame([
            'nested' => [
                'body' => 'Visible',
            ],
            'title' => 'Home',
        ], $result);
    }
}
