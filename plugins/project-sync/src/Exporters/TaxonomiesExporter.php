<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class TaxonomiesExporter extends AbstractWordPressExporter implements ExporterInterface
{
    /**
     * @var array<string,string>
     */
    private array $taxonomies = [
        'category' => 'categories',
        'post_tag' => 'tags',
    ];

    public function name(): string
    {
        return 'taxonomies';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_terms')) {
            return $this->emptyExport();
        }

        $files = [];

        foreach ($this->taxonomies as $taxonomy => $fileName) {
            $terms = get_terms([
                'hide_empty' => false,
                'orderby' => 'slug',
                'order' => 'ASC',
                'taxonomy' => $taxonomy,
            ]);

            if ($terms instanceof \WP_Error) {
                continue;
            }

            $items = [];
            foreach ($terms as $term) {
                $parent = null;
                if ((int) $term->parent > 0) {
                    $parentTerm = get_term((int) $term->parent, $taxonomy);
                    $parent = $parentTerm instanceof \WP_Term ? (string) $parentTerm->slug : null;
                }

                $items[] = $this->normalizer()->normalize([
                    'description' => (string) $term->description,
                    'name' => (string) $term->name,
                    'parent' => $parent,
                    'slug' => (string) $term->slug,
                    'taxonomy' => $taxonomy,
                ]);
            }

            $relative = 'taxonomies/' . $fileName . '.json';
            $json->write($paths->contentPath($relative), ['items' => $items, 'taxonomy' => $taxonomy]);
            $files[] = $relative;
        }

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('term_exists') || !function_exists('wp_insert_term')) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $pendingParents = [];
        $wantedTerms = [];

        foreach ($this->taxonomies as $taxonomy => $fileName) {
            $file = $paths->contentPath('taxonomies/' . $fileName . '.json');
            if (!file_exists($file)) {
                $report['skipped']++;
                continue;
            }

            $document = $json->read($file);
            $items = isset($document['items']) && is_array($document['items']) ? $document['items'] : [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $slug = (string) ($item['slug'] ?? '');
                $wantedTerms[$taxonomy][] = $slug;
                $name = (string) ($item['name'] ?? $slug);
                $exists = term_exists($slug, $taxonomy);
                $args = [
                    'description' => (string) ($item['description'] ?? ''),
                    'slug' => $slug,
                ];

                if ($exists && is_array($exists)) {
                    wp_update_term((int) $exists['term_id'], $taxonomy, ['name' => $name, ...$args]);
                    $report['updated']++;
                    $termId = (int) $exists['term_id'];
                } else {
                    $created = wp_insert_term($name, $taxonomy, $args);
                    if (function_exists('is_wp_error') && is_wp_error($created)) {
                        continue;
                    }
                    $report['created']++;
                    $termId = is_array($created) ? (int) $created['term_id'] : 0;
                }

                if (isset($item['parent'])) {
                    $pendingParents[] = [$termId, $taxonomy, (string) $item['parent']];
                }
            }
        }

        foreach ($pendingParents as [$termId, $taxonomy, $parentSlug]) {
            $parent = term_exists($parentSlug, $taxonomy);
            if (is_array($parent)) {
                wp_update_term((int) $termId, (string) $taxonomy, ['parent' => (int) $parent['term_id']]);
            }
        }

        foreach ($wantedTerms as $taxonomy => $slugs) {
            $this->deleteTermsMissingFromSlugs((string) $taxonomy, array_values(array_filter($slugs)));
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();

        foreach ($this->taxonomies as $taxonomy => $fileName) {
            $file = $paths->contentPath('taxonomies/' . $fileName . '.json');
            if (!file_exists($file)) {
                continue;
            }

            $document = $json->read($file);
            $items = isset($document['items']) && is_array($document['items']) ? $document['items'] : [];
            $slugs = [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    $result->addError('taxonomies/' . $fileName . '.json', 'Taxonomy item must be an object.');
                    continue;
                }

                $slug = (string) ($item['slug'] ?? '');
                if ($slug === '') {
                    $result->addError('taxonomies/' . $fileName . '.json', 'Term is missing slug.');
                    continue;
                }

                if (isset($slugs[$slug])) {
                    $result->addError('taxonomies/' . $fileName . '.json', sprintf('Duplicate %s slug "%s".', $taxonomy, $slug));
                }

                $slugs[$slug] = true;
            }
        }

        return $result;
    }

    /**
     * @param list<string> $wantedSlugs
     */
    private function deleteTermsMissingFromSlugs(string $taxonomy, array $wantedSlugs): void
    {
        if (!function_exists('get_terms') || !function_exists('wp_delete_term')) {
            return;
        }

        if ($taxonomy === 'category' && $wantedSlugs !== [] && function_exists('update_option')) {
            $default = term_exists($wantedSlugs[0], 'category');
            if (is_array($default)) {
                update_option('default_category', (int) $default['term_id']);
            }
        }

        $wanted = array_fill_keys($wantedSlugs, true);
        $terms = get_terms([
            'hide_empty' => false,
            'taxonomy' => $taxonomy,
        ]);

        if ($terms instanceof \WP_Error) {
            return;
        }

        foreach ($terms as $term) {
            if (!isset($wanted[(string) $term->slug])) {
                wp_delete_term((int) $term->term_id, $taxonomy);
            }
        }
    }
}
