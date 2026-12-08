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
                        echo jokes_export_rating($row);
                        continue;
                    }
                    echo $line, "\n";
                }
                flock($fh, LOCK_UN);
            }
            fclose($fh);
        }
        exit;
    }
    http_response_code(400);
    echo "unknown export\n";
    exit;
}

$error = '';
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
        if (!in_array($kind, ['pairwise', 'ratings'], true)) {
            $error = 'unknown export.';
        } else {
            jokes_admin_send($kind);
        }
    } else {
        $error = 'unknown action.';
    }
}

$authed = jokes_is_admin();
$pool = $authed ? jokes_read_pool() : null;
$ratings = $authed ? jokes_load_ratings() : [];
$board = ($authed && $pool !== null && $pool['ok']) ? jokes_leaderboard($pool['jokes'], $ratings) : [];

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

        <?php if (!$authed): ?>
          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <label class="field" for="secret">admin secret</label>
            <input id="secret" type="password" name="secret" required autofocus autocomplete="current-password">
            <button class="act" type="submit">enter</button>
          </form>
        <?php else: ?>
          <?php $jokeCount = ($pool !== null && $pool['ok']) ? count($pool['jokes']) : 0; ?>
          <?php if ($pool !== null && !$pool['ok']): ?>
            <p class="red"><?= jokes_h($pool['error']) ?></p>
          <?php endif; ?>

          <p class="count">
            <?= (int) $jokeCount ?> jokes
            · <?= count($ratings) ?> ratings
            · <a href="<?= jokes_h(jokes_base() . '/admin/?logout=1') ?>">log out</a>
          </p>

          <form method="post" action="<?= jokes_h(jokes_base() . '/admin/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <div class="acts">
              <button class="act" type="submit" name="download" value="pairwise">pairwise</button>
              <button class="act" type="submit" name="download" value="ratings">ratings</button>
            </div>
          </form>

          <?php if ($board !== []): ?>
            <p class="kicker">top jokes</p>
            <ul class="plain" id="joke-list">
              <?php foreach ($board as $i => $row): ?>
                <li<?= $i >= 20 ? ' hidden' : '' ?>>
                  <span class="pct"><?= (int) round(100 * (float) $row['rate']) ?>%</span>
                  <span class="joke-text"><?= jokes_h((string) $row['text']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
            <?php if (count($board) > 20): ?>
              <button class="act" type="button" id="load-more">load more</button>
              <script>
                (function () {
                  var list = document.getElementById('joke-list');
                  var btn = document.getElementById('load-more');
                  if (!list || !btn) return;
                  btn.addEventListener('click', function () {
                    var hidden = list.querySelectorAll('li[hidden]');
                    for (var i = 0; i < 20 && i < hidden.length; i++) hidden[i].hidden = false;
                    if (!list.querySelector('li[hidden]')) btn.hidden = true;
                  });
                })();
              </script>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>

<?php jokes_end(); ?>
