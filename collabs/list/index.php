<?php

require dirname(__DIR__, 2) . '/assets/_layout.php';

function collab_title_from_slug(string $slug): string
{
    $map = [
        'att' => 'AT&T',
        'aws' => 'AWS',
        'c4' => 'C4',
        'gfuel' => 'G Fuel',
        'ibm' => 'IBM',
        'amd' => 'AMD',
        'asus' => 'ASUS',
        'skhynix' => 'SK hynix',
        't-mobile' => 'T-Mobile',
        'verison' => 'Verizon',
        'vmware' => 'VMware',
        'x' => 'X',
        'linus' => 'Linus Tech Tips',
        'raspberry-pi' => 'Raspberry Pi',
        'openai' => 'OpenAI',
        'nvidia' => 'NVIDIA',
    ];

    if (isset($map[$slug])) {
        return $map[$slug];
    }

    $parts = explode('-', $slug);
    $parts = array_map(static fn(string $part): string => ucfirst($part), $parts);
    return implode(' ', $parts);
}

$root = dirname(__DIR__);
$items = [];

foreach (scandir($root) ?: [] as $entry) {
    if ($entry === '.' || $entry === '..' || str_starts_with($entry, '_')) {
        continue;
    }
    if ($entry === 'list') {
        continue;
    }

    $dir = $root . DIRECTORY_SEPARATOR . $entry;
    if (!is_dir($dir) || !is_file($dir . DIRECTORY_SEPARATOR . 'index.php')) {
        continue;
    }

    $image = null;
    foreach (['ihc-' . $entry . '.png', 'ihc-' . $entry . '.jpg'] as $candidate) {
        if (is_file($dir . DIRECTORY_SEPARATOR . $candidate)) {
            $image = '/collabs/' . rawurlencode($entry) . '/' . rawurlencode($candidate);
            break;
        }
    }

    $items[] = [
        'title' => collab_title_from_slug($entry),
        'href' => '/collabs/' . rawurlencode($entry) . '/',
        'image' => $image,
    ];
}

usort($items, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));

new_render_header('Collabs - IHEARTCOMPUTER');
?>

      <h1 class="h1" style="margin-bottom: 1rem;">Collabs</h1>

      <ul style="list-style: none; margin: 0; padding: 0;">
        <?php foreach ($items as $item): ?>
          <li style="display: flex; align-items: center; gap: 0.85rem; padding: 0.55rem 0; border-bottom: 1px solid #ddd;">
            <?php if ($item['image']): ?>
              <img
                src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                alt=""
                width="48"
                height="48"
                loading="lazy"
                style="width: 3rem; height: 3rem; object-fit: contain; flex: none;"
              >
            <?php else: ?>
              <span style="display: inline-block; width: 3rem; height: 3rem; background: #eee; flex: none;"></span>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

<?php new_render_footer(); ?>
