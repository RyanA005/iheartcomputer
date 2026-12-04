<?php

require __DIR__ . '/assets/_layout.php';

new_render_header('IHEARTCOMPUTER', 'IHEARTCOMPUTER - computer club at NJIT', <<<'HTML'
<meta property="og:type" content="website">
  <meta property="og:url" content="https://iheartcomputer.club/">
  <meta property="og:title" content="IHEARTCOMPUTER">
  <meta property="og:description" content="IHEARTCOMPUTER - computer club at NJIT">
  <meta property="og:image" content="https://iheartcomputer.club/assets/preview.png">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1332">
  <meta property="og:image:height" content="1181">
  <meta property="og:image:alt" content="I heart computer logo">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="IHEARTCOMPUTER">
  <meta name="twitter:description" content="IHEARTCOMPUTER - computer club at NJIT">
  <meta name="twitter:image" content="https://iheartcomputer.club/assets/preview.png">
HTML);
?>

      <section class="split" style="margin-bottom: 1.75rem;">
        <div style="display: flex; justify-content: center; align-items: center; width: 100%;">
          <div class="ca-wrap" style="width: min(100%, 32rem); aspect-ratio: 72 / 70; position: relative; overflow: hidden; background: #f2f2f0; touch-action: none; cursor: crosshair;">
            <canvas id="ca-canvas" aria-label="growing neural cellular automata" style="opacity: 0; background: #f2f2f0;"></canvas>
          </div>
        </div>
        <div>
          <h1 class="h1">Computer Club at NJIT</h1>
          <p class="muted" style="margin: 0 0 1.1rem;">Weekly projects, demos, workshops, and whatever else we feel like. Come make cool stuff with us!</p>
          <div class="row" style="justify-content: flex-start; gap: 1rem 1.25rem;">
            <a class="btn" href="/discord">join discord →</a>
            <a class="upper blue" href="/about/" style="font-size: 0.85rem;">about us →</a>
          </div>
          <p class="nca-aside" style="margin: 1.1rem 0 0;">
            <a href="https://ryanhub.org/blogs/neural-cellular-automata.html" class="muted" style="font-size: 0.78rem; text-decoration: none;" target="_blank" rel="noopener noreferrer">← read more about neural cellular automata</a>
          </p>
        </div>
      </section>

      <div class="panel band" style="padding: 1.1rem 1.1rem 1.1rem 1.25rem; margin-bottom: 2rem;">
        <div>
          <span class="upper red" style="display: block; font-size: 0.75rem; margin-bottom: 0.35rem;">next meeting</span>
          <strong class="upper" style="display: block; font-size: 1.35rem; line-height: 1.15;">The FULL LLM Training Pipeline</strong>
        </div>
        <ul class="upper" style="list-style: none; margin: 0; padding: 0; font-size: 0.85rem;">
          <li style="margin: 0.15rem 0;">date/time: 12/9 - 2:30pm</li>
          <li style="margin: 0.15rem 0;">room: GITC 3600</li>
        </ul>
        <p style="margin: 0; font-size: 0.9rem; color: #333;">
          How LLMs work, how we train them, the math, computer science, and philosophy... Live training the FUNNIEST LLM of all time...
        </p>
        <p class="upper">
          DO NOT MISS IT...
        </p>
      </div>

      <section>
        <div class="row" style="align-items: baseline; margin-bottom: 1rem;">
          <h2 class="h2">some of our favorite projects</h2>
          <a class="upper blue" href="/projects/" style="font-size: 0.85rem;">see all projects →</a>
        </div>

        <ul class="grid">
          <li class="card" style="border-left-color: #e10600;">
            <a href="/projects/art-and-worlds/">
              <img src="/projects/art-and-worlds/images/voxel-terrain.png" alt="" loading="lazy" width="320" height="180">
              <div style="padding: 0.7rem 0.85rem 0.85rem;">
                <strong class="upper" style="display: block; font-size: 0.95rem; line-height: 1.2;">Procedural Art and Worlds</strong>
                <div class="row" style="font-size: 0.72rem; margin-top: 0.25rem;">
                  <span class="upper red">graphics / js</span>
                  <span class="muted">2026</span>
                </div>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: #333;">procedural generation with five interactive demos</p>
              </div>
            </a>
          </li>
          <li class="card" style="border-left-color: #1a4fff;">
            <a href="/projects/neural-network/">
              <img src="/projects/neural-network/thumbnail.jpg" alt="" loading="lazy" width="320" height="180">
              <div style="padding: 0.7rem 0.85rem 0.85rem;">
                <strong class="upper" style="display: block; font-size: 0.95rem; line-height: 1.2;">Neural Networks</strong>
                <div class="row" style="font-size: 0.72rem; margin-top: 0.25rem;">
                  <span class="upper blue">ai / excel</span>
                  <span class="muted">2026</span>
                </div>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: #333;">machine learning implemented in a spreadsheet</p>
              </div>
            </a>
          </li>
          <li class="card" style="border-left-color: #1a9e4a;">
            <a href="/projects/where-does-the-time-go/">
              <img src="/projects/where-does-the-time-go/logo.png" alt="" loading="lazy" width="320" height="180">
              <div style="padding: 0.7rem 0.85rem 0.85rem;">
                <strong class="upper" style="display: block; font-size: 0.95rem; line-height: 1.2;">Where Does the Time Go?</strong>
                <div class="row" style="font-size: 0.72rem; margin-top: 0.25rem;">
                  <span class="upper green">systems / performance</span>
                  <span class="muted">2026</span>
                </div>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: #333;">why software is slow, with a real app case study</p>
              </div>
            </a>
          </li>
          <li class="card" style="border-left-color: #7a3cff;">
            <a href="/projects/box-physics/">
              <img src="/projects/box-physics/images/octree.png" alt="" loading="lazy" width="320" height="180">
              <div style="padding: 0.7rem 0.85rem 0.85rem;">
                <strong class="upper" style="display: block; font-size: 0.95rem; line-height: 1.2;">Physics Simulation</strong>
                <div class="row" style="font-size: 0.72rem; margin-top: 0.25rem;">
                  <span class="upper purple">physics / c</span>
                  <span class="muted">2026</span>
                </div>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: #333;">a basic physics engine from scratch in C</p>
              </div>
            </a>
          </li>
        </ul>
      </section>

  <script src="/assets/nca/twgl.min.js"></script>
  <script type="module" src="/assets/nca/render.js"></script>

<?php new_render_footer(); ?>
