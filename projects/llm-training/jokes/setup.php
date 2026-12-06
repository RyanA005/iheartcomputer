<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/lib.php';

$dir = jokes_data_dir();
if (jokes_path_is_web_exposed($dir)) {
    fwrite(STDERR, "refusing: that data directory would be web-readable\n");
    exit(1);
}
if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
    fwrite(STDERR, "cannot create $dir\n");
    exit(1);
}

$configPath = $dir . '/config.php';
if (!is_file($configPath)) {
    $admin = getenv('JOKES_ADMIN_SECRET');
    if (!is_string($admin) || $admin === '') {
        $admin = bin2hex(random_bytes(18));
    }
    if (!jokes_secret_ok($admin)) {
        fwrite(STDERR, "admin secret must be at least 12 characters\n");
        exit(1);
    }
    $php = <<<PHP
<?php

if (PHP_SAPI !== 'cli' && realpath((string) (\$_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

return [
    'admin_secret' => %s,
];

PHP;
    $body = sprintf($php, var_export($admin, true));
    if (file_put_contents($configPath, $body) === false) {
        fwrite(STDERR, "could not write config\n");
        exit(1);
    }
    @chmod($configPath, 0600);
    echo "wrote config\n";
    echo "admin secret: $admin\n";
} else {
    echo "config already exists\n";
}

$pool = $dir . '/pool.jsonl';
$example = __DIR__ . '/pool.example.jsonl';
if (!is_file($pool)) {
    if (!is_file($example) || !copy($example, $pool)) {
        fwrite(STDERR, "could not copy the example pool\n");
        exit(1);
    }
    @chmod($pool, 0600);
    echo "copied example pool (fake, not for training)\n";
} else {
    echo "pool already exists\n";
}

echo "data dir: $dir\n";
