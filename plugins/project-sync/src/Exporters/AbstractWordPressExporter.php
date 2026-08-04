<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use RuntimeException;
use WordPressPlatform\ProjectSync\Support\ArrayNormalizer;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

abstract class AbstractWordPressExporter
{
    protected function wpAvailable(): bool
    {
        return function_exists('get_posts') && function_exists('wp_insert_post');
    }

    /**
     * @return array{files:list<string>,count:int}
     */
    protected function emptyExport(): array
    {
        return ['files' => [], 'count' => 0];
    }

    /**
     * @return array{created:int,updated:int,skipped:int}
     */
    protected function emptyImport(): array
    {
        return ['created' => 0, 'updated' => 0, 'skipped' => 0];
    }

    protected function ok(): ValidationResult
    {
        return new ValidationResult();
    }

    /**
     * @return array<string,mixed>
     */
    protected function postDocument(\WP_Post $post): array
    {
        $postId = (int) $post->ID;
        $parentSlug = null;

        if ((int) $post->post_parent > 0 && function_exists('get_post_field')) {
            $parentSlug = get_post_field('post_name', (int) $post->post_parent);
        }

        $document = [
            'content' => (string) $post->post_content,
            'excerpt' => (string) $post->post_excerpt,
            'featured_image' => $this->featuredImagePath($postId),
            'menu_order' => (int) $post->menu_order,
            'parent' => is_string($parentSlug) ? $parentSlug : null,
            'slug' => (string) $post->post_name,
            'status' => (string) $post->post_status,
            'template' => function_exists('get_post_meta') ? (string) get_post_meta($postId, '_wp_page_template', true) : null,
            'title' => function_exists('get_the_title') ? html_entity_decode((string) get_the_title($postId), ENT_QUOTES) : (string) $post->post_title,
            'type' => (string) $post->post_type,
        ];

        return $this->normalizer()->normalize($document);
    }

    /**
     * @param array<string,mixed> $document
     *
     * @return array{id:int,created:bool}
     */
    protected function upsertPost(string $postType, array $document): array
    {
        if (!$this->wpAvailable()) {
            return ['id' => 0, 'created' => false];
        }

        $slug = (string) ($document['slug'] ?? '');
        if ($slug === '') {
            throw new RuntimeException(sprintf('Missing slug for %s import.', $postType));
        }

        $existing = function_exists('get_page_by_path')
            ? get_page_by_path($slug, 'OBJECT', $postType)
            : null;

        $postData = [
            'post_content' => (string) ($document['content'] ?? ''),
            'post_excerpt' => (string) ($document['excerpt'] ?? ''),
            'post_name' => $slug,
            'post_status' => (string) ($document['status'] ?? 'publish'),
            'post_title' => (string) ($document['title'] ?? $slug),
            'post_type' => $postType,
        ];

        if (isset($document['menu_order'])) {
            $postData['menu_order'] = (int) $document['menu_order'];
        }

        if ($existing instanceof \WP_Post) {
            $result = wp_update_post(['ID' => $existing->ID, ...$postData], true);
            $created = false;
        } else {
            $result = wp_insert_post($postData, true);
            $created = true;
        }

        if (function_exists('is_wp_error') && is_wp_error($result)) {
            throw new RuntimeException($result->get_error_message());
        }

        if ($result instanceof \WP_Error) {
            throw new RuntimeException($result->get_error_message());
        }

        $postId = (int) $result;

        if (isset($document['template']) && function_exists('update_post_meta')) {
            update_post_meta($postId, '_wp_page_template', (string) $document['template']);
        }

        return ['id' => $postId, 'created' => $created];
    }

    /**
     * @param array<string,mixed> $document
     */
    protected function setPostParent(int $postId, string $postType, array $document): void
    {
        if (!isset($document['parent']) || !function_exists('get_page_by_path')) {
            return;
        }

        $parent = get_page_by_path((string) $document['parent'], 'OBJECT', $postType);
        if ($parent instanceof \WP_Post) {
            wp_update_post(['ID' => $postId, 'post_parent' => $parent->ID]);
        }
    }

    /**
     * @param list<string> $slugs
     */
    protected function setPostTermsFromSlugs(int $postId, array $slugs, string $taxonomy): void
    {
        if (!function_exists('wp_set_object_terms')) {
            return;
        }

        wp_set_object_terms($postId, $slugs, $taxonomy, false);
    }

    protected function slug(string $value): string
    {
        if (function_exists('sanitize_title')) {
            return sanitize_title($value);
        }

        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: '';

        return trim($slug, '-');
    }

    protected function relative(string $baseDir, string $file): string
    {
        return ltrim(str_replace(rtrim($baseDir, '/'), '', $file), '/');
    }

    /**
     * @param list<string> $producedFiles
     */
    protected function pruneStaleJson(ProjectPaths $paths, JsonFile $json, string $subdir, array $producedFiles): void
    {
        $produced = array_fill_keys($producedFiles, true);

        foreach ($json->listJsonFiles($paths->contentPath($subdir)) as $file) {
            $relative = $this->relative($paths->contentDir(), $file);
            if (!isset($produced[$relative])) {
                unlink($file);
            }
        }
    }

    /**
     * @param list<string> $wantedSlugs
     */
    protected function deletePostsMissingFromSlugs(string $postType, array $wantedSlugs): void
    {
        if (!$this->wpAvailable() || !function_exists('wp_delete_post')) {
            return;
        }

        $wanted = array_fill_keys($wantedSlugs, true);
        $posts = get_posts([
            'numberposts' => -1,
            'post_status' => 'any',
            'post_type' => $postType,
        ]);

        foreach ($posts as $post) {
            if (!isset($wanted[(string) $post->post_name])) {
                wp_delete_post((int) $post->ID, true);
            }
        }
    }

    protected function normalizer(): ArrayNormalizer
    {
        return new ArrayNormalizer([
            'ID',
            'comment_count',
            'comment_status',
            'filter',
            'guid',
            'ping_status',
            'pinged',
            'post_author',
            'post_date',
            'post_date_gmt',
            'post_modified',
            'post_modified_gmt',
            'post_password',
            'post_parent',
            'post_mime_type',
            'to_ping',
        ]);
    }

    private function featuredImagePath(int $postId): ?string
    {
        if (!function_exists('get_post_thumbnail_id') || !function_exists('get_post_meta')) {
            return null;
        }

        $attachmentId = (int) get_post_thumbnail_id($postId);
        if ($attachmentId === 0) {
            return null;
        }

        $file = get_post_meta($attachmentId, '_wp_attached_file', true);

        return is_string($file) && $file !== '' ? $file : null;
    }
}
