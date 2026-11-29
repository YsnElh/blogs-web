<?php

$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$envValues = [];

if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#') {
            continue;
        }

        if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
            continue;
        }

        $value = trim($matches[2]);
        if (strlen($value) >= 2) {
            $quote = $value[0];
            if (($quote === '"' || $quote === "'") && substr($value, -1) === $quote) {
                $value = substr($value, 1, -1);
            }
        }

        $envValues[$matches[1]] = $value;
    }
}

$getEnvValue = static function (string $name, string $default) use ($envValues): string {
    $systemValue = getenv($name);
    if ($systemValue !== false) {
        return $systemValue;
    }

    return $envValues[$name] ?? $default;
};

define('APP_URL', $getEnvValue('APP_URL', 'http://blogs-web.test'));
define('APP_NAME', $getEnvValue('APP_NAME', 'blogs-web'));
define('DB_HOST', $getEnvValue('DB_HOST', 'localhost'));
define('DB_NAME', $getEnvValue('DB_NAME', 'blogs_app'));
define('DB_PORT', (int) $getEnvValue('DB_PORT', '3306'));
define('DB_USERNAME', $getEnvValue('DB_USERNAME', 'root'));
define('DB_PASSWORD', $getEnvValue('DB_PASSWORD', ''));
define('MAIL_USERNAME', $getEnvValue('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', $getEnvValue('MAIL_PASSWORD', ''));
define('MAIL_HOST', $getEnvValue('MAIL_HOST', ''));
define('MAIL_ENCRYPTION', $getEnvValue('MAIL_ENCRYPTION', 'tls'));
define('MAIL_PORT', (int) $getEnvValue('MAIL_PORT', '587'));
