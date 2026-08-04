<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Contracts;

interface BuilderAdapterInterface
{
    public function name(): string;

    public function canHandlePost(int $postId): bool;

    /**
     * @param array<string,mixed> $document
     *
     * @return array<string,mixed>
     */
    public function exportPost(int $postId, array $document): array;

    /**
     * @param array<string,mixed> $payload
     */
    public function importPost(int $postId, array $payload): void;

    /**
     * @param array<string,mixed> $payload
     *
     * @return list<string>
     */
    public function validatePayload(array $payload): array;
}
