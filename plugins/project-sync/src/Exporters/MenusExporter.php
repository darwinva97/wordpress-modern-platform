<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class MenusExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'menus';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('wp_get_nav_menus')) {
            return $this->emptyExport();
        }

        $files = [];
        $menus = wp_get_nav_menus(['orderby' => 'slug']);

        foreach ($menus as $menu) {
            $items = wp_get_nav_menu_items((int) $menu->term_id, ['order' => 'ASC', 'orderby' => 'menu_order']) ?: [];
            $documents = [];

            foreach ($items as $item) {
                $documents[] = $this->normalizer()->normalize([
                    'classes' => array_values(array_filter((array) $item->classes)),
                    'description' => (string) $item->description,
                    'object' => (string) $item->object,
                    'object_slug' => $this->objectSlug((string) $item->object, (int) $item->object_id),
                    'order' => (int) $item->menu_order,
                    'parent_title' => $this->parentMenuTitle((int) $item->menu_item_parent),
                    'target' => (string) $item->target,
                    'title' => (string) $item->title,
                    'type' => (string) $item->type,
                    'url' => (string) $item->url,
                    'xfn' => (string) $item->xfn,
                ]);
            }

            $relative = 'menus/' . $menu->slug . '.json';
            $json->write($paths->contentPath($relative), [
                'items' => $documents,
                'name' => (string) $menu->name,
                'slug' => (string) $menu->slug,
            ]);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'menus', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('wp_get_nav_menu_object') || !function_exists('wp_update_nav_menu_item')) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $files = $json->listJsonFiles($paths->contentPath('menus'));
        $wantedMenus = [];

        foreach ($files as $file) {
            $document = $json->read($file);
            $slug = (string) ($document['slug'] ?? pathinfo($file, PATHINFO_FILENAME));
            $name = (string) ($document['name'] ?? $slug);
            $wantedMenus[$slug] = true;
            $menu = wp_get_nav_menu_object($slug);

            if (!$menu) {
                $created = wp_create_nav_menu($name);
                if ($created instanceof \WP_Error) {
                    $report['skipped']++;
                    continue;
                }
                $menuId = (int) $created;
                $report['created']++;
            } else {
                $menuId = (int) $menu->term_id;
                wp_update_nav_menu_object($menuId, ['menu-name' => $name, 'slug' => $slug]);
                $report['updated']++;
            }

            foreach ((array) wp_get_nav_menu_items($menuId) as $existingItem) {
                if (isset($existingItem->ID)) {
                    wp_delete_post((int) $existingItem->ID, true);
                }
            }

            $items = isset($document['items']) && is_array($document['items']) ? $document['items'] : [];
            $createdItems = [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    $report['skipped']++;
                    continue;
                }

                $itemTitle = (string) ($item['title'] ?? '');
                $parentId = isset($item['parent_title'], $createdItems[(string) $item['parent_title']])
                    ? $createdItems[(string) $item['parent_title']]
                    : 0;

                $menuItemId = wp_update_nav_menu_item($menuId, 0, [
                    'menu-item-classes' => implode(' ', array_map('strval', (array) ($item['classes'] ?? []))),
                    'menu-item-description' => (string) ($item['description'] ?? ''),
                    'menu-item-object' => (string) ($item['object'] ?? ''),
                    'menu-item-object-id' => $this->resolveObjectId((string) ($item['object'] ?? ''), (string) ($item['object_slug'] ?? '')),
                    'menu-item-parent-id' => $parentId,
                    'menu-item-position' => (int) ($item['order'] ?? 0),
                    'menu-item-status' => 'publish',
                    'menu-item-target' => (string) ($item['target'] ?? ''),
                    'menu-item-title' => $itemTitle,
                    'menu-item-type' => (string) ($item['type'] ?? 'custom'),
                    'menu-item-url' => (string) ($item['url'] ?? ''),
                    'menu-item-xfn' => (string) ($item['xfn'] ?? ''),
                ]);

                if (!is_wp_error($menuItemId)) {
                    $createdItems[$itemTitle] = (int) $menuItemId;
                }
            }
        }

        foreach ((array) wp_get_nav_menus() as $menu) {
            if (!isset($wantedMenus[(string) $menu->slug])) {
                wp_delete_nav_menu((int) $menu->term_id);
            }
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();

        foreach ($json->listJsonFiles($paths->contentPath('menus')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);

            if (!isset($document['slug'])) {
                $result->addError($relative, 'Menu is missing slug.');
            }

            $titles = [];
            foreach ((array) ($document['items'] ?? []) as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $title = (string) ($item['title'] ?? '');
                if ($title === '') {
                    $result->addError($relative, 'Menu item is missing title.');
                }

                if (isset($item['parent_title']) && !isset($titles[(string) $item['parent_title']])) {
                    $result->addWarning($relative, sprintf('Menu item "%s" references a parent title that appears later or is missing.', $title));
                }

                $titles[$title] = true;
            }
        }

        return $result;
    }

    private function objectSlug(string $object, int $objectId): ?string
    {
        if ($objectId <= 0) {
            return null;
        }

        if (in_array($object, ['page', 'post'], true) && function_exists('get_post_field')) {
            $slug = get_post_field('post_name', $objectId);

            return is_string($slug) ? $slug : null;
        }

        if (function_exists('get_term')) {
            $term = get_term($objectId, $object);
            if ($term instanceof \WP_Term) {
                return (string) $term->slug;
            }
        }

        return null;
    }

    private function resolveObjectId(string $object, string $slug): int
    {
        if ($slug === '') {
            return 0;
        }

        if (in_array($object, ['page', 'post'], true) && function_exists('get_page_by_path')) {
            $post = get_page_by_path($slug, 'OBJECT', $object);

            return $post instanceof \WP_Post ? (int) $post->ID : 0;
        }

        if (function_exists('get_term_by')) {
            $term = get_term_by('slug', $slug, $object);

            return $term instanceof \WP_Term ? (int) $term->term_id : 0;
        }

        return 0;
    }

    private function parentMenuTitle(int $menuItemId): ?string
    {
        if ($menuItemId <= 0 || !function_exists('get_post')) {
            return null;
        }

        $post = get_post($menuItemId);

        return $post instanceof \WP_Post ? (string) $post->post_title : null;
    }
}
