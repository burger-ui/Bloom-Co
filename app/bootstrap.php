<?php
declare(strict_types=1);

const BLOOMCO_ROOT = __DIR__ . '/..';
const BLOOMCO_APP = __DIR__;
const BLOOMCO_PUBLIC = BLOOMCO_ROOT . '/public';

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('zend.exception_ignore_args', '1');
    if (is_writable(BLOOMCO_ROOT . '/storage/logs')) {
        ini_set('error_log', BLOOMCO_ROOT . '/storage/logs/php.log');
    }
    header('X-Content-Type-Options: nosniff');
}

require_once BLOOMCO_APP . '/config/application.php';
require_once BLOOMCO_APP . '/config/database.php';
require_once BLOOMCO_APP . '/support/auth.php';
require_once BLOOMCO_APP . '/support/images.php';
