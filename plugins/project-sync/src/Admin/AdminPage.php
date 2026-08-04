<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Admin;

use Throwable;
use WordPressPlatform\ProjectSync\Service\ProjectSync;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final readonly class AdminPage
{
    public function __construct(private ProjectSync $sync)
    {
    }

    public function register(): void
    {
        add_management_page(
            'Project Sync',
            'Project Sync',
            'manage_options',
            'project-sync',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access Project Sync.', 'project-sync'));
        }

        $message = null;
        $validation = null;
        $status = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('project_sync_action');
            $action = sanitize_text_field((string) ($_POST['project_sync_action'] ?? ''));

            try {
                [$message, $validation, $status] = $this->runAction($action);
            } catch (Throwable $throwable) {
                $message = ['type' => 'error', 'text' => $throwable->getMessage()];
            }
        }

        echo '<div class="wrap">';
        echo '<h1>Project Sync</h1>';

        if (is_array($message)) {
            printf(
                '<div class="notice notice-%s"><p>%s</p></div>',
                esc_attr((string) $message['type']),
                esc_html((string) $message['text'])
            );
        }

        echo '<p>Content directory: <code>content/</code></p>';
        echo '<form method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">';
        wp_nonce_field('project_sync_action');
        $this->button('export', 'Export');
        $this->button('import', 'Import');
        $this->button('status', 'Status');
        $this->button('validate', 'Validate');
        $this->button('flush', 'Flush');
        echo '</form>';

        if ($status !== null) {
            $this->renderStatus($status);
        }

        if ($validation instanceof ValidationResult) {
            $this->renderValidation($validation);
        }

        echo '</div>';
    }

    /**
     * @return array{0:array{type:string,text:string},1:?ValidationResult,2:?array{new:list<string>,deleted:list<string>,modified:list<string>}}
     */
    private function runAction(string $action): array
    {
        return match ($action) {
            'export' => $this->exportAction(),
            'import' => $this->importAction(),
            'status' => [
                ['type' => 'info', 'text' => 'Status generated.'],
                null,
                $this->sync->status(),
            ],
            'validate' => $this->validateAction(),
            'flush' => $this->flushAction(),
            default => [
                ['type' => 'error', 'text' => 'Unknown Project Sync action.'],
                null,
                null,
            ],
        };
    }

    /**
     * @return array{0:array{type:string,text:string},1:null,2:null}
     */
    private function exportAction(): array
    {
        $this->sync->export();

        return [
            ['type' => 'success', 'text' => 'Export completed.'],
            null,
            null,
        ];
    }

    /**
     * @return array{0:array{type:string,text:string},1:?ValidationResult,2:null}
     */
    private function importAction(): array
    {
        $this->sync->import();
        $this->sync->flush();

        return [
            ['type' => 'success', 'text' => 'Import completed and caches flushed.'],
            null,
            null,
        ];
    }

    /**
     * @return array{0:array{type:string,text:string},1:ValidationResult,2:null}
     */
    private function validateAction(): array
    {
        $validation = $this->sync->validate();

        return [
            [
                'type' => $validation->hasErrors() ? 'error' : 'success',
                'text' => $validation->hasErrors() ? 'Validation found errors.' : 'Project content is valid.',
            ],
            $validation,
            null,
        ];
    }

    /**
     * @return array{0:array{type:string,text:string},1:null,2:null}
     */
    private function flushAction(): array
    {
        $this->sync->flush();

        return [
            ['type' => 'success', 'text' => 'Caches flushed.'],
            null,
            null,
        ];
    }

    private function button(string $action, string $label): void
    {
        printf(
            '<button class="button button-secondary" name="project_sync_action" value="%s" type="submit">%s</button>',
            esc_attr($action),
            esc_html($label)
        );
    }

    /**
     * @param array{new:list<string>,deleted:list<string>,modified:list<string>} $status
     */
    private function renderStatus(array $status): void
    {
        echo '<h2>Status</h2>';

        if ($status['new'] === [] && $status['deleted'] === [] && $status['modified'] === []) {
            echo '<p>No changes.</p>';
            return;
        }

        foreach ($status as $label => $files) {
            echo '<h3>' . esc_html(ucfirst($label)) . '</h3><ul>';
            foreach ($files as $file) {
                echo '<li><code>' . esc_html($file) . '</code></li>';
            }
            echo '</ul>';
        }
    }

    private function renderValidation(ValidationResult $validation): void
    {
        echo '<h2>Validation</h2>';

        foreach (['errors' => $validation->errors(), 'warnings' => $validation->warnings()] as $label => $items) {
            if ($items === []) {
                continue;
            }

            echo '<h3>' . esc_html(ucfirst($label)) . '</h3><ul>';
            foreach ($items as $item) {
                echo '<li><code>' . esc_html($item['path']) . '</code> ' . esc_html($item['message']) . '</li>';
            }
            echo '</ul>';
        }
    }
}
