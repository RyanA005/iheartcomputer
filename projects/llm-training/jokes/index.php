<?php

require __DIR__ . '/lib.php';

$bootError = jokes_boot();
if ($bootError !== null) {
    jokes_fail_page($bootError);
}

if (isset($_GET['leave'])) {
    unset($_SESSION['rater_id'], $_SESSION['rater_name'], $_SESSION['adult']);
    jokes_redirect(jokes_base() . '/');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jokes_csrf_ok()) {
        $error = 'reload the page and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'enter') {
            $error = jokes_enter(
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['code'] ?? ''),
                (string) ($_POST['adult'] ?? '') === '1'
            );
            if ($error === '') {
                jokes_redirect(jokes_base() . '/');
            }
        } elseif ($action === 'rate') {
            $rater = jokes_rater();
            if ($rater === null) {
                $error = 'sign in first.';
            } else {
                $score = null;
                if (isset($_POST['score']) && $_POST['score'] !== '') {
                    $score = (int) $_POST['score'];
                }
                $error = jokes_submit(
                    $rater['id'],
                    $rater['name'],
                    (string) ($_POST['pair'] ?? ''),
                    (string) ($_POST['choice'] ?? ''),
                    $score
                );
                if ($error === '') {
                    jokes_redirect(jokes_base() . '/');
                }
                $_SESSION['flash'] = $error;
                jokes_redirect(jokes_base() . '/');
            }
        } else {
            $error = 'unknown action.';
        }
    }
}

$flash = jokes_take_flash();
if ($error === '' && $flash !== '') {
    $error = $flash;
}

$rater = jokes_rater();
$pool = $rater !== null ? jokes_read_pool() : null;
$ratings = $rater !== null ? jokes_load_ratings() : [];
$pair = null;
$done = 0;
$left = 0;
if ($rater !== null && $pool !== null && $pool['ok']) {
    $done = jokes_rater_done($ratings, $rater['id']);
    $left = jokes_unseen_count($pool['jokes'], $ratings, $rater['id']);
    if ($left > 0) {
        $pair = jokes_choose_pair($pool['jokes'], $ratings, $rater['id']);
    }
}

require jokes_repo_root() . '/assets/_layout.php';

new_render_header(
    'Joke ratings - IHEARTCOMPUTER',
    'Joke ratings',
    jokes_head()
);
?>

      <div class="jokes">
        <div class="joke-top">
          <h1 class="h1" style="margin: 0;">Joke ratings</h1>
          <?php if ($rater !== null): ?>
            <p class="muted">
              <?= jokes_h($rater['name']) ?>
              · <?= (int) $done ?> rated
              · <?= (int) $left ?> left
              · <a href="<?= jokes_h(jokes_base() . '/?leave=1') ?>">leave</a>
            </p>
          <?php endif; ?>
        </div>

        <?php if ($error !== ''): ?>
          <p class="red" style="margin: 0 0 0.9rem;"><?= jokes_h($error) ?></p>
        <?php endif; ?>

        <?php if ($rater === null): ?>
          <div class="joke-warn">
            <p class="upper red" style="margin: 0; font-size: 0.75rem;">18+ only</p>
            <p>The pool can be crude, dark, or sexual. This is preference data for a comedy model. Nothing is generated here.</p>
            <p>Flag a joke that is hateful, uses a slur, or involves minors. Flagged jokes are left out of the training export.</p>
          </div>
          <form class="panel gate" method="post" action="<?= jokes_h(jokes_base() . '/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="enter">
            <label class="check">
              <input type="checkbox" name="adult" value="1" required>
              <span>I am 18 or older</span>
            </label>
            <label class="field upper" for="code">invite code</label>
            <input id="code" name="code" type="password" autocomplete="off" required maxlength="200" autofocus>
            <label class="field upper" for="name">name</label>
            <input id="name" name="name" type="text" autocomplete="nickname" required maxlength="32" value="<?= jokes_h((string) ($_POST['name'] ?? '')) ?>" style="margin-bottom: 1rem;">
            <button class="btn" type="submit">enter</button>
          </form>
        <?php elseif ($pool !== null && !$pool['ok']): ?>
          <p class="muted">the pool file is not valid.</p>
        <?php elseif ($pair === null): ?>
          <p class="muted" style="margin: 0;">
            <?= $done === 0 && ($pool['jokes'] ?? []) === [] ? 'no jokes loaded yet.' : "you're caught up." ?>
          </p>
        <?php else: ?>
          <p class="muted" style="margin: -0.35rem 0 0.8rem; font-size: 0.8rem;">18+. flag hate, slurs, or anything with minors.</p>
          <div class="panel prompt-box">
            <?php if ((string) $pair['a']['topic'] !== ''): ?>
              <span class="tag"><?= jokes_h((string) $pair['a']['topic']) ?></span>
            <?php endif; ?>
            <p><?= jokes_h((string) $pair['a']['prompt']) ?></p>
          </div>
          <form id="rate-form" method="post" action="<?= jokes_h(jokes_base() . '/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="rate">
            <input type="hidden" name="pair" value="<?= jokes_h(jokes_token_sign((string) $pair['a']['id'], (string) $pair['b']['id'], (string) $pair['a']['prompt_id'], $rater['id'])) ?>">
            <div class="joke-pair">
              <article class="joke-card joke-card-a">
                <p class="joke-kicker upper red">A</p>
                <p class="joke-text"><?= jokes_h((string) $pair['a']['text']) ?></p>
              </article>
              <article class="joke-card joke-card-b">
                <p class="joke-kicker upper blue">B</p>
                <p class="joke-text"><?= jokes_h((string) $pair['b']['text']) ?></p>
              </article>
            </div>
            <div class="joke-dock">
              <div class="score" role="group" aria-label="how funny, optional">
                <span class="score-label upper muted">how funny?</span>
                <?php for ($n = 1; $n <= 5; $n++): ?>
                  <label class="score-opt">
                    <input type="radio" name="score" value="<?= $n ?>">
                    <span><?= $n ?></span>
                  </label>
                <?php endfor; ?>
                <span class="muted" style="font-size: 0.75rem;">optional</span>
              </div>
              <div class="joke-actions">
                <button class="pick pick-a" type="submit" name="choice" value="a">A <kbd>a</kbd></button>
                <button class="pick pick-b" type="submit" name="choice" value="b">B <kbd>b</kbd></button>
                <button class="pick" type="submit" name="choice" value="both_bad">both bad <kbd>x</kbd></button>
                <button class="pick" type="submit" name="choice" value="skip">skip <kbd>s</kbd></button>
              </div>
              <div class="flag-row">
                <button class="flag-btn" type="submit" name="choice" value="flag_a">flag A</button>
                <button class="flag-btn" type="submit" name="choice" value="flag_b">flag B</button>
                <span class="muted" style="font-size: 0.75rem; align-self: center;">hate, slur, or minors</span>
              </div>
              <p class="keyhint muted">a / left picks A · b / right picks B · x both bad · s skip · 1–5 sets a score · [ ] flags</p>
            </div>
          </form>
          <script>
            (function () {
              var form = document.getElementById('rate-form');
              if (!form) return;
              var sent = false;
              function send(choice) {
                if (sent) return;
                sent = true;
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'choice';
                input.value = choice;
                form.appendChild(input);
                form.submit();
              }
              form.addEventListener('submit', function () {
                window.setTimeout(function () {
                  form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
                }, 0);
              });
              document.addEventListener('keydown', function (e) {
                if (sent || e.metaKey || e.ctrlKey || e.altKey || e.repeat) return;
                var tag = e.target && e.target.tagName;
                if (tag === 'INPUT' && e.target.type !== 'radio') return;
                if (tag === 'TEXTAREA') return;
                var k = e.key.toLowerCase();
                if (k === 'a' || k === 'arrowleft') { e.preventDefault(); send('a'); }
                else if (k === 'b' || k === 'arrowright') { e.preventDefault(); send('b'); }
                else if (k === 'x') { e.preventDefault(); send('both_bad'); }
                else if (k === 's') { e.preventDefault(); send('skip'); }
                else if (k === '[') { e.preventDefault(); send('flag_a'); }
                else if (k === ']') { e.preventDefault(); send('flag_b'); }
                else if (k >= '1' && k <= '5') {
                  e.preventDefault();
                  var el = form.querySelector('input[name="score"][value="' + k + '"]');
                  if (el) el.checked = true;
                }
              });
            })();
          </script>
        <?php endif; ?>
      </div>

<?php new_render_footer(); ?>
