<?php

/**
 * Joke pair ratings. Files only: pool, append-only ratings, raters, throttle.
 * No database. Data lives in data/jokes, which Apache denies.
 */

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

function jokes_repo_root(): string
{
    return dirname(__DIR__, 3);
}

function jokes_base(): string
{
    return '/projects/llm-training/jokes';
}

function jokes_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function jokes_normalize_path(string $path): string
{
    $absolute = str_starts_with($path, '/');
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $part;
    }
    $out = ($absolute ? '/' : '') . implode('/', $parts);

    return $out === '' ? '/' : $out;
}

function jokes_data_dir(): string
{
    $env = getenv('JOKES_DATA_DIR');
    if (is_string($env) && $env !== '') {
        if (!str_starts_with($env, '/')) {
            $env = jokes_repo_root() . '/' . $env;
        }

        return rtrim(jokes_normalize_path($env), '/');
    }

    return jokes_repo_root() . '/data/jokes';
}

function jokes_path_is_web_exposed(string $path): bool
{
    $root = realpath(jokes_repo_root());
    if ($root === false) {
        return true;
    }
    $root = rtrim($root, '/');
    $norm = jokes_normalize_path($path);
    $cursor = $norm;
    $rest = [];
    while ($cursor !== '/' && $cursor !== '' && realpath($cursor) === false) {
        $rest[] = basename($cursor);
        $next = dirname($cursor);
        if ($next === $cursor) {
            break;
        }
        $cursor = $next;
    }
    $base = realpath($cursor);
    if ($base !== false) {
        $norm = rtrim($base, '/') . ($rest === [] ? '' : '/' . implode('/', array_reverse($rest)));
    }
    $norm = rtrim($norm, '/');
    $data = $root . '/data';
    if ($norm === $data || str_starts_with($norm, $data . '/')) {
        return false;
    }
    if ($norm === $root || str_starts_with($norm, $root . '/')) {
        return true;
    }

    return false;
}

function jokes_ensure_dir(): ?string
{
    $dir = jokes_data_dir();
    if (jokes_path_is_web_exposed($dir)) {
        return 'joke data directory is inside the web root. use data/jokes or a path outside the checkout.';
    }
    if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
        return 'cannot create data/jokes. the php user needs to write data/.';
    }
    if (!is_writable($dir)) {
        return 'data/jokes is not writable by php.';
    }

    return null;
}

function jokes_secret_ok(string $secret): bool
{
    if (strlen($secret) < 12 || strlen($secret) > 200) {
        return false;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $secret) === 1) {
        return false;
    }
    $low = strtolower($secret);
    if (str_contains($low, 'replace-me') || str_contains($low, 'changeme')) {
        return false;
    }
    foreach (['password', 'admin-secret', 'invite-code', 'secret'] as $bad) {
        if ($low === $bad) {
            return false;
        }
    }

    return true;
}

/**
 * @return array{invite_code: string, admin_secret: string, configured: bool}
 */
function jokes_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }

    $file = [];
    $path = jokes_data_dir() . '/config.php';
    if (is_file($path)) {
        $loaded = require $path;
        if (is_array($loaded)) {
            $file = $loaded;
        }
    }

    $inviteEnv = getenv('JOKES_INVITE_CODE');
    $adminEnv = getenv('JOKES_ADMIN_SECRET');
    $invite = is_string($inviteEnv) && $inviteEnv !== ''
        ? $inviteEnv
        : (string) ($file['invite_code'] ?? '');
    $admin = is_string($adminEnv) && $adminEnv !== ''
        ? $adminEnv
        : (string) ($file['admin_secret'] ?? '');

    $cfg = [
        'invite_code' => $invite,
        'admin_secret' => $admin,
        'configured' => jokes_secret_ok($invite)
            && jokes_secret_ok($admin)
            && !hash_equals(hash('sha256', $invite, true), hash('sha256', $admin, true)),
    ];

    return $cfg;
}

function jokes_same_secret(string $given, string $want): bool
{
    return hash_equals(hash('sha256', $want, true), hash('sha256', $given, true));
}

function jokes_https(): bool
{
    $https = (string) ($_SERVER['HTTPS'] ?? '');
    if ($https !== '' && $https !== 'off' && $https !== '0') {
        return true;
    }
    $fwd = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($fwd === 'https') {
        return true;
    }
    $cf = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');

    return $cf !== '' && str_contains($cf, 'https');
}

function jokes_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('ihc_jokes');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 14,
        'path' => jokes_base(),
        'secure' => jokes_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function jokes_boot(): ?string
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: same-origin');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');

    $dir = jokes_data_dir();
    if (jokes_path_is_web_exposed($dir)) {
        return 'joke data directory is inside the web root. use data/jokes or a path outside the checkout.';
    }
    if (!jokes_config()['configured']) {
        return 'joke ratings are not configured. add data/jokes/config.php (see the readme).';
    }
    $dirError = jokes_ensure_dir();
    if ($dirError !== null) {
        return $dirError;
    }
    jokes_session_start();

    return null;
}

function jokes_end(): void
{
    echo "    </main>\n  </div>\n</body>\n</html>\n";
}

function jokes_fail_page(string $message): void
{
    require_once jokes_repo_root() . '/assets/_layout.php';
    http_response_code(500);
    new_render_header('Joke ratings - IHEARTCOMPUTER', 'Joke ratings', '<meta name="robots" content="noindex, nofollow">');
    echo '<p class="muted">' . jokes_h($message) . '</p>';
    jokes_end();
    exit;
}

function jokes_redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function jokes_csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function jokes_csrf_ok(): bool
{
    $got = (string) ($_POST['csrf'] ?? '');
    $want = (string) ($_SESSION['csrf'] ?? '');

    return $got !== '' && $want !== '' && hash_equals($want, $got);
}

function jokes_take_flash(): string
{
    $msg = (string) ($_SESSION['flash'] ?? '');
    unset($_SESSION['flash']);

    return $msg;
}

/**
 * @return array{id: string, name: string}|null
 */
function jokes_normalize_rater(string $raw): ?array
{
    $name = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    if ($name === '' || strlen($name) > 32) {
        return null;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
        return null;
    }
    $id = strtolower($name);
    $id = preg_replace('/\s+/', '-', $id) ?? '';
    $id = preg_replace('/[^a-z0-9._-]/', '', $id) ?? '';
    $id = trim($id, '.-_');
    if (strlen($id) < 2 || strlen($id) > 24) {
        return null;
    }

    return ['id' => $id, 'name' => $name];
}

/**
 * @return array{id: string, name: string}|null
 */
function jokes_rater(): ?array
{
    if (empty($_SESSION['adult']) || !is_string($_SESSION['rater_id'] ?? null)) {
        return null;
    }
    $id = $_SESSION['rater_id'];
    $name = is_string($_SESSION['rater_name'] ?? null) ? $_SESSION['rater_name'] : $id;

    return ['id' => $id, 'name' => $name];
}

function jokes_is_admin(): bool
{
    return !empty($_SESSION['jokes_admin']);
}

function jokes_ip_key(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = 'none';
    }
    $salt = jokes_config()['admin_secret'];

    return substr(hash('sha256', $ip . '|' . $salt), 0, 24);
}

/**
 * @param callable(array<string, mixed>): array<string, mixed> $fn
 */
function jokes_update_json(string $path, callable $fn): bool
{
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        return false;
    }
    try {
        if (!flock($fh, LOCK_EX)) {
            return false;
        }
        $raw = stream_get_contents($fh);
        $data = [];
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $next = $fn($data);
        if (!is_array($next)) {
            return false;
        }
        $json = json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            return false;
        }
        rewind($fh);
        if (!ftruncate($fh, 0)) {
            return false;
        }
        if (fwrite($fh, $json . "\n") === false) {
            return false;
        }
        fflush($fh);
        @chmod($path, 0600);

        return true;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function jokes_throttle(string $bucket, int $max, int $window, bool $record): bool
{
    $now = time();
    $allowed = false;
    $ok = jokes_update_json(jokes_data_dir() . '/throttle.json', function (array $data) use ($bucket, $max, $window, $record, $now, &$allowed): array {
        $kept = [];
        foreach ($data as $key => $hits) {
            if (!is_string($key) || !is_array($hits)) {
                continue;
            }
            $keepFor = $key === $bucket ? $window : 86400;
            $fresh = [];
            foreach ($hits as $ts) {
                $stamp = is_int($ts) ? $ts : (is_numeric($ts) ? (int) $ts : 0);
                if ($stamp > $now - $keepFor) {
                    $fresh[] = $stamp;
                }
            }
            if ($fresh !== []) {
                $kept[$key] = $fresh;
            }
        }
        $hits = $kept[$bucket] ?? [];
        if (count($hits) >= $max) {
            $kept[$bucket] = array_slice($hits, -$max);
            $allowed = false;

            return $kept;
        }
        $allowed = true;
        if ($record) {
            $hits[] = $now;
            $kept[$bucket] = $hits;
        } elseif ($hits === []) {
            unset($kept[$bucket]);
        } else {
            $kept[$bucket] = $hits;
        }

        return $kept;
    });

    return $ok && $allowed;
}

function jokes_throttle_clear(string $bucket): void
{
    jokes_update_json(jokes_data_dir() . '/throttle.json', function (array $data) use ($bucket): array {
        unset($data[$bucket]);

        return $data;
    });
}

function jokes_utf8(string $value): bool
{
    return preg_match('//u', $value) === 1;
}

/**
 * @return array{ok: bool, error: string, jokes: list<array<string, mixed>>}
 */
function jokes_parse_pool(string $raw): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'jokes' => []];
    if (strlen($raw) > 2_000_000) {
        return $fail('file is over 2 MB.');
    }
    if ($raw !== '' && !jokes_utf8($raw)) {
        return $fail('file is not utf-8.');
    }
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
    $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
    $jokes = [];
    $seen = [];
    $n = 0;
    foreach ($lines as $line) {
        $n++;
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (strlen($line) > 20000) {
            return $fail('line ' . $n . ' is too long.');
        }
        $row = json_decode($line, true);
        if (!is_array($row)) {
            return $fail('line ' . $n . ' is not a JSON object.');
        }
        foreach (['id', 'prompt_id', 'topic', 'prompt', 'sample_idx', 'text', 'tags'] as $key) {
            if (!array_key_exists($key, $row)) {
                return $fail('line ' . $n . ' is missing ' . $key . '.');
            }
        }
        $id = trim((string) $row['id']);
        $promptId = trim((string) $row['prompt_id']);
        if (preg_match('/^[A-Za-z0-9_.:-]{1,80}$/', $id) !== 1) {
            return $fail('line ' . $n . ' has a bad id.');
        }
        if (preg_match('/^[A-Za-z0-9_.:-]{1,80}$/', $promptId) !== 1) {
            return $fail('line ' . $n . ' has a bad prompt_id.');
        }
        if (isset($seen[$id])) {
            return $fail('duplicate id on line ' . $n . '.');
        }
        $seen[$id] = true;
        $topic = trim((string) $row['topic']);
        $prompt = trim((string) $row['prompt']);
        $text = trim((string) $row['text']);
        if (strlen($topic) > 120 || strlen($prompt) > 4000 || strlen($text) > 4000 || $prompt === '' || $text === '') {
            return $fail('line ' . $n . ' has a bad prompt or text.');
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $topic . $prompt . $text) === 1) {
            return $fail('line ' . $n . ' has a control character.');
        }
        $idx = $row['sample_idx'];
        if (is_int($idx)) {
            $sample = $idx;
        } elseif (is_float($idx) && $idx >= 0 && $idx === floor($idx)) {
            $sample = (int) $idx;
        } elseif (is_string($idx) && preg_match('/^\d+$/', $idx) === 1) {
            $sample = (int) $idx;
        } else {
            return $fail('line ' . $n . ' has a bad sample_idx.');
        }
        if ($sample < 0 || $sample > 100000) {
            return $fail('line ' . $n . ' has a bad sample_idx.');
        }
        if (!is_array($row['tags'])) {
            return $fail('line ' . $n . ' tags must be a list.');
        }
        if (count($row['tags']) > 8) {
            return $fail('line ' . $n . ' has too many tags.');
        }
        $tags = [];
        foreach ($row['tags'] as $tag) {
            if (!is_string($tag)) {
                return $fail('line ' . $n . ' has a bad tag.');
            }
            $tag = trim($tag);
            if ($tag === '' || strlen($tag) > 40 || preg_match('/[\x00-\x1F\x7F]/', $tag) === 1) {
                return $fail('line ' . $n . ' has a bad tag.');
            }
            $tags[] = $tag;
        }
        $jokes[] = [
            'id' => $id,
            'prompt_id' => $promptId,
            'topic' => $topic,
            'prompt' => $prompt,
            'sample_idx' => $sample,
            'text' => $text,
            'tags' => $tags,
        ];
        if (count($jokes) > 5000) {
            return $fail('too many jokes (max 5000).');
        }
    }
    if ($jokes === []) {
        return $fail('no jokes in that file.');
    }
    $byPrompt = [];
    foreach ($jokes as $joke) {
        $byPrompt[$joke['prompt_id']] = ($byPrompt[$joke['prompt_id']] ?? 0) + 1;
    }
    $pairable = false;
    foreach ($byPrompt as $count) {
        if ($count >= 2) {
            $pairable = true;
            break;
        }
    }
    if (!$pairable) {
        return $fail('need at least one prompt with two samples.');
    }

    return ['ok' => true, 'error' => '', 'jokes' => $jokes];
}

/**
 * @return array{ok: bool, error: string, jokes: list<array<string, mixed>>}
 */
function jokes_read_pool(): array
{
    $path = jokes_data_dir() . '/pool.jsonl';
    if (!is_file($path)) {
        return ['ok' => true, 'error' => '', 'jokes' => []];
    }
    $raw = file_get_contents($path);
    if (!is_string($raw)) {
        return ['ok' => false, 'error' => 'could not read the pool.', 'jokes' => []];
    }
    if (trim($raw) === '') {
        return ['ok' => true, 'error' => '', 'jokes' => []];
    }

    return jokes_parse_pool($raw);
}

/**
 * @param list<array<string, mixed>> $jokes
 */
function jokes_save_pool(array $jokes): bool
{
    $dir = jokes_data_dir();
    $dest = $dir . '/pool.jsonl';
    $tmp = $dir . '/pool.jsonl.' . bin2hex(random_bytes(6)) . '.tmp';
    $lines = [];
    foreach ($jokes as $joke) {
        $line = json_encode($joke, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($line)) {
            return false;
        }
        $lines[] = $line;
    }
    $payload = implode("\n", $lines) . "\n";
    if (file_put_contents($tmp, $payload, LOCK_EX) === false) {
        @unlink($tmp);

        return false;
    }
    @chmod($tmp, 0600);
    $lock = fopen($dir . '/pool.lock', 'c');
    if ($lock === false) {
        @unlink($tmp);

        return false;
    }
    try {
        if (!flock($lock, LOCK_EX)) {
            @unlink($tmp);

            return false;
        }
        if (is_file($dest)) {
            @copy($dest, $dir . '/pool.prev.jsonl');
            @chmod($dir . '/pool.prev.jsonl', 0600);
        }
        if (!rename($tmp, $dest)) {
            @unlink($tmp);

            return false;
        }
        @chmod($dest, 0600);

        return true;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function jokes_restore_pool(): bool
{
    $dir = jokes_data_dir();
    $prev = $dir . '/pool.prev.jsonl';
    if (!is_file($prev)) {
        return false;
    }
    $raw = file_get_contents($prev);
    if (!is_string($raw)) {
        return false;
    }
    $parsed = jokes_parse_pool($raw);
    if (!$parsed['ok']) {
        return false;
    }

    return jokes_save_pool($parsed['jokes']);
}

/**
 * @return list<array<string, mixed>>
 */
function jokes_load_ratings(): array
{
    $path = jokes_data_dir() . '/ratings.jsonl';
    if (!is_file($path)) {
        return [];
    }
    $fh = fopen($path, 'rb');
    if ($fh === false) {
        return [];
    }
    try {
        if (!flock($fh, LOCK_SH)) {
            return [];
        }
        $rows = [];
        while (($line = fgets($fh)) !== false) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $row = json_decode($line, true);
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

/**
 * @param array<string, mixed> $row
 */
function jokes_append_rating(array $row): string
{
    $path = jokes_data_dir() . '/ratings.jsonl';
    $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($line)) {
        return 'error';
    }
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        return 'error';
    }
    try {
        if (!flock($fh, LOCK_EX)) {
            return 'error';
        }
        rewind($fh);
        $rater = (string) ($row['rater_id'] ?? '');
        $pair = (string) ($row['pair_key'] ?? '');
        while (($existing = fgets($fh)) !== false) {
            $existing = trim($existing);
            if ($existing === '') {
                continue;
            }
            $decoded = json_decode($existing, true);
            if (!is_array($decoded)) {
                continue;
            }
            if ((string) ($decoded['rater_id'] ?? '') === $rater && (string) ($decoded['pair_key'] ?? '') === $pair) {
                return 'duplicate';
            }
        }
        if (fwrite($fh, $line . "\n") === false) {
            return 'error';
        }
        fflush($fh);
        @chmod($path, 0600);

        return 'saved';
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function jokes_touch_rater(string $id, string $name): bool
{
    return jokes_update_json(jokes_data_dir() . '/raters.json', function (array $data) use ($id, $name): array {
        $now = time();
        $current = $data[$id] ?? null;
        if (!is_array($current)) {
            $data[$id] = [
                'id' => $id,
                'name' => $name,
                'created_ts' => $now,
                'last_seen_ts' => $now,
            ];
        } else {
            $current['last_seen_ts'] = $now;
            if (!isset($current['name']) || !is_string($current['name']) || $current['name'] === '') {
                $current['name'] = $name;
            }
            if (!isset($current['id'])) {
                $current['id'] = $id;
            }
            $data[$id] = $current;
        }

        return $data;
    });
}

/**
 * @return array<string, mixed>
 */
function jokes_load_raters(): array
{
    $path = jokes_data_dir() . '/raters.json';
    if (!is_file($path)) {
        return [];
    }
    $fh = fopen($path, 'rb');
    if ($fh === false) {
        return [];
    }
    try {
        if (!flock($fh, LOCK_SH)) {
            return [];
        }
        $raw = stream_get_contents($fh);
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($data) ? $data : [];
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function jokes_pair_key(string $a, string $b): string
{
    if (strcmp($a, $b) > 0) {
        [$a, $b] = [$b, $a];
    }

    return $a . '|' . $b;
}

/**
 * @param list<array<string, mixed>> $jokes
 */
function jokes_pair_count(array $jokes): int
{
    $counts = [];
    foreach ($jokes as $joke) {
        $id = (string) ($joke['prompt_id'] ?? '');
        $counts[$id] = ($counts[$id] ?? 0) + 1;
    }
    $pairs = 0;
    foreach ($counts as $count) {
        if ($count >= 2) {
            $pairs += intdiv($count * ($count - 1), 2);
        }
    }

    return $pairs;
}

/**
 * @param list<array<string, mixed>> $jokes
 * @param list<array<string, mixed>> $ratings
 * @return array{a: array<string, mixed>, b: array<string, mixed>, pair_key: string, seen_count: int}|null
 */
function jokes_choose_pair(array $jokes, array $ratings, string $raterId, bool $shuffle = true): ?array
{
    $seen = [];
    $counts = [];
    foreach ($ratings as $rating) {
        $key = (string) ($rating['pair_key'] ?? '');
        if ($key === '') {
            continue;
        }
        $counts[$key] = ($counts[$key] ?? 0) + 1;
        if ((string) ($rating['rater_id'] ?? '') === $raterId) {
            $seen[$key] = true;
        }
    }

    $byPrompt = [];
    foreach ($jokes as $joke) {
        $byPrompt[(string) $joke['prompt_id']][] = $joke;
    }

    $candidates = [];
    $min = null;
    foreach ($byPrompt as $group) {
        $n = count($group);
        for ($i = 0; $i < $n; $i++) {
            for ($k = $i + 1; $k < $n; $k++) {
                $key = jokes_pair_key((string) $group[$i]['id'], (string) $group[$k]['id']);
                if (isset($seen[$key])) {
                    continue;
                }
                $count = $counts[$key] ?? 0;
                if ($min === null || $count < $min) {
                    $min = $count;
                    $candidates = [[$group[$i], $group[$k], $key, $count]];
                } elseif ($count === $min) {
                    $candidates[] = [$group[$i], $group[$k], $key, $count];
                }
            }
        }
    }
    if ($candidates === []) {
        return null;
    }
    $pick = $candidates[random_int(0, count($candidates) - 1)];
    if ($shuffle && random_int(0, 1) === 1) {
        [$pick[0], $pick[1]] = [$pick[1], $pick[0]];
    }

    return [
        'a' => $pick[0],
        'b' => $pick[1],
        'pair_key' => $pick[2],
        'seen_count' => $pick[3],
    ];
}

/**
 * @param list<array<string, mixed>> $ratings
 */
function jokes_rater_done(array $ratings, string $raterId): int
{
    $n = 0;
    foreach ($ratings as $rating) {
        if ((string) ($rating['rater_id'] ?? '') === $raterId) {
            $n++;
        }
    }

    return $n;
}

/**
 * @param list<array<string, mixed>> $jokes
 * @param list<array<string, mixed>> $ratings
 */
function jokes_unseen_count(array $jokes, array $ratings, string $raterId): int
{
    $seen = [];
    foreach ($ratings as $rating) {
        if ((string) ($rating['rater_id'] ?? '') === $raterId) {
            $seen[(string) ($rating['pair_key'] ?? '')] = true;
        }
    }
    $byPrompt = [];
    foreach ($jokes as $joke) {
        $byPrompt[(string) $joke['prompt_id']][] = (string) $joke['id'];
    }
    $left = 0;
    foreach ($byPrompt as $ids) {
        $n = count($ids);
        for ($i = 0; $i < $n; $i++) {
            for ($k = $i + 1; $k < $n; $k++) {
                if (!isset($seen[jokes_pair_key($ids[$i], $ids[$k])])) {
                    $left++;
                }
            }
        }
    }

    return $left;
}

function jokes_token_sign(string $a, string $b, string $promptId, string $raterId): string
{
    $payload = json_encode([
        'a' => $a,
        'b' => $b,
        'p' => $promptId,
        'r' => $raterId,
        'exp' => time() + 7200,
    ], JSON_UNESCAPED_SLASHES);
    $body = rtrim(strtr(base64_encode((string) $payload), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $body, jokes_config()['admin_secret']);

    return $body . '.' . $sig;
}

/**
 * @return array{a: string, b: string, p: string, r: string, exp: int}|null
 */
function jokes_token_open(string $token): ?array
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2) {
        return null;
    }
    [$body, $sig] = $parts;
    $expect = hash_hmac('sha256', $body, jokes_config()['admin_secret']);
    if (!hash_equals($expect, $sig)) {
        return null;
    }
    $b64 = strtr($body, '-_', '+/');
    $pad = strlen($b64) % 4;
    if ($pad !== 0) {
        $b64 .= str_repeat('=', 4 - $pad);
    }
    $json = base64_decode($b64, true);
    if (!is_string($json)) {
        return null;
    }
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return null;
    }
    if ((int) ($data['exp'] ?? 0) < time()) {
        return null;
    }
    foreach (['a', 'b', 'p', 'r'] as $key) {
        if (!is_string($data[$key] ?? null) || $data[$key] === '') {
            return null;
        }
    }

    return [
        'a' => $data['a'],
        'b' => $data['b'],
        'p' => $data['p'],
        'r' => $data['r'],
        'exp' => (int) $data['exp'],
    ];
}

/**
 * @param list<array<string, mixed>> $jokes
 * @return array{a: array<string, mixed>, b: array<string, mixed>}|null
 */
function jokes_show_pair(array $jokes, string $aId, string $bId, string $promptId): ?array
{
    $byId = [];
    foreach ($jokes as $joke) {
        $byId[(string) $joke['id']] = $joke;
    }
    $a = $byId[$aId] ?? null;
    $b = $byId[$bId] ?? null;
    if (!is_array($a) || !is_array($b)) {
        return null;
    }
    if ((string) $a['prompt_id'] !== $promptId || (string) $b['prompt_id'] !== $promptId) {
        return null;
    }

    return ['a' => $a, 'b' => $b];
}

function jokes_enter(string $rawName, string $code, bool $adult): string
{
    if (!$adult) {
        return 'check the 18+ box.';
    }
    $norm = jokes_normalize_rater($rawName);
    if ($norm === null) {
        return 'use a name with letters or numbers.';
    }
    $ip = jokes_ip_key();
    if (!jokes_throttle('gatefail:' . $ip, 20, 600, false)) {
        return 'too many tries. wait a bit.';
    }
    if (!jokes_same_secret($code, jokes_config()['invite_code'])) {
        jokes_throttle('gatefail:' . $ip, 20, 600, true);

        return 'wrong code.';
    }
    if (!jokes_throttle('gateok:' . $ip, 40, 3600, true)) {
        return 'too many sign-ins from this network. wait a bit.';
    }
    if (!jokes_touch_rater($norm['id'], $norm['name'])) {
        return 'could not save that name.';
    }
    jokes_throttle_clear('gatefail:' . $ip);
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['rater_id'] = $norm['id'];
    $_SESSION['rater_name'] = $norm['name'];
    $_SESSION['adult'] = true;

    return '';
}

function jokes_submit(string $raterId, string $raterName, string $token, string $choice): string
{
    $ip = jokes_ip_key();
    $opened = jokes_token_open($token);
    if ($opened === null || $opened['r'] !== $raterId) {
        if (!jokes_throttle('badtok:' . $ip, 40, 600, true)) {
            return 'slow down a little.';
        }

        return 'that pair expired. reload if this sticks.';
    }
    $allowed = ['a', 'b', 'both_bad', 'skip', 'flag', 'flag_a', 'flag_b'];
    if (!in_array($choice, $allowed, true)) {
        return 'pick one.';
    }
    if (!jokes_throttle('rate:' . $raterId, 200, 600, false) || !jokes_throttle('rateip:' . $ip, 600, 600, false)) {
        return 'slow down a little.';
    }

    $pool = jokes_read_pool();
    if (!$pool['ok']) {
        return 'the pool file is not valid.';
    }
    $byId = [];
    foreach ($pool['jokes'] as $joke) {
        $byId[(string) $joke['id']] = $joke;
    }
    $a = $byId[$opened['a']] ?? null;
    $b = $byId[$opened['b']] ?? null;
    if ($a === null || $b === null) {
        return 'that pair is no longer in the pool.';
    }
    if ((string) $a['prompt_id'] !== $opened['p'] || (string) $b['prompt_id'] !== $opened['p'] || (string) $a['prompt_id'] !== (string) $b['prompt_id']) {
        return 'that pair is no longer in the pool.';
    }

    $flagA = $choice === 'flag' || $choice === 'flag_a';
    $flagB = $choice === 'flag' || $choice === 'flag_b';
    $stored = ($flagA || $flagB) ? 'flag' : $choice;

    jokes_throttle('rate:' . $raterId, 200, 600, true);
    jokes_throttle('rateip:' . $ip, 600, 600, true);

    $result = jokes_append_rating([
        'ts' => time(),
        'rater_id' => $raterId,
        'rater_name' => $raterName,
        'prompt_id' => (string) $a['prompt_id'],
        'prompt' => (string) $a['prompt'],
        'topic' => (string) $a['topic'],
        'joke_a' => (string) $a['id'],
        'joke_b' => (string) $b['id'],
        'text_a' => (string) $a['text'],
        'text_b' => (string) $b['text'],
        'pair_key' => jokes_pair_key((string) $a['id'], (string) $b['id']),
        'choice' => $stored,
        'flag_a' => $flagA,
        'flag_b' => $flagB,
    ]);
    if ($result === 'error') {
        return 'could not save that rating.';
    }
    jokes_touch_rater($raterId, $raterName);

    return '';
}

/**
 * @param list<array<string, mixed>> $ratings
 * @return array<string, true>
 */
function jokes_flagged_ids(array $ratings): array
{
    $ids = [];
    foreach ($ratings as $rating) {
        if (!empty($rating['flag_a'])) {
            $ids[(string) ($rating['joke_a'] ?? '')] = true;
        }
        if (!empty($rating['flag_b'])) {
            $ids[(string) ($rating['joke_b'] ?? '')] = true;
        }
    }
    unset($ids['']);

    return $ids;
}

/**
 * @param list<array<string, mixed>> $ratings
 */
function jokes_pairwise_jsonl(array $ratings): string
{
    $flagged = jokes_flagged_ids($ratings);
    $out = '';
    foreach ($ratings as $rating) {
        $choice = (string) ($rating['choice'] ?? '');
        if ($choice !== 'a' && $choice !== 'b') {
            continue;
        }
        $a = (string) ($rating['joke_a'] ?? '');
        $b = (string) ($rating['joke_b'] ?? '');
        if (isset($flagged[$a]) || isset($flagged[$b])) {
            continue;
        }
        $chosen = $choice === 'a' ? (string) ($rating['text_a'] ?? '') : (string) ($rating['text_b'] ?? '');
        $rejected = $choice === 'a' ? (string) ($rating['text_b'] ?? '') : (string) ($rating['text_a'] ?? '');
        if ($chosen === '' || $rejected === '') {
            continue;
        }
        $line = json_encode([
            'prompt' => (string) ($rating['prompt'] ?? ''),
            'chosen' => $chosen,
            'rejected' => $rejected,
            'rater' => (string) ($rating['rater_id'] ?? ''),
            'ts' => (int) ($rating['ts'] ?? 0),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($line)) {
            $out .= $line . "\n";
        }
    }

    return $out;
}

/**
 * @param list<array<string, mixed>> $jokes
 * @param list<array<string, mixed>> $ratings
 * @return list<array<string, mixed>>
 */
function jokes_leaderboard(array $jokes, array $ratings): array
{
    $flagged = jokes_flagged_ids($ratings);
    $stats = [];
    foreach ($jokes as $joke) {
        $id = (string) $joke['id'];
        $stats[$id] = [
            'id' => $id,
            'text' => (string) $joke['text'],
            'topic' => (string) $joke['topic'],
            'wins' => 0,
            'losses' => 0,
        ];
    }
    foreach ($ratings as $rating) {
        $choice = (string) ($rating['choice'] ?? '');
        if ($choice !== 'a' && $choice !== 'b') {
            continue;
        }
        $win = $choice === 'a' ? (string) ($rating['joke_a'] ?? '') : (string) ($rating['joke_b'] ?? '');
        $lose = $choice === 'a' ? (string) ($rating['joke_b'] ?? '') : (string) ($rating['joke_a'] ?? '');
        if (isset($flagged[$win]) || isset($flagged[$lose])) {
            continue;
        }
        if (isset($stats[$win])) {
            $stats[$win]['wins']++;
        }
        if (isset($stats[$lose])) {
            $stats[$lose]['losses']++;
        }
    }
    $rows = [];
    foreach ($stats as $id => $row) {
        if (isset($flagged[$id])) {
            continue;
        }
        $n = $row['wins'] + $row['losses'];
        if ($n < 1) {
            continue;
        }
        $row['n'] = $n;
        $row['rate'] = $row['wins'] / $n;
        $rows[] = $row;
    }
    usort($rows, static function (array $a, array $b): int {
        if ($a['rate'] !== $b['rate']) {
            return $a['rate'] < $b['rate'] ? 1 : -1;
        }
        if ($a['n'] !== $b['n']) {
            return $b['n'] <=> $a['n'];
        }

        return $b['wins'] <=> $a['wins'];
    });

    return array_slice($rows, 0, 20);
}

function jokes_clip(string $text, int $max): string
{
    $text = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    if (preg_match('/^.{0,' . $max . '}/us', $text, $m) !== 1) {
        return $text;
    }
    $clip = $m[0];
    if ($clip === $text) {
        return $text;
    }

    return rtrim($clip) . '…';
}

function jokes_head(string $cssExtra = ''): string
{
    $html = '<meta name="robots" content="noindex, nofollow">' . "\n  "
        . '<link rel="stylesheet" href="' . jokes_h(jokes_base() . '/jokes.css') . '">';
    if ($cssExtra !== '') {
        $html = $cssExtra . "\n  " . $html;
    }

    return $html;
}

function jokes_admin_login(string $secret): string
{
    $ip = jokes_ip_key();
    if (!jokes_throttle('adminfail:' . $ip, 8, 900, false)) {
        return 'too many tries. wait a bit.';
    }
    if (!jokes_same_secret($secret, jokes_config()['admin_secret'])) {
        jokes_throttle('adminfail:' . $ip, 8, 900, true);

        return 'wrong secret.';
    }
    jokes_throttle_clear('adminfail:' . $ip);
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['jokes_admin'] = true;

    return '';
}
