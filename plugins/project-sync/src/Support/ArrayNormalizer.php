<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Support;

final readonly class ArrayNormalizer
{
    /**
     * @param list<string> $volatileKeys
     */
    public function __construct(private array $volatileKeys = [])
    {
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function normalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && in_array($key, $this->volatileKeys, true)) {
                continue;
            }

            if ($item === null || $item === '') {
                continue;
            }

            $normalized[$key] = $this->normalize($item);
        }

        return JsonFile::sortKeys($normalized);
    }
}
