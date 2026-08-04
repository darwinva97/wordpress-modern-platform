<?php

declare(strict_types=1);

use WordPressPlatform\ProjectSync\Plugin;

$rootDir = __DIR__;
$errors = [];
$messages = [];
$requiredExtensions = ['curl', 'dom', 'json', 'mbstring', 'mysqli', 'openssl', 'zip'];

foreach ($requiredExtensions as $extension) {
    if (!extension_loaded($extension)) {
        $errors[] = 'Missing PHP extension: ' . $extension;
    }
}

if (PHP_VERSION_ID < 80400) {
    $errors[] = 'PHP 8.4 or newer is required. Current version: ' . PHP_VERSION;
}

foreach ([$rootDir, $rootDir . '/web/app/uploads', $rootDir . '/content'] as $path) {
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }

    if (!is_writable($path)) {
        $errors[] = 'Path is not writable: ' . $path;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    $input = [
        'APP_NAME' => trim((string) ($_POST['app_name'] ?? 'WordPress Modern Platform')),
        'WP_ENV' => trim((string) ($_POST['wp_env'] ?? 'production')),
        'WP_HOME' => rtrim(trim((string) ($_POST['wp_home'] ?? '')), '/'),
        'DB_NAME' => trim((string) ($_POST['db_name'] ?? '')),
        'DB_USER' => trim((string) ($_POST['db_user'] ?? '')),
        'DB_PASSWORD' => (string) ($_POST['db_password'] ?? ''),
        'DB_HOST' => trim((string) ($_POST['db_host'] ?? 'localhost')),
        'DB_PREFIX' => trim((string) ($_POST['db_prefix'] ?? 'wp_')),
        'WP_ADMIN_USER' => trim((string) ($_POST['admin_user'] ?? 'admin')),
        'WP_ADMIN_PASSWORD' => (string) ($_POST['admin_password'] ?? ''),
        'WP_ADMIN_EMAIL' => trim((string) ($_POST['admin_email'] ?? '')),
    ];

    foreach (['WP_HOME', 'DB_NAME', 'DB_USER', 'DB_HOST', 'WP_ADMIN_USER', 'WP_ADMIN_PASSWORD', 'WP_ADMIN_EMAIL'] as $key) {
        if ($input[$key] === '') {
            $errors[] = 'Missing required field: ' . $key;
        }
    }

    if ($errors === []) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $connection = mysqli_connect($input['DB_HOST'], $input['DB_USER'], $input['DB_PASSWORD'], $input['DB_NAME']);

        if (!$connection) {
            $errors[] = 'Database connection failed: ' . mysqli_connect_error();
        } else {
            mysqli_close($connection);
        }
    }

    if ($errors === []) {
        file_put_contents($rootDir . '/.env', build_env_file($input));
        $messages[] = '.env created.';

        require_once $rootDir . '/web/wp-config.php';
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/theme.php';

        if (!is_blog_installed()) {
            wp_install(
                $input['APP_NAME'],
                $input['WP_ADMIN_USER'],
                $input['WP_ADMIN_EMAIL'],
                true,
                '',
                $input['WP_ADMIN_PASSWORD']
            );
            $messages[] = 'WordPress installed.';
        }

        switch_theme('project-theme');
        activate_plugin('project-sync/project-sync.php');
        if (file_exists(WP_CONTENT_DIR . '/plugins/elementor/elementor.php')) {
            activate_plugin('elementor/elementor.php');
        }

        if (class_exists(Plugin::class)) {
            $sync = Plugin::makeSync();
            $sync->import();
            $sync->flush();
            $messages[] = 'content/ imported and caches flushed.';
        }

        $messages[] = 'Installation complete. Delete install.php after verifying the site.';
    }
}

function build_env_file(array $input): string
{
    $salts = [
        'AUTH_KEY',
        'SECURE_AUTH_KEY',
        'LOGGED_IN_KEY',
        'NONCE_KEY',
        'AUTH_SALT',
        'SECURE_AUTH_SALT',
        'LOGGED_IN_SALT',
        'NONCE_SALT',
    ];

    $lines = [
        'APP_NAME=' . env_quote($input['APP_NAME']),
        'WP_ENV=' . env_quote($input['WP_ENV']),
        'WP_HOME=' . env_quote($input['WP_HOME']),
        'WP_SITEURL=' . env_quote($input['WP_HOME'] . '/wp'),
        'WP_DEFAULT_THEME=project-theme',
        'DB_NAME=' . env_quote($input['DB_NAME']),
        'DB_USER=' . env_quote($input['DB_USER']),
        'DB_PASSWORD=' . env_quote($input['DB_PASSWORD']),
        'DB_HOST=' . env_quote($input['DB_HOST']),
        'DB_PREFIX=' . env_quote($input['DB_PREFIX']),
        'WP_DEBUG=false',
        'SCRIPT_DEBUG=false',
        'PROJECT_SYNC_CONTENT_DIR=content',
        'UPLOADS_DRIVER=local',
    ];

    foreach ($salts as $salt) {
        $lines[] = $salt . '=' . env_quote(bin2hex(random_bytes(32)));
    }

    return implode("\n", $lines) . "\n";
}

function env_quote(string $value): string
{
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install WordPress Modern Platform</title>
    <style>
        body{font-family:system-ui,sans-serif;margin:0;background:#fafaf9;color:#18181b}
        main{max-width:760px;margin:0 auto;padding:40px 20px}
        label{display:block;font-weight:600;margin-top:14px}
        input,select{box-sizing:border-box;width:100%;padding:10px;border:1px solid #d4d4d8;background:#fff}
        button{margin-top:20px;padding:11px 16px;border:0;background:#095cad;color:#fff;font-weight:700}
        .notice{padding:12px 14px;margin:14px 0;border-left:4px solid #095cad;background:#fff}
        .error{border-left-color:#b91c1c}
    </style>
</head>
<body>
<main>
    <h1>Install WordPress Modern Platform</h1>

    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES); ?></div>
    <?php endforeach; ?>

    <?php foreach ($messages as $message): ?>
        <div class="notice"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
    <?php endforeach; ?>

    <form method="post">
        <label>Site name <input name="app_name" value="WordPress Modern Platform"></label>
        <label>Environment
            <select name="wp_env">
                <option value="production">production</option>
                <option value="staging">staging</option>
                <option value="development">development</option>
            </select>
        </label>
        <label>Site URL <input name="wp_home" placeholder="https://example.com" required></label>
        <label>Database host <input name="db_host" value="localhost" required></label>
        <label>Database name <input name="db_name" required></label>
        <label>Database user <input name="db_user" required></label>
        <label>Database password <input name="db_password" type="password"></label>
        <label>Table prefix <input name="db_prefix" value="wp_"></label>
        <label>Admin user <input name="admin_user" value="admin" required></label>
        <label>Admin email <input name="admin_email" type="email" required></label>
        <label>Admin password <input name="admin_password" type="password" required></label>
        <button type="submit">Install</button>
    </form>
</main>
</body>
</html>

