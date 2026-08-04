<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\BuilderAdapterInterface;
use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class TemplatesExporter extends AbstractWordPressExporter implements ExporterInterface
{
    /**
     * @param list<BuilderAdapterInterface> $builders
     */
    public function __construct(private readonly array $builders = [])
    {
    }

    public function name(): string
    {
        return 'templates';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyExport();
        }

        $files = [];
        $templates = get_posts([
            'numberposts' => -1,
            'orderby' => 'post_name',
            'order' => 'ASC',
            'post_status' => 'any',
            'post_type' => 'elementor_library',
        ]);

        foreach ($templates as $template) {
            $document = $this->postDocument($template);
            $document['template_type'] = (string) get_post_meta((int) $template->ID, '_elementor_template_type', true);

            if ($document['template_type'] === 'kit') {
                continue;
            }

            foreach ($this->builders as $builder) {
                if ($builder->canHandlePost((int) $template->ID)) {
                    $document['builder'] = $builder->name();
                    $document[$builder->name()] = $builder->exportPost((int) $template->ID, $document);
                    break;
                }
            }

            $relative = 'templates/' . $document['slug'] . '.json';
            $json->write($paths->contentPath($relative), $document);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'templates', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $files = $json->listJsonFiles($paths->contentPath('templates'));
        $documents = [];
        $wantedSlugs = [];

        foreach ($files as $file) {
            $document = $json->read($file);
            $documents[] = $document;
            $wantedSlugs[] = (string) ($document['slug'] ?? '');
        }

        $this->deleteTemplatesMissingFromSlugs(array_values(array_filter($wantedSlugs)));

        foreach ($documents as $document) {
            $result = $this->upsertPost('elementor_library', $document);

            if (isset($document['template_type']) && function_exists('update_post_meta')) {
                update_post_meta($result['id'], '_elementor_template_type', (string) $document['template_type']);
            }

            $builderName = (string) ($document['builder'] ?? '');
            foreach ($this->builders as $builder) {
                if ($builder->name() === $builderName && isset($document[$builderName]) && is_array($document[$builderName])) {
                    $builder->importPost($result['id'], $document[$builderName]);
                }
            }

            $result['created'] ? $report['created']++ : $report['updated']++;
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();

        foreach ($json->listJsonFiles($paths->contentPath('templates')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);

            if (!isset($document['slug'])) {
                $result->addError($relative, 'Template is missing slug.');
            }

            if (!isset($document['template_type'])) {
                $result->addWarning($relative, 'Template does not define template_type.');
            }
        }

        return $result;
    }

    /**
     * @param list<string> $wantedSlugs
     */
    private function deleteTemplatesMissingFromSlugs(array $wantedSlugs): void
    {
        if (!$this->wpAvailable() || !function_exists('wp_delete_post')) {
            return;
        }

        $wanted = array_fill_keys($wantedSlugs, true);
        $templates = get_posts([
            'numberposts' => -1,
            'post_status' => 'any',
            'post_type' => 'elementor_library',
        ]);

        foreach ($templates as $template) {
            $templateType = function_exists('get_post_meta')
                ? (string) get_post_meta((int) $template->ID, '_elementor_template_type', true)
                : '';

            if ($templateType === 'kit') {
                continue;
            }

            if (!isset($wanted[(string) $template->post_name])) {
                wp_delete_post((int) $template->ID, true);
            }
        }
    }
}
