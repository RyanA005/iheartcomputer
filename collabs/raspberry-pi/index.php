<?php

require dirname(__DIR__, 2) . '/assets/_layout.php';

new_render_header(
  'IHEARTCOMPUTER x Raspberry Pi',
);
?>

   <section class="split" style="margin-bottom: 2rem; align-items: center;">
    <div style="display: flex; justify-content: center; align-items: center; width: 100%;">
     <img
      src="/collabs/raspberry-pi/ihc-raspberry-pi.png"
      alt="IHEARTCOMPUTER x Raspberry Pi"
      width="1254"
      height="1254"
      style="display: block; width: min(100%, 28rem); height: auto;"
     >
    </div>
    <div>
     <h1 class="h1" style="margin-bottom: 0.65rem;">I<span class="red">♥</span>COMPUTER x Raspberry Pi</h1>
     <p style="margin: 0 0 1.1rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
      The tech powering Raspberry Pi, how to get started, what you can build, and more.
     </p>
     <div class="row" style="justify-content: flex-start; gap: 1rem 1.25rem;">
      <a class="btn" href="/discord">join discord →</a>
      <a class="upper blue" href="https://www.raspberrypi.com/" style="font-size: 0.85rem;" target="_blank" rel="noopener noreferrer">raspberrypi.com →</a>
     </div>
    </div>
   </section>

<?php new_render_footer(); ?>
