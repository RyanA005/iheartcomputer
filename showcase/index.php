<?php

require dirname(__DIR__) . '/assets/_layout.php';

new_render_header(
    'Student Showcase - IHEARTCOMPUTER',
    'IHEARTCOMPUTER Student Showcase at NJIT — Nov 18, 2026'
);
?>

      <section style="margin-bottom: 2.25rem;">
        <h1 class="h1" style="margin-bottom: 0.2rem;">Student Showcase</h1>
        <p class="muted upper" style="margin: 0 0 1rem; font-size: 0.85rem; letter-spacing: 0.06em;">
          Wed Nov 18, 2026 · 2:30–6:00 PM ET · GITC 4402
        </p>
        <p style="margin: 0 0 0.85rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
          A chance for NJIT students to share what they have been building, 
          see what others are doing, and share their interests in all areas of computing.
        </p>
        <p style="margin: 0 0 0.85rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
          We are inviting student presenters to give short talks or live demos, 
          then hang out for questions, comments, and networking. 
          Hosted by IHEARTCOMPUTER (IHC), an NJIT ACM special interest group.
        </p>
        <p style="margin: 0 0 1.75rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
          We want to see things you have built for school, clubs, hackathons, research, business, or just fun.
          Works in progress, theoretical demos, and hands-on showcases are all welcome.
        </p>
      </section>

      <section style="margin-bottom: 2.5rem;">
        <div class="row" style="align-items: baseline; margin-bottom: 1rem;">
          <h2 class="h2">presenters</h2>
        </div>
        <ul class="list" style="margin-bottom: 0;">
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">2:30</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Ryan Alport</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Intro</span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">2:50</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">David Nweze</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Does Rest Win NBA Games?<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">An end-to-end data pipeline and Tableau dashboard on how rest affects NBA results, using 10 seasons and 24,000 team-games.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">3:00</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Armen Deroian</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">NJIT RockSat Team<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Stella II, a modular dual-stage suborbital platform with a deployable CUBE payload and attitude control.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">3:15</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Brandon Howe</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Generalized Inoculation Prompting<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Active research on setups that prevent models from learning bad behavior regardless of their training material.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">3:30</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Jivitesh Duddu</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Portfolio<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Poems, games, artworks, UI designs, and more.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">3:45</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Nick Columbus</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Eternal Bloom Video Game<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Active development of a video game being built by a startup.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">4:00</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Jimmy Silva</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Memory Forensics<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">A look at what memory forensics is and how it helps with DFIR and malware analysis, plus a challenge from SpookyCTF 2026.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">4:15</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Graham Beyer</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Self-Hosting Using Proxmox<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Using Proxmox on a home server to self-host Minecraft servers, websites, a personal movie library, and more.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">4:30</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Bavan Divaaniaazar</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">HPC Hub<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">An app that puts every supercomputer you have access to in one place: nodes, terminals, Slurm jobs, files, and allocation usage.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">4:45</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Carl Furtado</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">Simulating Human-Like User Input<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">Generating mouse trajectories and keyboard patterns that look human, not machine-controlled.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">5:00</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Dan Emerle</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">VST Playground<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">A from-scratch virtual synth instrument in C++ with the JUCE framework.</span></span>
            </div>
          </li>
          <li>
            <div class="list-row list-row-timeline">
              <span class="list-num" style="font-size: 0.95rem;">5:15</span>
              <strong class="list-title" style="display: block; font-size: 1.05rem; line-height: 1.25;">Aidan Lowell</strong>
              <span class="list-body" style="font-size: 0.95rem; color: #333;">DeckSense and Vibe Coding<br><span class="muted" style="font-size: 0.85rem; font-weight: normal;">DeckSense.app, a live app in active development and how to push code with AI.</span></span>
            </div>
          </li>
        </ul>
      </section>

      <section style="margin-bottom: 2.25rem;">
        <p style="margin: 0 0 1.15rem; font-size: 1.05rem; line-height: 1.55; color: #333;">
          Please apply and feel free to reach out on Discord with any questions!
        </p>
        <div class="row" style="justify-content: flex-start; gap: 1rem 1.25rem;">
          <a class="btn" href="https://docs.google.com/forms/d/18kNCcA1zjjEMbY5tCaraGdbp_tCdZcyRofkQXqlH9bU/viewform" target="_blank" rel="noopener noreferrer">apply to present →</a>
          <a class="upper blue" href="/discord" style="font-size: 0.85rem;">join our discord →</a>
        </div>
      </section>

      <section style="margin-bottom: 2.25rem;">
        <div class="row" style="align-items: baseline; margin-bottom: 1rem;">
          <h2 class="h2">faq</h2>
        </div>
        <div class="list faq">
          <details>
            <summary class="upper">What medium can my presentation be?</summary>
            <p>Anything. Slides, a live demo, interactive, hardware on the table, video, whatever you want, as long as you don't make a mess and you can get through it in time.</p>
          </details>
          <details>
            <summary class="upper">How long is each talk?</summary>
            <p>Talk slots are 5, 10, or 15 minutes. We will keep everyone to their allotted time in order to keep it fair to all of our presenters.</p>
          </details>
          <details>
            <summary class="upper">Can you guys help me?</summary>
            <p>Sure! Hit us on <a href="/discord">Discord</a> and let's set it up! We are also planning to run a few office hours types of workshops prior to the showcase. We hope to give out some good advice and ideas for how to do good technical presentations there.</p>
          </details>
          <details>
            <summary class="upper">Does my project need to be finished?</summary>
            <p>No. Works in progress, prototypes, and unfinished research are all cool. As long as you can turn it into a compelling showcase, bring it on.</p>
          </details>
          <details>
            <summary class="upper">Who can apply?</summary>
            <p>NJIT students. Any major, any year, undergrad or grad. Individuals or teams. You do not need to be an IHC or ACM member, just have to have something cool to talk about.</p>
          </details>
          <details>
            <summary class="upper">What kinds of stuff are people presenting?</summary>
            <p>Software, hardware, games, research, AI, startups, design / art, coursework, club projects, hackathon builds—there are really no rules. We just want to see the cool things people are working on.</p>
          </details>
          <details>
            <summary class="upper">Do I have to stay the whole time?</summary>
            <p>You need to be available for your speaking window. Staying for more talks and hangout time is encouraged and respectful, but if you have to go, it's alright.</p>
          </details>
          <details>
            <summary class="upper">Does applying guarantee my spot?</summary>
            <p>If we had infinite time, everyone could talk as long as they wanted. Sadly, we don't. We will notify selected presenters after the Nov 8 deadline if we select them. If there is a lot of demand and people enjoy the event, we will do another, and anyone who didn't get selected the first time is first on deck!</p>
          </details>
          <details>
            <summary class="upper">I have a question / weird idea. Who do I ask?</summary>
            <p>Ping us on <a href="/discord">Discord</a>! We are super active and we love questions and weird ideas!</p>
          </details>
        </div>
      </section>

<?php new_render_footer(); ?>
