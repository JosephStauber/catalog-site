<?php
require_once __DIR__ . '/env.php';

function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $env = load_env(__DIR__ . '/../.env');
    $host = env_value($env, 'DB_HOST', 'localhost');
    $name = env_value($env, 'DB_NAME', 'catalog');
    $user = env_value($env, 'DB_USER', 'root');
    $pass = env_value($env, 'DB_PASS', '');
    $charset = env_value($env, 'DB_CHARSET', 'utf8mb4');

    $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}
