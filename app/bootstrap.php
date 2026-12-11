<?php
declare(strict_types=1);

if (!defined('BENUTI_ROOT')) {
    http_response_code(403);
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', BENUTI_ROOT . '/storage/logs/php-error.log');
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Bucharest');

require BENUTI_ROOT . '/vendor/autoload.php';
require BENUTI_ROOT . '/app/helpers.php';
