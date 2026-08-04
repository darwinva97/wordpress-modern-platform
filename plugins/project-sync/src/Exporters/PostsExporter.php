<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class PostsExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'posts';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyExport();
        }

        $files = [];
        $posts = get_posts([
            'numberposts' => -1,
            'orderby' => 'post_name',
            'order' => 'ASC',
            'post_status' => 'any',
            'post_type' => 'post',
        ]);

        foreach ($posts as $post) {
            $document = $this->postDocument($post);
            $document['categories'] = wp_get_post_terms((int) $post->ID, 'category', ['fields' => 'slugs']);
            $document['tags'] = wp_get_post_terms((int) $post->ID, 'post_tag', ['fields' => 'slugs']);
            $document = $this->normalizer()->normalize($document);

            $relative = 'posts/' . $document['slug'] . '.json';
            $json->write($paths->contentPath($relative), $document);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'posts', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $files = $json->listJsonFiles($paths->contentPath('posts'));
        $documents = [];
        $wantedSlugs = [];

        foreach ($files as $file) {
            $document = $json->read($file);
            $documents[] = $document;
            $wantedSlugs[] = (string) ($document['slug'] ?? '');
        }

        $this->deletePostsMissingFromSlugs('post', array_values(array_filter($wantedSlugs)));

        foreach ($documents as $document) {
            $result = $this->upsertPost('post', $document);

            if (isset($document['categories']) && is_array($document['categories'])) {
                $this->setPostTermsFromSlugs($result['id'], array_values(array_map('strval', $document['categories'])), 'category');
            }

            if (isset($document['tags']) && is_array($document['tags'])) {
                $this->setPostTermsFromSlugs($result['id'], array_values(array_map('strval', $document['tags'])), 'post_tag');
            }

            $result['created'] ? $report['created']++ : $report['updated']++;
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $slugs = [];

        foreach ($json->listJsonFiles($paths->contentPath('posts')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);
            $slug = (string) ($document['slug'] ?? '');

            if ($slug === '') {
                $result->addError($relative, 'Post is missing slug.');
            }

            if (isset($slugs[$slug])) {
                $result->addError($relative, sprintf('Duplicate post slug "%s".', $slug));
            }
            $slugs[$slug] = true;
        }

        return $result;
    }
}
