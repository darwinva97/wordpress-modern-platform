<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class MediaExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'media';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable() || !function_exists('wp_get_upload_dir')) {
            return $this->emptyExport();
        }

        $uploads = wp_get_upload_dir();
        $baseDir = (string) ($uploads['basedir'] ?? '');
        $attachments = get_posts([
            'numberposts' => -1,
            'orderby' => 'post_name',
            'order' => 'ASC',
            'post_status' => 'inherit',
            'post_type' => 'attachment',
        ]);

        $items = [];

        foreach ($attachments as $attachment) {
            $file = (string) get_post_meta((int) $attachment->ID, '_wp_attached_file', true);
            $source = $baseDir !== '' ? $baseDir . '/' . $file : '';
            $target = $paths->contentPath('media/files/' . $file);

            if ($source !== '' && file_exists($source) && !file_exists($target)) {
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0775, true);
                }
                copy($source, $target);
            }

            $items[] = $this->normalizer()->normalize([
                'alt' => (string) get_post_meta((int) $attachment->ID, '_wp_attachment_image_alt', true),
                'caption' => (string) $attachment->post_excerpt,
                'description' => (string) $attachment->post_content,
                'file' => $file,
                'mime_type' => (string) $attachment->post_mime_type,
                'slug' => (string) $attachment->post_name,
                'title' => (string) $attachment->post_title,
            ]);
        }

        $relative = 'media/library.json';
        $json->write($paths->contentPath($relative), ['items' => $items]);

        return ['files' => [$relative], 'count' => count($items)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable() || !function_exists('wp_get_upload_dir')) {
            return $this->emptyImport();
        }

        $file = $paths->contentPath('media/library.json');
        if (!file_exists($file)) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 1];
        }

        $document = $json->read($file);
        $items = isset($document['items']) && is_array($document['items']) ? $document['items'] : [];
        $uploads = wp_get_upload_dir();
        $baseDir = (string) ($uploads['basedir'] ?? '');
        $report = $this->emptyImport();

        foreach ($items as $item) {
            if (!is_array($item)) {
                $report['skipped']++;
                continue;
            }

            $relativeFile = ltrim((string) ($item['file'] ?? ''), '/');
            $source = $paths->contentPath('media/files/' . $relativeFile);
            $target = $baseDir . '/' . $relativeFile;

            if ($relativeFile === '' || !file_exists($source)) {
                $report['skipped']++;
                continue;
            }

            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            copy($source, $target);

            $existing = $this->findAttachmentByFile($relativeFile);
            $attachmentData = [
                'guid' => (string) ($uploads['baseurl'] ?? '') . '/' . $relativeFile,
                'post_content' => (string) ($item['description'] ?? ''),
                'post_excerpt' => (string) ($item['caption'] ?? ''),
                'post_mime_type' => (string) ($item['mime_type'] ?? mime_content_type($target)),
                'post_name' => (string) ($item['slug'] ?? $this->slug(pathinfo($relativeFile, PATHINFO_FILENAME))),
                'post_status' => 'inherit',
                'post_title' => (string) ($item['title'] ?? pathinfo($relativeFile, PATHINFO_FILENAME)),
            ];

            if ($existing > 0) {
                wp_update_post(['ID' => $existing, ...$attachmentData], true);
                $attachmentId = $existing;
                $report['updated']++;
            } else {
                $inserted = wp_insert_attachment($attachmentData, $target);
                $attachmentId = (int) $inserted;
                $report['created']++;
            }

            update_post_meta($attachmentId, '_wp_attached_file', $relativeFile);
            update_post_meta($attachmentId, '_wp_attachment_image_alt', (string) ($item['alt'] ?? ''));

            if (!function_exists('wp_generate_attachment_metadata') && defined('ABSPATH')) {
                require_once ABSPATH . 'wp-admin/includes/image.php';
            }

            if (function_exists('wp_generate_attachment_metadata')) {
                $metadata = wp_generate_attachment_metadata($attachmentId, $target);
                wp_update_attachment_metadata($attachmentId, $metadata);
            }
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $file = $paths->contentPath('media/library.json');

        if (!file_exists($file)) {
            return $result;
        }

        $document = $json->read($file);
        $items = isset($document['items']) && is_array($document['items']) ? $document['items'] : [];
        $slugs = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                $result->addError('media/library.json', 'Media item must be an object.');
                continue;
            }

            $mediaFile = ltrim((string) ($item['file'] ?? ''), '/');
            if ($mediaFile === '' || !file_exists($paths->contentPath('media/files/' . $mediaFile))) {
                $result->addError('media/library.json', sprintf('Media file is missing: %s', $mediaFile));
            }

            $slug = (string) ($item['slug'] ?? '');
            if ($slug !== '' && isset($slugs[$slug])) {
                $result->addError('media/library.json', sprintf('Duplicate media slug "%s".', $slug));
            }
            $slugs[$slug] = true;
        }

        return $result;
    }

    private function findAttachmentByFile(string $relativeFile): int
    {
        if (!function_exists('get_posts')) {
            return 0;
        }

        $attachments = get_posts([
            'meta_key' => '_wp_attached_file',
            'meta_value' => $relativeFile,
            'numberposts' => 1,
            'post_status' => 'inherit',
            'post_type' => 'attachment',
        ]);

        return isset($attachments[0]) ? (int) $attachments[0]->ID : 0;
    }
}
