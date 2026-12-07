<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';
pageHeader('Customize');
?>
<main class="customizer">
  <div class="container customizer-grid">
    <div class="customizer-preview">
      <svg id="knife-preview" viewBox="0 0 600 200" role="img" aria-label="Butterfly knife preview">
        <g id="part-blade"><path d="M20 100 L150 78 Q210 70 250 88 L250 112 Q210 130 150 122 Z" fill="#c9ccd0" stroke="#000" stroke-opacity=".5" stroke-width="2"/><path d="M60 100 L220 100" stroke="#000" stroke-opacity=".25" stroke-width="2"/></g>
        <g id="part-handle-top"><path d="M250 70 L560 56 Q585 56 585 76 L585 90 L250 90 Z" fill="#2b2b2b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-handle-bottom"><path d="M250 110 L585 110 L585 124 Q585 144 560 144 L250 130 Z" fill="#2b2b2b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-latch"><rect x="395" y="86" width="90" height="28" rx="6" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-pins" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"><circle cx="270" cy="100" r="9"/><circle cx="545" cy="100" r="9"/></g>
      </svg>
    </div>
    <form class="customizer-controls" id="customizer-form">
      <p class="eyebrow">BUILD YOURS</p>
      <h1>Customize your knife.</h1>
      <label>Blade <input type="color" data-part="part-blade" data-target="path" value="#c9ccd0" /></label>
      <label>Top handle <input type="color" data-part="part-handle-top" data-target="path" value="#2b2b2b" /></label>
      <label>Bottom handle <input type="color" data-part="part-handle-bottom" data-target="path" value="#2b2b2b" /></label>
      <label>Latch <input type="color" data-part="part-latch" data-target="rect" value="#c1a66b" /></label>
      <label>Pivot pins &amp; hardware <input type="color" data-part="part-pins" data-target="g" value="#c1a66b" /></label>
      <div class="customizer-actions">
        <button class="btn" type="button" id="customizer-reset">Reset</button>
        <a class="btn" id="customizer-contact" href="contact.html">Request this build <span aria-hidden="true">→</span></a>
      </div>
    </form>
  </div>
</main>
<script src="customize.js" defer></script>
<?php pageFooter(); ?>
