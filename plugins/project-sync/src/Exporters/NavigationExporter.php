<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class NavigationExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'navigation';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_nav_menu_locations') || !function_exists('wp_get_nav_menu_object')) {
            return $this->emptyExport();
        }

        $files = [];
        $locations = get_nav_menu_locations();

        foreach ($locations as $location => $menuId) {
            $menu = wp_get_nav_menu_object((int) $menuId);
            if (!$menu) {
                continue;
            }

            $relative = 'navigation/' . $location . '.json';
            $json->write($paths->contentPath($relative), [
                'menu' => (string) $menu->slug,
                'theme_location' => (string) $location,
            ]);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'navigation', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_theme_mod') || !function_exists('set_theme_mod') || !function_exists('wp_get_nav_menu_object')) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $locations = (array) get_theme_mod('nav_menu_locations', []);

        foreach ($json->listJsonFiles($paths->contentPath('navigation')) as $file) {
            $document = $json->read($file);
            $location = (string) ($document['theme_location'] ?? pathinfo($file, PATHINFO_FILENAME));
            $menuSlug = (string) ($document['menu'] ?? '');
            $menu = $menuSlug !== '' ? wp_get_nav_menu_object($menuSlug) : null;

            if (!$menu) {
                $report['skipped']++;
                continue;
            }

            $locations[$location] = (int) $menu->term_id;
            $report['updated']++;
        }

        set_theme_mod('nav_menu_locations', $locations);

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();

        foreach ($json->listJsonFiles($paths->contentPath('navigation')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);
            $menu = (string) ($document['menu'] ?? '');

            if ($menu === '') {
                $result->addError($relative, 'Navigation mapping is missing menu.');
                continue;
            }

            if (!file_exists($paths->contentPath('menus/' . $menu . '.json'))) {
                $result->addError($relative, sprintf('Navigation references missing menu "%s".', $menu));
            }
        }

        return $result;
    }
}
