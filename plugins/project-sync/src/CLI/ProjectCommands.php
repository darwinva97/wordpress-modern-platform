<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\CLI;

use WordPressPlatform\ProjectSync\Service\ProjectSync;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final readonly class ProjectCommands
{
    public function __construct(private ProjectSync $sync)
    {
    }

    /**
     * Export editable WordPress state to content/.
     *
     * ## EXAMPLES
     *
     *     wp project export
     */
    public function export(): void
    {
        $report = $this->sync->export();
        $this->lineReport('Export complete', $report);
    }

    /**
     * Import editable WordPress state from content/.
     *
     * ## EXAMPLES
     *
     *     wp project import
     */
    public function import(): void
    {
        $report = $this->sync->import();
        $this->lineReport('Import complete', $report);
        $this->sync->flush();
    }

    /**
     * Compare live WordPress state with content/.
     *
     * ## EXAMPLES
     *
     *     wp project status
     */
    public function status(): void
    {
        $status = $this->sync->status();

        if ($status['new'] === [] && $status['deleted'] === [] && $status['modified'] === []) {
            \WP_CLI::success('No changes.');
            return;
        }

        foreach ($status as $label => $files) {
            if ($files === []) {
                continue;
            }

            \WP_CLI::line(strtoupper($label));
            foreach ($files as $file) {
                \WP_CLI::line('  ' . $file);
            }
        }
    }

    /**
     * Validate JSON files and internal references.
     *
     * ## EXAMPLES
     *
     *     wp project validate
     */
    public function validate(): void
    {
        $result = $this->sync->validate();
        $this->renderValidation($result);

        if ($result->hasErrors()) {
            \WP_CLI::halt(1);
        }

        \WP_CLI::success('Project content is valid.');
    }

    /**
     * Flush object cache, rewrite rules and Elementor CSS.
     *
     * ## EXAMPLES
     *
     *     wp project flush
     */
    public function flush(): void
    {
        $this->sync->flush();
        \WP_CLI::success('Caches flushed.');
    }

    /**
     * @param array<string,array<string,mixed>> $report
     */
    private function lineReport(string $title, array $report): void
    {
        \WP_CLI::line($title);

        foreach ($report as $name => $data) {
            $parts = [];
            foreach ($data as $key => $value) {
                $parts[] = $key . '=' . (is_array($value) ? count($value) : (string) $value);
            }
            \WP_CLI::line(sprintf('  %s: %s', $name, implode(', ', $parts)));
        }

        \WP_CLI::success($title . '.');
    }

    private function renderValidation(ValidationResult $result): void
    {
        foreach ($result->errors() as $error) {
            \WP_CLI::warning(sprintf('ERROR %s: %s', $error['path'], $error['message']));
        }

        foreach ($result->warnings() as $warning) {
            \WP_CLI::warning(sprintf('WARN %s: %s', $warning['path'], $warning['message']));
        }
    }
}
