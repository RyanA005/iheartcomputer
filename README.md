# [iheartcomputer.club](https://iheartcomputer.club) website source

we will provide links, updates, project files, and all kinds of club resources through here

the application code is written by [ryan alport](https://ryanalport.com), mostly by hand. projects have various authors. feel free to contact with any feedback!

## joke ratings

unlisted page for club members to rate joke pairs: `/projects/llm-training/jokes`

it is not in the projects index or the nav. the real pool can be crude, so the page has an 18+ check. nothing is generated on the server. members get in with a shared invite code and a handle. no accounts.

storage is files, not a database. `data/jokes/pool.jsonl` is the candidate pool, `ratings.jsonl` is append-only (locked with `flock`), `raters.json` is the roster, and `throttle.json` is the rate limit log. `config.php` in that same directory holds the invite code and the admin secret.

`data/` is gitignored, and `data/.htaccess` is `Require all denied`, so apache will not serve the pool, the ratings, or the config. that is the same rule the hit log already uses. the php built-in server ignores `.htaccess`, so local runs have to use the router below, which returns 403 for `/data`.

### local

```bash
php projects/llm-training/jokes/setup.php
php -S localhost:8080 projects/llm-training/jokes/dev-router.php
```

open `http://localhost:8080/projects/llm-training/jokes/`. setup writes `data/jokes/config.php` and prints the invite code and admin secret once. if `pool.jsonl` is missing it copies the fake clean `pool.example.jsonl`. that example is not training data.

admin export is `http://localhost:8080/projects/llm-training/jokes/admin/`.

### config

`data/jokes/config.php` returns an array. copy `projects/llm-training/jokes/config.example.php` and replace both values. they must differ, and each must be at least 12 characters. `replace-me` is rejected.

```php
<?php
return [
    'invite_code' => 'a long random code',
    'admin_secret' => 'a different long random secret',
];
```

`JOKES_INVITE_CODE` and `JOKES_ADMIN_SECRET` override the file. `JOKES_DATA_DIR` overrides the directory if you want the files outside the checkout (absolute path, or relative to the repo). a path inside the repo that is not under `data/` is refused, because it would be web-readable.

do not commit the config, the pool, or the ratings.

### server

after this is on main, fast-forward the live checkout the usual way: admin, operations, pull. that runs `/usr/local/sbin/iheartcomputer-pull`. then once, on the server:

1. `mkdir -p data/jokes` and make sure php can write it (the hit log already writes `data/`).
2. copy `config.example.php` to `data/jokes/config.php`, set a real invite code and admin secret, `chmod 600` the file. or set the two env vars for php-fpm.
3. confirm `https://iheartcomputer.club/data/jokes/pool.jsonl` and `.../config.php` are 403.
4. sign in at `https://iheartcomputer.club/projects/llm-training/jokes/admin/` and upload the real pool. that replaces `data/jokes/pool.jsonl`. leave the example pool off the server.

### export

the admin page (admin secret, not the invite code) has:

- pairwise jsonl: `prompt`, `chosen`, `rejected`, `rater`, `ts` for A/B picks only, for DPO or GRPO. skips, both-bad, and anything flagged are left out.
- raw ratings jsonl: every vote.
- raters json.
- a leaderboard of jokes by win rate. flagged jokes are left off it.

upload a jsonl file there to replace the pool. the previous file is kept as `data/jokes/pool.prev.jsonl`.
