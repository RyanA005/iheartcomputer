<?php

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

return [
    'invite_code' => 'replace-me',
    'admin_secret' => 'replace-me-too',
];
