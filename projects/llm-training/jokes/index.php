<?php

require __DIR__ . '/lib.php';

$bootError = jokes_boot();
if ($bootError !== null) {
    jokes_fail_page($bootError);
}

if (isset($_GET['leave'])) {
    unset($_SESSION['rater_id'], $_SESSION['rater_name'], $_SESSION['adult'], $_SESSION['flag_arm']);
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
                unset($_SESSION['flag_arm']);
                jokes_redirect(jokes_base() . '/');
            }
        } elseif ($action === 'rate') {
            $rater = jokes_rater();
            if ($rater === null) {
                $error = 'sign in first.';
            } else {
                $choice = (string) ($_POST['choice'] ?? '');
                $token = (string) ($_POST['pair'] ?? '');
                if ($choice === 'flag_cancel') {
                    unset($_SESSION['flag_arm']);
                    jokes_redirect(jokes_base() . '/');
                }
                if ($choice === 'flag_arm') {
                    $opened = jokes_token_open($token);
                    if ($opened === null || $opened['r'] !== $rater['id']) {
                        $error = 'that pair expired. reload if this sticks.';
                    } else {
                        $_SESSION['flag_arm'] = $token;
                        jokes_redirect(jokes_base() . '/');
                    }
                } else {
                    unset($_SESSION['flag_arm']);
                    $error = jokes_submit($rater['id'], $rater['name'], $token, $choice);
                    $_SESSION['flash'] = $error;
                    jokes_redirect(jokes_base() . '/');
                }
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
$confirm = false;
if ($rater !== null && $pool !== null && $pool['ok']) {
    $done = jokes_rater_done($ratings, $rater['id']);
    $armed = $_SESSION['flag_arm'] ?? '';
    if (is_string($armed) && $armed !== '') {
        $opened = jokes_token_open($armed);
        if ($opened !== null && $opened['r'] === $rater['id']) {
            $pinned = jokes_show_pair($pool['jokes'], $opened['a'], $opened['b'], $opened['p']);
            if ($pinned !== null) {
                $pair = $pinned;
                $confirm = true;
            }
        }
        if (!$confirm) {
            unset($_SESSION['flag_arm']);
        }
    }
    if ($pair === null && jokes_unseen_count($pool['jokes'], $ratings, $rater['id']) > 0) {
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
        <?php if ($error !== ''): ?>
          <p class="red"><?= jokes_h($error) ?></p>
        <?php endif; ?>

        <?php if ($rater === null): ?>
          <form class="gate" method="post" action="<?= jokes_h(jokes_base() . '/') ?>">
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="enter">
            <label class="field" for="name">name</label>
            <input id="name" name="name" type="text" autocomplete="nickname" required maxlength="32" value="<?= jokes_h((string) ($_POST['name'] ?? '')) ?>" autofocus>
            <label class="field" for="code">invite code</label>
            <input id="code" name="code" type="password" autocomplete="off" required maxlength="200">
            <label class="check">
              <input type="checkbox" name="adult" value="1" required>
              <span>I am 18 or older</span>
            </label>
            <button class="btn" type="submit">enter</button>
          </form>
          <p class="fine">18+ only. The pool can be crude.</p>
        <?php elseif ($pool !== null && !$pool['ok']): ?>
          <p class="muted">the pool file is not valid.</p>
        <?php elseif ($pair === null): ?>
          <p class="muted"><?= $done === 0 && ($pool['jokes'] ?? []) === [] ? 'no jokes loaded yet.' : "you're caught up." ?></p>
          <p class="count"><?= (int) $done ?> rated · <a href="<?= jokes_h(jokes_base() . '/?leave=1') ?>">leave</a></p>
        <?php else: ?>
          <?php
            $topic = trim((string) $pair['a']['topic']);
            $topicLine = $topic !== '' ? 'topic: ' . $topic : (string) $pair['a']['prompt'];
          ?>
          <p class="topic"><?= jokes_h($topicLine) ?></p>
          <form id="rate-form" method="post" action="<?= jokes_h(jokes_base() . '/') ?>"<?= $confirm ? '' : ' data-keys="1"' ?>>
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="rate">
            <input type="hidden" name="pair" value="<?= jokes_h(jokes_token_sign((string) $pair['a']['id'], (string) $pair['b']['id'], (string) $pair['a']['prompt_id'], $rater['id'])) ?>">
            <div class="pair">
              <?php if ($confirm): ?>
                <p class="joke"><?= jokes_h((string) $pair['a']['text']) ?></p>
                <div class="rule" aria-hidden="true"></div>
                <p class="joke"><?= jokes_h((string) $pair['b']['text']) ?></p>
              <?php else: ?>
                <button class="joke" type="submit" name="choice" value="a"><?= jokes_h((string) $pair['a']['text']) ?></button>
                <div class="rule" aria-hidden="true"></div>
                <button class="joke" type="submit" name="choice" value="b"><?= jokes_h((string) $pair['b']['text']) ?></button>
              <?php endif; ?>
            </div>
            <p class="links">
              <?php if ($confirm): ?>
                <button type="submit" name="choice" value="flag">confirm</button>
                <span class="sep">·</span>
                <button type="submit" name="choice" value="flag_cancel">cancel</button>
              <?php else: ?>
                <button type="submit" name="choice" value="both_bad">both bad</button>
                <span class="sep">·</span>
                <button type="submit" name="choice" value="skip">skip</button>
                <span class="sep">·</span>
                <button type="submit" name="choice" value="flag_arm">flag</button>
              <?php endif; ?>
            </p>
          </form>
          <p class="count"><?= (int) $done ?> rated · <a href="<?= jokes_h(jokes_base() . '/?leave=1') ?>">leave</a></p>
          <?php if (!$confirm): ?>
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
              document.addEventListener('keydown', function (e) {
                if (!form.hasAttribute('data-keys')) return;
                if (sent || e.metaKey || e.ctrlKey || e.altKey || e.repeat) return;
                var tag = e.target && e.target.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                if (e.key === '1') { e.preventDefault(); send('a'); }
                else if (e.key === '2') { e.preventDefault(); send('b'); }
              });
            })();
          </script>
          <?php endif; ?>
        <?php endif; ?>
      </div>

<?php jokes_end(); ?>
