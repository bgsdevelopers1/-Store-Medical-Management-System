<?php
declare(strict_types=1);

/**
 * Load environment variables from a .env file without overwriting
 * variables already set by the host environment (e.g., Render).
 */
function loadEnvFile(?string $filePath = null): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $path = $filePath ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $name = trim(substr($trimmed, 0, $eqPos));
        $value = trim(substr($trimmed, $eqPos + 1));

        if ($name === '') {
            continue;
        }

        // Strip matching surrounding quotes
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        // Never overwrite already-defined non-empty runtime environment variables
        $existingGetenv = getenv($name);
        $hasExisting = ($existingGetenv !== false && $existingGetenv !== '')
            || (isset($_ENV[$name]) && $_ENV[$name] !== '')
            || (isset($_SERVER[$name]) && $_SERVER[$name] !== '');

        if (!$hasExisting) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

/**
 * Retrieve the first non-empty environment variable among candidate names.
 * Supports both CF_* and CLOUDFLARE_* prefixes seamlessly.
 */
function envVar(string ...$names): string
{
    loadEnvFile();
    foreach ($names as $name) {
        $val = getenv($name);
        if ($val !== false && trim((string) $val) !== '') {
            return trim((string) $val);
        }
        if (isset($_ENV[$name]) && trim((string) $_ENV[$name]) !== '') {
            return trim((string) $_ENV[$name]);
        }
        if (isset($_SERVER[$name]) && trim((string) $_SERVER[$name]) !== '') {
            return trim((string) $_SERVER[$name]);
        }
    }
    return '';
}

loadEnvFile();
