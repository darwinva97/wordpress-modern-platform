<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Service;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;

final class ExporterRegistry
{
    /**
     * @var list<ExporterInterface>
     */
    private array $exporters = [];

    public function add(ExporterInterface $exporter): void
    {
        $this->exporters[] = $exporter;
    }

    /**
     * @return list<ExporterInterface>
     */
    public function all(): array
    {
        return $this->exporters;
    }
}
