<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\ArrayNormalizer;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class WidgetsExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'widgets';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_option')) {
            return $this->emptyExport();
        }

        $normalizer = new ArrayNormalizer(['_multiwidget']);
        $sidebarsWidgets = get_option('sidebars_widgets', []);
        $document = [
            'sidebars_widgets' => $sidebarsWidgets,
            'widgets' => [],
        ];

        foreach ($this->activeWidgetOptionNames(is_array($sidebarsWidgets) ? $sidebarsWidgets : []) as $optionName) {
            $document['widgets'][$optionName] = get_option($optionName, []);
        }

        $relative = 'widgets/widgets.json';
        $json->write($paths->contentPath($relative), $normalizer->normalize($document));

        return ['files' => [$relative], 'count' => count($document['widgets'])];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('update_option')) {
            return $this->emptyImport();
        }

        $file = $paths->contentPath('widgets/widgets.json');
        if (!file_exists($file)) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 1];
        }

        $document = $json->read($file);
        $report = $this->emptyImport();

        if (isset($document['sidebars_widgets'])) {
            update_option('sidebars_widgets', $document['sidebars_widgets']);
            $report['updated']++;
        }

        foreach ((array) ($document['widgets'] ?? []) as $optionName => $value) {
            update_option((string) $optionName, $value);
            $report['updated']++;
        }

        $wanted = array_fill_keys(array_keys((array) ($document['widgets'] ?? [])), true);
        foreach ($this->widgetOptionNames() as $optionName) {
            if (!isset($wanted[$optionName])) {
                delete_option($optionName);
            }
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $file = $paths->contentPath('widgets/widgets.json');

        if (!file_exists($file)) {
            return $result;
        }

        $document = $json->read($file);
        if (!isset($document['sidebars_widgets']) || !is_array($document['sidebars_widgets'])) {
            $result->addError('widgets/widgets.json', 'Missing sidebars_widgets object.');
        }

        if (!isset($document['widgets']) || !is_array($document['widgets'])) {
            $result->addError('widgets/widgets.json', 'Missing widgets object.');
        }

        return $result;
    }

    /**
     * @param array<string,mixed> $sidebarsWidgets
     *
     * @return list<string>
     */
    private function activeWidgetOptionNames(array $sidebarsWidgets): array
    {
        $optionNames = [];

        foreach ($sidebarsWidgets as $sidebar => $widgets) {
            if ($sidebar === 'array_version' || !is_array($widgets)) {
                continue;
            }

            foreach ($widgets as $widgetId) {
                $widgetType = preg_replace('/-\d+$/', '', (string) $widgetId);
                if (is_string($widgetType) && $widgetType !== '') {
                    $optionNames[] = 'widget_' . $widgetType;
                }
            }
        }

        sort($optionNames);

        return array_values(array_unique($optionNames));
    }

    /**
     * @return list<string>
     */
    private function widgetOptionNames(): array
    {
        /** @var \wpdb|null $wpdb */
        global $wpdb;

        if (!$wpdb instanceof \wpdb) {
            return [];
        }

        $names = $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'widget\\_%' ORDER BY option_name ASC");

        return array_values(array_map('strval', $names));
    }
}
