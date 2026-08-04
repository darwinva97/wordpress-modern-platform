<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Exporters;

use WordPressPlatform\ProjectSync\Contracts\ExporterInterface;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;
use WordPressPlatform\ProjectSync\Validation\ValidationResult;

final class UsersExporter extends AbstractWordPressExporter implements ExporterInterface
{
    public function name(): string
    {
        return 'users';
    }

    public function export(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('get_users')) {
            return $this->emptyExport();
        }

        $files = [];
        $users = get_users([
            'orderby' => 'login',
            'order' => 'ASC',
        ]);

        foreach ($users as $user) {
            $document = $this->normalizer()->normalize([
                'description' => (string) get_user_meta((int) $user->ID, 'description', true),
                'display_name' => (string) $user->display_name,
                'email' => (string) $user->user_email,
                'first_name' => (string) get_user_meta((int) $user->ID, 'first_name', true),
                'last_name' => (string) get_user_meta((int) $user->ID, 'last_name', true),
                'login' => (string) $user->user_login,
                'roles' => array_values(array_map('strval', (array) $user->roles)),
                'url' => (string) $user->user_url,
            ]);

            $relative = 'users/' . $document['login'] . '.json';
            $json->write($paths->contentPath($relative), $document);
            $files[] = $relative;
        }

        $this->pruneStaleJson($paths, $json, 'users', $files);

        return ['files' => $files, 'count' => count($files)];
    }

    public function import(ProjectPaths $paths, JsonFile $json): array
    {
        if (!function_exists('username_exists') || !function_exists('wp_update_user')) {
            return $this->emptyImport();
        }

        $report = $this->emptyImport();

        foreach ($json->listJsonFiles($paths->contentPath('users')) as $file) {
            $document = $json->read($file);
            $login = (string) ($document['login'] ?? '');
            $email = (string) ($document['email'] ?? '');

            if ($login === '' || $email === '') {
                $report['skipped']++;
                continue;
            }

            $userId = (int) username_exists($login);
            $created = false;

            if ($userId === 0) {
                $createdUser = wp_create_user($login, wp_generate_password(32, true), $email);
                if ($createdUser instanceof \WP_Error) {
                    $report['skipped']++;
                    continue;
                }
                $userId = (int) $createdUser;
                $created = true;
            }

            wp_update_user([
                'ID' => $userId,
                'description' => (string) ($document['description'] ?? ''),
                'display_name' => (string) ($document['display_name'] ?? $login),
                'first_name' => (string) ($document['first_name'] ?? ''),
                'last_name' => (string) ($document['last_name'] ?? ''),
                'user_email' => $email,
                'user_url' => (string) ($document['url'] ?? ''),
            ]);

            $user = get_user_by('id', $userId);
            if ($user instanceof \WP_User) {
                $roles = array_map('strval', (array) ($document['roles'] ?? []));
                $user->set_role($roles[0] ?? 'subscriber');
                foreach (array_slice($roles, 1) as $role) {
                    $user->add_role($role);
                }
            }

            $created ? $report['created']++ : $report['updated']++;
        }

        return $report;
    }

    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult
    {
        $result = new ValidationResult();
        $logins = [];
        $emails = [];

        foreach ($json->listJsonFiles($paths->contentPath('users')) as $file) {
            $document = $json->read($file);
            $relative = $this->relative($paths->contentDir(), $file);
            $login = (string) ($document['login'] ?? '');
            $email = (string) ($document['email'] ?? '');

            if ($login === '') {
                $result->addError($relative, 'User is missing login.');
            }

            if ($email === '') {
                $result->addError($relative, 'User is missing email.');
            }

            if ($login !== '' && isset($logins[$login])) {
                $result->addError($relative, sprintf('Duplicate user login "%s".', $login));
            }

            if ($email !== '' && isset($emails[$email])) {
                $result->addError($relative, sprintf('Duplicate user email "%s".', $email));
            }

            $logins[$login] = true;
            $emails[$email] = true;
        }

        return $result;
    }
}
