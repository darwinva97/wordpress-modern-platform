<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\ArrayNormalizer;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class OptionsExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'options';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_option')) {
            return $this->emptyExport();
        }

        $files = [];
        $documents = [
            'options/site.json' => [
                'blogdescription' => get_option('blogdescription'),
                'blogname' => get_option('blogname'),
                'date_format' => get_option('date_format'),
                'start_of_week' => get_option('start_of_week'),
                'time_format' => get_option('time_format'),
                'timezone_string' => get_option('timezone_string'),
            ],
            'options/reading.json' => [
                'page_for_posts' => $this->pageSlug((int) get_option('page_for_posts')),
                'page_on_front' => $this->pageSlug((int) get_option('page_on_front')),
                'posts_per_page' => (int) get_option('posts_per_page'),
                'show_on_front' => get_option('show_on_front'),
            ],
            'options/permalinks.json' => [
                'category_base' => get_option('category_base'),
                'permalink_structure' => get_option('permalink_structure'),
                'tag_base' => get_option('tag_base'),
            ],
            'options/theme.json' => $this->themeOptions(),
        ];

        $normalizer = new ArrayNormalizer(['custom_css_post_id', 'nav_menu_locations']);

        foreach ($documents as $relative => $document) {
            $json->write($paths->contentPath($relative), $normalizer->normalize($document));
            $files[] = $relative;
        }

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('update_option')) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();

        foreach (['site', 'permalinks'] as $name) {
            $file = $paths->contentPath('options/' . $name . '.json');
            if (!file_exists($file)) {
                $report['skipped']++;
                continue;
            }

            foreach ($json->read($file) as $key => $value) {
                update_option((string) $key, $value);
                $report['updated']++;
            }
        }

        $readingFile = $paths->contentPath('options/reading.json');
        if (file_exists($readingFile)) {
            $reading = $json->read($readingFile);
            update_option('show_on_front', $reading['show_on_front'] ?? 'posts');
            update_option('posts_per_page', (int) ($reading['posts_per_page'] ?? 10));
            update_option('page_on_front', $this->pageId((string) ($reading['page_on_front'] ?? '')));
            update_option('page_for_posts', $this->pageId((string) ($reading['page_for_posts'] ?? '')));
            $report['updated'] += 4;
        }

        $themeFile = $paths->contentPath('options/theme.json');
        if (file_exists($themeFile)) {
            $theme = $json->read($themeFile);
            $stylesheet = (string) ($theme['stylesheet'] ?? '');

            if ($stylesheet !== '' && function_exists('switch_theme')) {
                switch_theme($stylesheet);
                $report['updated']++;
            }

            if ($stylesheet !== '' && isset($theme['theme_mods']) && is_array($theme['theme_mods'])) {
                update_option('theme_mods_' . $stylesheet, $theme['theme_mods']);
                $report['updated']++;
            }
        }

        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $readingFile = $paths->contentPath('options/reading.json');

        if (!file_exists($readingFile)) {
            return $result;
        }

        $reading = $json->read($readingFile);
        foreach (['page_on_front', 'page_for_posts'] as $key) {
            $slug = (string) ($reading[$key] ?? '');
            if ($slug !== '' && !file_exists($paths->contentPath('pages/' . $slug . '.json')) && !file_exists($paths->contentPath('pages/' . $slug . '.elementor.json'))) {
                $result->addError('options/reading.json', sprintf('Reading option %s references missing page "%s".', $key, $slug));
            }
        }

        return $result;
    }

    private function pageSlug(int $postId): ?string
    {
        if ($postId <= 0 || !function_exists('get_post_field')) {
            return null;
        }

        $slug = get_post_field('post_name', $postId);

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    private function pageId(string $slug): int
    {
        if ($slug === '' || !function_exists('get_page_by_path')) {
            return 0;
        }

        $page = get_page_by_path($slug, 'OBJECT', 'page');

        return $page instanceof \WP_Post ? (int) $page->ID : 0;
    }

    /**
     * @return array<string,mixed>
     */
    private function themeOptions(): array
    {
        $stylesheet = function_exists('get_stylesheet') ? get_stylesheet() : '';
        $themeMods = $stylesheet !== '' ? get_option('theme_mods_' . $stylesheet, []) : [];

        return [
            'stylesheet' => $stylesheet,
            'template' => function_exists('get_template') ? get_template() : $stylesheet,
            'theme_mods' => is_array($themeMods) ? $themeMods : [],
        ];
    }
}
