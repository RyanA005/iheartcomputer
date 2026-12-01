<?php

require dirname(__DIR__, 2) . '/assets/_layout.php';

new_render_header(
  'IHEARTCOMPUTER x Microsoft',
);
?>

   <section class="split" style="margin-bottom: 2rem; align-items: center;">
    <div style="display: flex; justify-content: center; align-items: center; width: 100%;">
     <img
      src="/collabs/microsoft/ihc-microsoft.png"
      alt="IHEARTCOMPUTER x Microsoft"
      width="1254"
      height="1254"
      style="display: block; width: min(100%, 28rem); height: auto;"
     >
    </div>
    <div>
     <h1 class="h1" style="margin-bottom: 0.65rem;">I<span class="red">♥</span>COMPUTER x Microsoft</h1>
     <p style="margin: 0 0 1.1rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
      Windows, Azure, VS Code, and the developer stack, how to get started, what you can build, and more.
     </p>
     <div class="row" style="justify-content: flex-start; gap: 1rem 1.25rem;">
      <a class="btn" href="/discord">join discord →</a>
      <a class="upper blue" href="https://www.microsoft.com/" style="font-size: 0.85rem;" target="_blank" rel="noopener noreferrer">microsoft.com →</a>
     </div>
    </div>
   </section>

<?php new_render_footer(); ?>
