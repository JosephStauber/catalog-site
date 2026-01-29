<?php
require_once __DIR__ . '/env.php';

$env = load_env(__DIR__ . '/../.env');
define('DEMO_MODE', filter_var(env_value($env, 'DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN));

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
if ($isHttps) {
    ini_set('session.cookie_secure', '1');
}

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/demo.php';
require_once __DIR__ . '/helpers.php';
