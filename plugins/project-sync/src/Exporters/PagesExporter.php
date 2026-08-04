<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\BuilderAdapterInterface;
use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class PagesExporter extends AbstractWordPressExporter implements ExporterInterface
{
    /**
     * @param list<BuilderAdapterInterface> $builders
     */
    public function __construct(private readonly array $builders = [])
    {
    }

    public function name(): string
    {
        return 'pages';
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
            'post_type' => 'page',
        ]);

        foreach ($posts as $post) {
            $document = $this->postDocument($post);
            $suffix = '';

            foreach ($this->builders as $builder) {
                if ($builder->canHandlePost((int) $post->ID)) {
                    $document['builder'] = $builder->name();
                    $document[$builder->name()] = $builder->exportPost((int) $post->ID, $document);
                    $suffix = '.' . $builder->name();
                    break;
                }
            }

            $relative = 'pages/' . $document['slug'] . $suffix . '.json';
            $json->write($paths->contentPath($relative), $document);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'pages', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $imported = [];
        $files = $json->listJsonFiles($paths->contentPath('pages'));
        $documents = [];
        $wantedSlugs = [];

        foreach ($files as $file) {
            $document = $json->read($file);
            $documents[] = $document;
            $wantedSlugs[] = (string) ($document['slug'] ?? '');
        }

        $this->deletePostsMissingFromSlugs('page', array_values(array_filter($wantedSlugs)));

        foreach ($documents as $document) {
            $result = $this->upsertPost('page', $document);
            $imported[] = [$result['id'], $document];

            $builderName = (string) ($document['builder'] ?? '');
            foreach ($this->builders as $builder) {
                if ($builder->name() === $builderName && isset($document[$builderName]) && is_array($document[$builderName])) {
                    $builder->importPost($result['id'], $document[$builderName]);
                }
            }

            $result['created'] ? $report['created']++ : $report['updated']++;
        }

        foreach ($imported as [$postId, $document]) {
            $this->setPostParent((int) $postId, 'page', $document);
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $slugs = [];

        foreach ($json->listJsonFiles($paths->contentPath('pages')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);
            $slug = (string) ($document['slug'] ?? '');

            if ($slug === '') {
                $result->addError($relative, 'Page is missing slug.');
            }

            if (isset($slugs[$slug])) {
                $result->addError($relative, sprintf('Duplicate page slug "%s".', $slug));
            }
            $slugs[$slug] = true;

            $builderName = (string) ($document['builder'] ?? '');
            foreach ($this->builders as $builder) {
                if ($builder->name() === $builderName && isset($document[$builderName]) && is_array($document[$builderName])) {
                    foreach ($builder->validatePayload($document[$builderName]) as $message) {
                        $result->addError($relative, $message);
                    }
                }
            }

            if (isset($document['featured_image'])) {
                $mediaPath = $paths->contentPath('media/files/' . ltrim((string) $document['featured_image'], '/'));
                if (!file_exists($mediaPath)) {
                    $result->addWarning($relative, sprintf('Featured image is not present in content/media/files: %s', $document['featured_image']));
                }
            }
        }

        return $result;
    }
}
