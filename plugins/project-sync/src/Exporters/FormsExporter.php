<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class FormsExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'forms';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyExport();
        }

        $files = [];
        $forms = get_posts([
            'numberposts' => -1,
            'orderby' => 'post_name',
            'order' => 'ASC',
            'post_status' => 'any',
            'post_type' => 'wpcf7_contact_form',
        ]);

        foreach ($forms as $form) {
            $document = $this->postDocument($form);
            $document['contact_form_7'] = [
                'additional_settings' => get_post_meta((int) $form->ID, '_additional_settings', true),
                'form' => get_post_meta((int) $form->ID, '_form', true),
                'mail' => get_post_meta((int) $form->ID, '_mail', true),
                'mail_2' => get_post_meta((int) $form->ID, '_mail_2', true),
                'messages' => get_post_meta((int) $form->ID, '_messages', true),
            ];

            $relative = 'forms/' . $document['slug'] . '.json';
            $json->write($paths->contentPath($relative), $this->normalizer()->normalize($document));
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'forms', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!$this->wpAvailable()) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();
        $files = $json->listJsonFiles($paths->contentPath('forms'));
        $documents = [];
        $wantedSlugs = [];

        foreach ($files as $file) {
            $document = $json->read($file);
            $documents[] = $document;
            $wantedSlugs[] = (string) ($document['slug'] ?? '');
        }

        $this->deletePostsMissingFromSlugs('wpcf7_contact_form', array_values(array_filter($wantedSlugs)));

        foreach ($documents as $document) {
            $result = $this->upsertPost('wpcf7_contact_form', $document);

            foreach ((array) ($document['contact_form_7'] ?? []) as $metaKey => $value) {
                update_post_meta($result['id'], '_' . $metaKey, $value);
            }

            $result['created'] ? $report['created']++ : $report['updated']++;
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();

        foreach ($json->listJsonFiles($paths->contentPath('forms')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);

            if (!isset($document['slug'])) {
                $result->addError($relative, 'Form is missing slug.');
            }

            if (!isset($document['contact_form_7']) && (($document['type'] ?? '') === 'wpcf7_contact_form')) {
                $result->addWarning($relative, 'Contact Form 7 form has no contact_form_7 payload.');
            }
        }

        return $result;
    }
}
