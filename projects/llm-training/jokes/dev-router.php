<?php

/**
 * Router for `php -S`. Apache uses data/.htaccess instead.
 * The built-in server ignores .htaccess, so without this script
 * data/jokes would be downloadable.
 *
 *   php -S localhost:8080 projects/llm-training/jokes/dev-router.php
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

function dev_router_norm(string $uri): string
{
    $uri = rawurldecode($uri);
    $uri = str_replace('\\', '/', $uri);
    $parts = [];
    foreach (explode('/', $uri) as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $part;
    }

    return '/' . implode('/', $parts);
}

function dev_router_forbid(): void
{
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "forbidden\n";
}

$uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = dev_router_norm(is_string($uri) ? $uri : '/');
$lower = strtolower($path);
$first = explode('/', trim($lower, '/'))[0] ?? '';

if ($first === 'data' || str_contains($lower, '/.env') || str_ends_with($lower, '.env') || str_contains($lower, '.sqlite')) {
    dev_router_forbid();
    return true;
}

$blocked = [
    '/projects/llm-training/jokes/dev-router.php',
    '/projects/llm-training/jokes/setup.php',
    '/projects/llm-training/jokes/lib.php',
];
if (in_array($lower, $blocked, true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "not found\n";
    return true;
}

$root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
if ($root !== false) {
    $candidate = $root . $path;
    $real = realpath($candidate);
    $data = realpath($root . '/data');
    if ($real !== false && $data !== false && ($real === $data || str_starts_with($real, $data . DIRECTORY_SEPARATOR))) {
        dev_router_forbid();
        return true;
    }
    if ($real !== false && $real !== $root && !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
        dev_router_forbid();
        return true;
    }
}

return false;
