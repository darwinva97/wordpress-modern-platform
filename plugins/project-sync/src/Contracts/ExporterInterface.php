<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Contracts;

use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

interface ExporterInterface
{
    public function name(): string;

    /**
     * @return array{files:list<string>, count:int}
     */
    public function export(ProjectPaths $paths, JsonFile $json): array;

    /**
     * @return array{created:int, updated:int, skipped:int}
     */
    public function import(ProjectPaths $paths, JsonFile $json): array;

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult;
}
