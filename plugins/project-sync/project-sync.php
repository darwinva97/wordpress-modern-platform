<?php

/**
 * Plugin Name: Project Sync
 * Description: Git-first content export/import, validation and status for WordPress projects.
 * Version: 0.1.0
 * Author: WordPress Platform
 * Requires PHP: 8.4
 */

declare(strict_types=1);

use WordPressPlatform\ProjectSync\Plugin;

if (!defined('ABSPATH')) {
    exit;
}

$autoloadCandidates = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__, 2) . '/vendor/autoload.php',
    dirname(__DIR__, 4) . '/vendor/autoload.php',
];

foreach ($autoloadCandidates as $autoloadPath) {
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        break;
    }
}

if (class_exists(Plugin::class)) {
    Plugin::boot()->register();
}
