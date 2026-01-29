<?php
function load_env(string $path): array {
    if (!file_exists($path)) {
        return [];
    }
    $data = parse_ini_file($path, false, INI_SCANNER_TYPED);
    return $data ?: [];
}

function env_value(array $env, string $key, $default = null) {
    if (isset($env[$key])) {
        return $env[$key];
    }
    $value = getenv($key);
    return $value !== false ? $value : $default;
}
