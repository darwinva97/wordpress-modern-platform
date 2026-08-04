<?php

declare(strict_types=1);

$uploadsDriver = (string) env_value('UPLOADS_DRIVER', 'local');

if ($uploadsDriver !== 'local') {
    defined('S3_UPLOADS_BUCKET') || define('S3_UPLOADS_BUCKET', (string) env_value('S3_UPLOADS_BUCKET'));
    defined('S3_UPLOADS_REGION') || define('S3_UPLOADS_REGION', (string) env_value('S3_UPLOADS_REGION', 'auto'));
    defined('S3_UPLOADS_KEY') || define('S3_UPLOADS_KEY', (string) env_value('S3_UPLOADS_KEY'));
    defined('S3_UPLOADS_SECRET') || define('S3_UPLOADS_SECRET', (string) env_value('S3_UPLOADS_SECRET'));

    $endpoint = env_value('S3_UPLOADS_ENDPOINT');
    if (is_string($endpoint) && $endpoint !== '') {
        defined('S3_UPLOADS_ENDPOINT') || define('S3_UPLOADS_ENDPOINT', $endpoint);
    }

    defined('S3_UPLOADS_USE_INSTANCE_PROFILE') || define('S3_UPLOADS_USE_INSTANCE_PROFILE', false);
    defined('S3_UPLOADS_USE_PATH_STYLE_ENDPOINT') || define(
        'S3_UPLOADS_USE_PATH_STYLE_ENDPOINT',
        (bool) env_value('S3_UPLOADS_USE_PATH_STYLE_ENDPOINT', true)
    );
}

