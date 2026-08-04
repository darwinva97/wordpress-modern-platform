<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Builders;

use WordPressPlatform\ProjectSync\Contracts\BuilderAdapterInterface;
use WordPressPlatform\ProjectSync\Support\ArrayNormalizer;
use WordPressPlatform\ProjectSync\Support\JsonFile;

final readonly class ElementorBuilder implements BuilderAdapterInterface
{
    public function __construct(private JsonFile $json)
    {
    }

    public function name(): string
    {
        return 'elementor';
    }

    public function canHandlePost(int $postId): bool
    {
        if (!function_exists('get_post_meta')) {
            return false;
        }

        return get_post_meta($postId, '_elementor_edit_mode', true) === 'builder'
            || (string) get_post_meta($postId, '_elementor_data', true) !== '';
    }

    /**
     * @param array<string,mixed> $document
     *
     * @return array<string,mixed>
     */
    public function exportPost(int $postId, array $document): array
    {
        $rawData = function_exists('get_post_meta') ? get_post_meta($postId, '_elementor_data', true) : '';
        $pageSettings = function_exists('get_post_meta') ? get_post_meta($postId, '_elementor_page_settings', true) : [];

        $data = is_string($rawData) && $rawData !== '' ? json_decode($rawData, true) : [];
        $data = is_array($data) ? $data : [];
        $pageSettings = is_array($pageSettings) ? $pageSettings : [];

        return [
            'data' => $this->normalizeElementorTree($data),
            'edit_mode' => 'builder',
            'page_settings' => $this->normalizer()->normalize($pageSettings),
            'version' => function_exists('get_post_meta') ? (string) get_post_meta($postId, '_elementor_version', true) : null,
        ];
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function importPost(int $postId, array $payload): void
    {
        if (!function_exists('update_post_meta')) {
            return;
        }

        $data = $this->normalizeElementorTree($payload['data'] ?? []);

        update_post_meta($postId, '_elementor_edit_mode', (string) ($payload['edit_mode'] ?? 'builder'));
        update_post_meta($postId, '_elementor_data', wp_slash($this->json::encode($data)));
        update_post_meta($postId, '_elementor_page_settings', $payload['page_settings'] ?? []);

        if (isset($payload['version'])) {
            update_post_meta($postId, '_elementor_version', (string) $payload['version']);
        }

        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
    }

    /**
     * @param array<string,mixed> $payload
     *
     * @return list<string>
     */
    public function validatePayload(array $payload): array
    {
        $errors = [];

        if (!isset($payload['data']) || !is_array($payload['data'])) {
            $errors[] = 'Elementor payload must contain a data array.';
        }

        return $errors;
    }

    /**
     * @param mixed $nodes
     *
     * @return mixed
     */
    private function normalizeElementorTree(mixed $nodes, string $path = 'root'): mixed
    {
        if (!is_array($nodes)) {
            return $nodes;
        }

        if ($this->isElementorNode($nodes)) {
            $nodes = $this->normalizeElementorNode($nodes, $path);
        }

        $normalized = [];

        foreach ($nodes as $key => $value) {
            if ($key === 'id' || $key === '_id') {
                $signature = $nodes;
                unset($signature['id'], $signature['_id']);
                $normalized[$key] = substr(sha1($path . JsonFile::encode(['node' => $signature])), 0, 7);
                continue;
            }

            if (is_string($key) && in_array($key, $this->volatileKeys(), true)) {
                continue;
            }

            $normalized[$key] = $this->normalizeElementorTree($value, $path . '.' . (string) $key);
        }

        return JsonFile::sortKeys($normalized);
    }

    /**
     * @param array<string,mixed> $node
     *
     * @return array<string,mixed>
     */
    private function normalizeElementorNode(array $node, string $path): array
    {
        if (($node['elType'] ?? null) !== 'section' || !isset($node['elements']) || !is_array($node['elements'])) {
            return $node;
        }

        $columnIndexes = [];

        foreach ($node['elements'] as $index => $child) {
            if (is_array($child) && ($child['elType'] ?? null) === 'column') {
                $columnIndexes[] = $index;
            }
        }

        $count = count($columnIndexes);

        if ($count === 0) {
            return $node;
        }

        $baseSize = intdiv(100, $count);
        $remainder = 100 % $count;

        foreach ($columnIndexes as $position => $index) {
            $child = $node['elements'][$index];

            if (!is_array($child)) {
                continue;
            }

            $settings = isset($child['settings']) && is_array($child['settings']) ? $child['settings'] : [];

            if (!array_key_exists('_column_size', $settings)) {
                $settings['_column_size'] = $baseSize + ($position < $remainder ? 1 : 0);
            }

            $child['settings'] = $settings;
            $node['elements'][$index] = $child;
        }

        return $node;
    }

    /**
     * @param array<string,mixed> $node
     */
    private function isElementorNode(array $node): bool
    {
        return array_key_exists('elType', $node) || array_key_exists('widgetType', $node);
    }

    private function normalizer(): ArrayNormalizer
    {
        return new ArrayNormalizer($this->volatileKeys());
    }

    /**
     * @return list<string>
     */
    private function volatileKeys(): array
    {
        return [
            '_element_id',
            '_elementor_css',
            '_elementor_controls_usage',
            '_elementor_page_assets',
            '_timestamp',
            'created',
            'created_at',
            'edit_last',
            'guid',
            'modified',
            'updated',
            'updated_at',
        ];
    }
}
