<?php

declare(strict_types=1);

defined('WP_DEBUG') || define('WP_DEBUG', (bool) env_value('WP_DEBUG', true));
defined('WP_DEBUG_LOG') || define('WP_DEBUG_LOG', true);
defined('WP_DEBUG_DISPLAY') || define('WP_DEBUG_DISPLAY', true);
defined('SCRIPT_DEBUG') || define('SCRIPT_DEBUG', (bool) env_value('SCRIPT_DEBUG', true));
defined('SAVEQUERIES') || define('SAVEQUERIES', (bool) env_value('SAVEQUERIES', false));

