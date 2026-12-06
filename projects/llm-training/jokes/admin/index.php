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
                fpassthru($fh);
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
            $notice = 'restored the previous pool.';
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
                        $notice = 'pool replaced. ' . count($parsed['jokes']) . ' jokes.';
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
$flags = 0;
if ($authed) {
    foreach ($ratings as $rating) {
        if ((string) ($rating['choice'] ?? '') === 'flag' || !empty($rating['flag_a']) || !empty($rating['flag_b'])) {
            $flags++;
        }
    }
}
$hasPrev = is_file(jokes_data_dir() . '/pool.prev.jsonl');

require jokes_repo_root() . '/assets/_layout.php';

new_render_header(
    'Joke export - IHEARTCOMPUTER',
    'Joke ratings export',
    jokes_head('<link rel="stylesheet" href="/assets/admin.css">')
);
?>

      <div class="jokes">
        <div class="admin-head">
          <div class="row" style="align-items: baseline;">
            <h1 class="h1" style="margin: 0;">Joke export</h1>
            <?php if ($authed): ?>
              <a class="upper blue" href="<?= jokes_h(jokes_base() . '/admin/?logout=1') ?>" style="font-size: 0.85rem;">log out →</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($error !== ''): ?>
          <p class="red" style="margin: 0 0 0.9rem;"><?= jokes_h($error) ?></p>
        <?php endif; ?>
        <?php if ($notice !== ''): ?>
          <p class="green" style="margin: 0 0 0.9rem;"><?= jokes_h($notice) ?></p>
        <?php endif; ?>

        <?php if (!$authed): ?>
          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>" class="panel admin-login">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <label class="upper" for="secret">admin secret</label>
            <input id="secret" type="password" name="secret" required autofocus autocomplete="current-password">
            <button class="btn" type="submit">log in</button>
          </form>
        <?php else: ?>
          <?php
            $jokeCount = ($pool !== null && $pool['ok']) ? count($pool['jokes']) : 0;
            $pairCount = ($pool !== null && $pool['ok']) ? jokes_pair_count($pool['jokes']) : 0;
            $prompts = [];
            if ($pool !== null && $pool['ok']) {
                foreach ($pool['jokes'] as $joke) {
                    $prompts[(string) $joke['prompt_id']] = true;
                }
            }
          ?>
          <?php if ($pool !== null && !$pool['ok']): ?>
            <p class="red" style="margin: 0 0 0.9rem;">pool file: <?= jokes_h($pool['error']) ?></p>
          <?php endif; ?>

          <div class="admin-stats">
            <div class="panel admin-stat">
              <span class="upper muted admin-stat-label">jokes</span>
              <strong class="admin-stat-value"><?= (int) $jokeCount ?></strong>
              <span class="admin-stat-sub"><?= count($prompts) ?> prompts · <?= (int) $pairCount ?> pairs</span>
            </div>
            <div class="panel admin-stat">
              <span class="upper muted admin-stat-label">ratings</span>
              <strong class="admin-stat-value"><?= count($ratings) ?></strong>
              <span class="admin-stat-sub"><?= (int) $flags ?> flags</span>
            </div>
            <div class="panel admin-stat">
              <span class="upper muted admin-stat-label">raters</span>
              <strong class="admin-stat-value"><?= count($raters) ?></strong>
            </div>
          </div>

          <div class="panel admin-panel">
            <h2 class="upper">export</h2>
            <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>" class="dl-row">
              <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
              <button class="dl" type="submit" name="download" value="pairwise">pairwise jsonl</button>
              <button class="dl" type="submit" name="download" value="ratings">raw ratings</button>
              <button class="dl" type="submit" name="download" value="raters">raters</button>
            </form>
            <p class="admin-note">pairwise is prompt, chosen, rejected, rater, ts. skips, both-bad, and flagged jokes are left out.</p>
          </div>

          <div class="panel admin-panel">
            <h2 class="upper">top jokes</h2>
            <?php if ($board === []): ?>
              <p class="admin-empty">no picks yet.</p>
            <?php else: ?>
              <table class="board">
                <thead>
                  <tr>
                    <th>joke</th>
                    <th class="num">wins</th>
                    <th class="num">losses</th>
                    <th class="num">win</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($board as $row): ?>
                    <tr>
                      <td><?= jokes_h(jokes_clip((string) $row['text'], 180)) ?></td>
                      <td class="num"><?= (int) $row['wins'] ?></td>
                      <td class="num"><?= (int) $row['losses'] ?></td>
                      <td class="num"><?= (int) round(100 * (float) $row['rate']) ?>%</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>

          <div class="panel admin-panel">
            <h2 class="upper">replace pool</h2>
            <p style="margin: 0 0 0.75rem; font-size: 0.9rem;">jsonl, one object per line: id, prompt_id, topic, prompt, sample_idx, text, tags.</p>
            <form class="up-form" method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>" enctype="multipart/form-data">
              <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
              <input type="hidden" name="action" value="upload">
              <input type="hidden" name="MAX_FILE_SIZE" value="2000000">
              <input type="file" name="pool" accept=".jsonl,text/plain,application/jsonl" required>
              <label class="check">
                <input type="checkbox" name="confirm_replace" value="1" required>
                <span>replace the current pool</span>
              </label>
              <button class="btn" type="submit">upload</button>
            </form>
            <?php if ($hasPrev): ?>
              <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>" style="margin-top: 0.85rem;">
                <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
                <input type="hidden" name="action" value="restore">
                <button class="dl" type="submit">restore previous pool</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

<?php new_render_footer(); ?>
