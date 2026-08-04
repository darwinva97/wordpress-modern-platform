<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$rootDir = dirname(__DIR__);

if (class_exists(Dotenv::class) && file_exists($rootDir . '/.env')) {
    Dotenv::createImmutable($rootDir)->safeLoad();
}

if (!function_exists('env_value')) {
    function env_value(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

$webrootDir = $rootDir . '/web';
$wpDir = $webrootDir . '/wp';

defined('WP_ENV') || define('WP_ENV', (string) env_value('WP_ENV', 'development'));
defined('WP_HOME') || define('WP_HOME', rtrim((string) env_value('WP_HOME', 'http://localhost:8080'), '/'));
defined('WP_SITEURL') || define('WP_SITEURL', (string) env_value('WP_SITEURL', WP_HOME . '/wp'));

defined('CONTENT_DIR') || define('CONTENT_DIR', '/app');
defined('WP_CONTENT_DIR') || define('WP_CONTENT_DIR', $webrootDir . CONTENT_DIR);
defined('WP_CONTENT_URL') || define('WP_CONTENT_URL', WP_HOME . CONTENT_DIR);

defined('DB_NAME') || define('DB_NAME', (string) env_value('DB_NAME', 'wordpress'));
defined('DB_USER') || define('DB_USER', (string) env_value('DB_USER', 'wordpress'));
defined('DB_PASSWORD') || define('DB_PASSWORD', (string) env_value('DB_PASSWORD', 'wordpress'));
defined('DB_HOST') || define('DB_HOST', (string) env_value('DB_HOST', 'mariadb'));
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');
defined('DB_COLLATE') || define('DB_COLLATE', '');

defined('AUTH_KEY') || define('AUTH_KEY', (string) env_value('AUTH_KEY', 'change-me-auth-key'));
defined('SECURE_AUTH_KEY') || define('SECURE_AUTH_KEY', (string) env_value('SECURE_AUTH_KEY', 'change-me-secure-auth-key'));
defined('LOGGED_IN_KEY') || define('LOGGED_IN_KEY', (string) env_value('LOGGED_IN_KEY', 'change-me-logged-in-key'));
defined('NONCE_KEY') || define('NONCE_KEY', (string) env_value('NONCE_KEY', 'change-me-nonce-key'));
defined('AUTH_SALT') || define('AUTH_SALT', (string) env_value('AUTH_SALT', 'change-me-auth-salt'));
defined('SECURE_AUTH_SALT') || define('SECURE_AUTH_SALT', (string) env_value('SECURE_AUTH_SALT', 'change-me-secure-auth-salt'));
defined('LOGGED_IN_SALT') || define('LOGGED_IN_SALT', (string) env_value('LOGGED_IN_SALT', 'change-me-logged-in-salt'));
defined('NONCE_SALT') || define('NONCE_SALT', (string) env_value('NONCE_SALT', 'change-me-nonce-salt'));

defined('DISALLOW_FILE_EDIT') || define('DISALLOW_FILE_EDIT', true);
defined('AUTOMATIC_UPDATER_DISABLED') || define('AUTOMATIC_UPDATER_DISABLED', true);
defined('WP_POST_REVISIONS') || define('WP_POST_REVISIONS', 10);
defined('EMPTY_TRASH_DAYS') || define('EMPTY_TRASH_DAYS', 7);

$table_prefix = (string) env_value('DB_PREFIX', 'wp_');

$environmentConfig = __DIR__ . '/environments/' . WP_ENV . '.php';
if (file_exists($environmentConfig)) {
    require_once $environmentConfig;
}

require_once __DIR__ . '/uploads.php';

defined('ABSPATH') || define('ABSPATH', $wpDir . '/');

