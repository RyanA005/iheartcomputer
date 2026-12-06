<?php

require dirname(__DIR__) . '/lib.php';

$bootError = jokes_boot();
if ($bootError !== null) {
    jokes_fail_page($bootError);
}

if (isset($_GET['logout'])) {
    unset($_SESSION['jokes_admin']);
    jokes_redirect(jokes_base() . '/admin/');
}

function jokes_admin_send(string $kind): void
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    if ($kind === 'pairwise') {
        header('Content-Type: application/x-ndjson; charset=utf-8');
        header('Content-Disposition: attachment; filename="pairwise.jsonl"');
        echo jokes_pairwise_jsonl(jokes_load_ratings());
        exit;
    }
    if ($kind === 'ratings') {
        header('Content-Type: application/x-ndjson; charset=utf-8');
        header('Content-Disposition: attachment; filename="ratings.jsonl"');
        $path = jokes_data_dir() . '/ratings.jsonl';
        if (!is_file($path)) {
            exit;
        }
        $fh = fopen($path, 'rb');
        if ($fh !== false) {
            if (flock($fh, LOCK_SH)) {
                while (($line = fgets($fh)) !== false) {
                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }
                    $row = json_decode($line, true);
                    if (is_array($row)) {
                        unset($row['score']);
                        $json = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        if (is_string($json)) {
                            echo $json, "\n";
                            continue;
                        }
                    }
                    echo $line, "\n";
                }
                flock($fh, LOCK_UN);
            }
            fclose($fh);
        }
        exit;
    }
    if ($kind === 'raters') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="raters.json"');
        $json = json_encode(jokes_load_raters(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo is_string($json) ? $json . "\n" : "{}\n";
        exit;
    }
    http_response_code(400);
    echo "unknown export\n";
    exit;
}

$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jokes_csrf_ok()) {
        $error = 'reload the page and try again.';
    } elseif (!jokes_is_admin()) {
        $error = jokes_admin_login((string) ($_POST['secret'] ?? ''));
        if ($error === '') {
            jokes_redirect(jokes_base() . '/admin/');
        }
    } elseif (isset($_POST['download'])) {
        $kind = (string) $_POST['download'];
        if (!in_array($kind, ['pairwise', 'ratings', 'raters'], true)) {
            $error = 'unknown export.';
        } else {
            jokes_admin_send($kind);
        }
    } elseif ((string) ($_POST['action'] ?? '') === 'restore') {
        if (!jokes_restore_pool()) {
            $error = 'no previous pool to restore.';
        } else {
            $notice = 'restored.';
        }
    } elseif ((string) ($_POST['action'] ?? '') === 'upload') {
        $ip = jokes_ip_key();
        if (!jokes_throttle('upload:' . $ip, 15, 3600, false)) {
            $error = 'too many uploads. wait a bit.';
        } elseif ((string) ($_POST['confirm_replace'] ?? '') !== '1') {
            $error = 'check the box to replace the pool.';
        } elseif ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 2_500_000) {
            $error = 'file is too big.';
        } else {
            $file = $_FILES['pool'] ?? null;
            $uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                $error = 'file is too big.';
            } elseif ($uploadError !== UPLOAD_ERR_OK || !is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
                $error = 'upload failed.';
            } else {
                $size = filesize($file['tmp_name']);
                if ($size === false || $size > 2_000_000) {
                    $error = 'file is too big (max 2 MB).';
                } else {
                    $raw = file_get_contents($file['tmp_name']);
                    $parsed = is_string($raw) ? jokes_parse_pool($raw) : ['ok' => false, 'error' => 'could not read the upload.', 'jokes' => []];
                    if (!$parsed['ok']) {
                        $error = $parsed['error'];
                    } elseif (!jokes_throttle('upload:' . $ip, 15, 3600, true)) {
                        $error = 'too many uploads. wait a bit.';
                    } elseif (!jokes_save_pool($parsed['jokes'])) {
                        $error = 'could not save the pool.';
                    } else {
                        $notice = 'replaced.';
                    }
                }
            }
        }
    } else {
        $error = 'unknown action.';
    }
}

$authed = jokes_is_admin();
$pool = $authed ? jokes_read_pool() : null;
$ratings = $authed ? jokes_load_ratings() : [];
$raters = $authed ? jokes_load_raters() : [];
$board = ($authed && $pool !== null && $pool['ok']) ? jokes_leaderboard($pool['jokes'], $ratings) : [];
$hasPrev = is_file(jokes_data_dir() . '/pool.prev.jsonl');

require jokes_repo_root() . '/assets/_layout.php';

new_render_header(
    'Joke export - IHEARTCOMPUTER',
    'Joke ratings export',
    jokes_head()
);
?>

      <div class="jokes">
        <?php if ($error !== ''): ?>
          <p class="red"><?= jokes_h($error) ?></p>
        <?php endif; ?>
        <?php if ($notice !== ''): ?>
          <p class="green"><?= jokes_h($notice) ?></p>
        <?php endif; ?>

        <?php if (!$authed): ?>
          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <label class="field" for="secret">admin secret</label>
            <input id="secret" type="password" name="secret" required autofocus autocomplete="current-password">
            <p class="links"><button type="submit">enter</button></p>
          </form>
        <?php else: ?>
          <?php $jokeCount = ($pool !== null && $pool['ok']) ? count($pool['jokes']) : 0; ?>
          <?php if ($pool !== null && !$pool['ok']): ?>
            <p class="red"><?= jokes_h($pool['error']) ?></p>
          <?php endif; ?>

          <p class="count">
            <?= (int) $jokeCount ?> jokes
            · <?= count($ratings) ?> ratings
            · <?= count($raters) ?> raters
            · <a href="<?= jokes_h(jokes_base() . '/admin/?logout=1') ?>">log out</a>
          </p>

          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <p class="links">
              <button type="submit" name="download" value="pairwise">pairwise</button>
              <span class="sep">·</span>
              <button type="submit" name="download" value="ratings">ratings</button>
              <span class="sep">·</span>
              <button type="submit" name="download" value="raters">raters</button>
            </p>
          </form>

          <?php if ($board !== []): ?>
            <p class="topic">top jokes</p>
            <ul class="plain">
              <?php foreach ($board as $row): ?>
                <li><span class="pct"><?= (int) round(100 * (float) $row['rate']) ?>%</span> <?= jokes_h(jokes_clip((string) $row['text'], 180)) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="MAX_FILE_SIZE" value="2000000">
            <input type="file" name="pool" accept=".jsonl,text/plain,application/jsonl" required>
            <label class="check">
              <input type="checkbox" name="confirm_replace" value="1" required>
              <span>replace the pool</span>
            </label>
            <p class="links"><button type="submit">upload</button></p>
          </form>
          <?php if ($hasPrev): ?>
            <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>">
              <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
              <input type="hidden" name="action" value="restore">
              <p class="links"><button type="submit">restore previous</button></p>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>

<?php jokes_end(); ?>
