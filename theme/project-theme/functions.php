<?php

declare(strict_types=1);

add_action('after_setup_theme', function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support(
        'html5',
        ['comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script']
    );
    add_theme_support('custom-logo');
    add_theme_support('align-wide');
    register_nav_menus([
        'primary' => __('Primary Menu', 'project-theme'),
        'footer' => __('Footer Menu', 'project-theme'),
    ]);
});

add_action('wp_enqueue_scripts', function (): void {
    $devServer = project_theme_vite_dev_server();

    if ($devServer !== null) {
        wp_enqueue_script('project-theme-vite-client', $devServer . '/@vite/client', [], null, false);
        wp_script_add_data('project-theme-vite-client', 'type', 'module');

        wp_enqueue_script('project-theme-main', $devServer . '/assets/src/main.ts', [], null, false);
        wp_script_add_data('project-theme-main', 'type', 'module');
        return;
    }

    $manifest = project_theme_vite_manifest();
    $entry = $manifest['assets/src/main.ts'] ?? null;

    if (!is_array($entry) || !isset($entry['file'])) {
        return;
    }

    $themeUri = get_stylesheet_directory_uri();
    $themeDir = get_stylesheet_directory();

    if (isset($entry['css']) && is_array($entry['css'])) {
        foreach ($entry['css'] as $index => $cssFile) {
            $cssPath = $themeDir . '/dist/' . ltrim((string) $cssFile, '/');
            wp_enqueue_style(
                'project-theme-' . $index,
                $themeUri . '/dist/' . ltrim((string) $cssFile, '/'),
                [],
                file_exists($cssPath) ? (string) filemtime($cssPath) : null
            );
        }
    }

    $scriptPath = $themeDir . '/dist/' . ltrim((string) $entry['file'], '/');
    wp_enqueue_script(
        'project-theme-main',
        $themeUri . '/dist/' . ltrim((string) $entry['file'], '/'),
        [],
        file_exists($scriptPath) ? (string) filemtime($scriptPath) : null,
        false
    );
    wp_script_add_data('project-theme-main', 'type', 'module');
});

function project_theme_vite_dev_server(): ?string
{
    static $resolved = null;
    static $checked = false;

    if ($checked) {
        return $resolved;
    }

    $checked = true;

    $server = $_ENV['VITE_DEV_SERVER'] ?? $_SERVER['VITE_DEV_SERVER'] ?? getenv('VITE_DEV_SERVER');
    $environment = defined('WP_ENV') ? WP_ENV : (function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production');

    if ($environment !== 'development' || !is_string($server) || $server === '') {
        return $resolved = null;
    }

    if (!function_exists('wp_remote_head')) {
        return $resolved = null;
    }

    $response = wp_remote_head(rtrim($server, '/') . '/@vite/client', [
        'timeout' => 0.5,
        'redirection' => 0,
        'sslverify' => false,
    ]);

    if (is_wp_error($response)) {
        return $resolved = null;
    }

    $statusCode = (int) wp_remote_retrieve_response_code($response);

    if ($statusCode < 200 || $statusCode >= 400) {
        return $resolved = null;
    }

    return $resolved = rtrim($server, '/');
}

/**
 * @return array<string,mixed>
 */
function project_theme_vite_manifest(): array
{
    $manifestPath = get_stylesheet_directory() . '/dist/.vite/manifest.json';

    if (!file_exists($manifestPath)) {
        return [];
    }

    $manifest = json_decode((string) file_get_contents($manifestPath), true);

    return is_array($manifest) ? $manifest : [];
}
