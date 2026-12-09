<?php

require __DIR__ . '/lib.php';

$bootError = jokes_boot();
if ($bootError !== null) {
    jokes_fail_page($bootError);
}

$rater = jokes_ensure_rater();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jokes_csrf_ok()) {
        $error = 'reload the page and try again.';
    } elseif ((string) ($_POST['action'] ?? '') === 'rate') {
        $choice = (string) ($_POST['choice'] ?? '');
        $token = (string) ($_POST['pair'] ?? '');
        if ($choice === 'flag_cancel') {
            unset($_SESSION['flag_arm']);
            jokes_redirect(jokes_base() . '/');
        }
        if ($choice === 'flag_arm') {
            $opened = jokes_token_open($token);
            if ($opened === null || $opened['r'] !== $rater) {
                $error = 'that pair expired. reload if this sticks.';
            } else {
                $_SESSION['flag_arm'] = $token;
                jokes_redirect(jokes_base() . '/');
            }
        } else {
            unset($_SESSION['flag_arm']);
            $error = jokes_submit($rater, $token, $choice);
            $_SESSION['flash'] = $error;
            jokes_redirect(jokes_base() . '/');
        }
    } else {
        $error = 'unknown action.';
    }
}

$flash = jokes_take_flash();
if ($error === '' && $flash !== '') {
    $error = $flash;
}

$pool = jokes_read_pool();
$ratings = jokes_load_ratings();
$done = jokes_rater_done($ratings, $rater);
$pair = null;
$confirm = false;
if ($pool['ok']) {
    $armed = $_SESSION['flag_arm'] ?? '';
    if (is_string($armed) && $armed !== '') {
        $opened = jokes_token_open($armed);
        if ($opened !== null && $opened['r'] === $rater) {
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
    if ($pair === null && jokes_unseen_count($pool['jokes'], $ratings, $rater) > 0) {
        $pair = jokes_choose_pair($pool['jokes'], $ratings, $rater);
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

        <?php if (!$pool['ok']): ?>
          <p class="muted">the pool file is not valid.</p>
        <?php elseif ($pair === null): ?>
          <p class="muted"><?= $done === 0 && $pool['jokes'] === [] ? 'no jokes loaded yet.' : "you're caught up." ?></p>
          <p class="count"><?= (int) $done ?> rated</p>
        <?php else: ?>
          <p class="prompt"><span>prompt</span><?= jokes_h((string) $pair['a']['prompt']) ?></p>
          <form id="rate-form" method="post" action="<?= jokes_h(jokes_base() . '/') ?>"<?= $confirm ? '' : ' data-keys="1"' ?>>
            <input type="hidden" name="csrf" value="<?= jokes_h(jokes_csrf_token()) ?>">
            <input type="hidden" name="action" value="rate">
            <input type="hidden" name="pair" value="<?= jokes_h(jokes_token_sign((string) $pair['a']['id'], (string) $pair['b']['id'], (string) $pair['a']['prompt_id'], $rater)) ?>">
            <div class="pair">
              <?php if ($confirm): ?>
                <div class="joke joke-a"><?= jokes_h((string) $pair['a']['text']) ?></div>
                <div class="joke joke-b"><?= jokes_h((string) $pair['b']['text']) ?></div>
              <?php else: ?>
                <button class="joke joke-a" type="submit" name="choice" value="a"><?= jokes_h((string) $pair['a']['text']) ?></button>
                <button class="joke joke-b" type="submit" name="choice" value="b"><?= jokes_h((string) $pair['b']['text']) ?></button>
              <?php endif; ?>
            </div>
            <div class="acts">
              <?php if ($confirm): ?>
                <button class="act act-hot" type="submit" name="choice" value="flag">confirm</button>
                <button class="act" type="submit" name="choice" value="flag_cancel">cancel</button>
              <?php else: ?>
                <button class="act" type="submit" name="choice" value="both_bad">both bad</button>
                <button class="act" type="submit" name="choice" value="skip">skip</button>
                <button class="act" type="submit" name="choice" value="flag_arm">flag</button>
              <?php endif; ?>
            </div>
          </form>
          <p class="count"><?= (int) $done ?> rated</p>
          <script>
            (function () {
              var form = document.getElementById('rate-form');
              if (!form) return;
              var sent = false;
              var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
              function send(choice, el) {
                if (sent) return;
                sent = true;
                if (el) el.classList.add('picked');
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'choice';
                input.value = choice;
                form.appendChild(input);
                window.setTimeout(function () { form.submit(); }, reduce ? 0 : 200);
              }
              form.addEventListener('submit', function (e) {
                if (sent) return;
                var btn = e.submitter;
                if (!btn) return;
                e.preventDefault();
                send(btn.value, btn);
              });
              document.addEventListener('keydown', function (e) {
                if (!form.hasAttribute('data-keys')) return;
                if (sent || e.metaKey || e.ctrlKey || e.altKey || e.repeat) return;
                var tag = e.target && e.target.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                if (e.key !== '1' && e.key !== '2') return;
                e.preventDefault();
                var btn = form.querySelector('button.joke[value="' + (e.key === '1' ? 'a' : 'b') + '"]');
                if (btn) send(e.key === '1' ? 'a' : 'b', btn);
              });
            })();
          </script>
        <?php endif; ?>
        <p>This is highly experimental. Jokes may be offensive, nonsensical, or both. Human feedback is how we extract the good responses and reward them.</p>
        <p>Select the joke you like more, say both suck, skip, or flag if you think it's too far...</p>
      </div>

<?php jokes_end(); ?>
