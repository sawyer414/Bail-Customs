<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';
pageHeader('Sankaku Pro');
?>
<main class="customizer">
  <div class="container customizer-grid">
    <div class="customizer-preview">
      <svg id="knife-preview" viewBox="0 0 600 200" role="img" aria-label="Butterfly knife preview">
        <g id="part-blade-body"><path d="M20 100 L150 78 Q210 70 250 88 L250 112 Q210 130 150 122 Z" fill="#c9ccd0" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-blade-edge"><path d="M20 100 L150 122 Q210 130 250 112 L250 106 Q210 122 150 114 L60 100 Z" fill="#9aa0a6" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-scale"><path d="M250 70 L560 56 Q585 56 585 76 L585 82 L250 86 Z" fill="#2b2b2b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-body"><path d="M250 86 L585 82 L585 94 L250 96 Z" fill="#3a3a3a" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-spacer"><rect x="390" y="82" width="14" height="14" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="82" width="14" height="14" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-scale"><path d="M250 130 L560 144 Q585 144 585 124 L585 118 L250 114 Z" fill="#2b2b2b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-body"><path d="M250 114 L585 118 L585 106 L250 104 Z" fill="#3a3a3a" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-spacer"><rect x="390" y="104" width="14" height="14" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="104" width="14" height="14" fill="#c1a66b" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
      </svg>
    </div>
    <form class="customizer-controls" id="customizer-form">
      <p class="eyebrow">SANKAKU SERIES · CUSTOMIZE</p>
      <h1>Sankaku Pro</h1>
      <p>A distinctive Bali Customs design. Choose your colors below, then contact us for current availability and details.</p>
      <label>Blade body <input type="color" data-part="part-blade-body" value="#c9ccd0" /></label>
      <label>Blade edge <input type="color" data-part="part-blade-edge" value="#9aa0a6" /></label>
      <label>Safe handle scale <input type="color" data-part="part-safe-scale" value="#2b2b2b" /></label>
      <label>Safe handle body <input type="color" data-part="part-safe-body" value="#3a3a3a" /></label>
      <label>Safe handle spacer <input type="color" data-part="part-safe-spacer" value="#c1a66b" /></label>
      <label>Bite handle scale <input type="color" data-part="part-bite-scale" value="#2b2b2b" /></label>
      <label>Bite handle body <input type="color" data-part="part-bite-body" value="#3a3a3a" /></label>
      <label>Bite handle spacer <input type="color" data-part="part-bite-spacer" value="#c1a66b" /></label>
      <label>Carbon Honey
        <select id="carbon-honey-type" name="carbon-honey">
          <option value="None">None</option>
          <option value="Thin">Thin</option>
          <option value="Medium">Medium</option>
          <option value="Thick">Thick</option>
        </select>
      </label>
      <div class="customizer-actions">
        <button class="btn" type="button" id="customizer-reset">Reset</button>
        <a class="btn" id="customizer-contact" href="contact.html">Request this build <span aria-hidden="true">→</span></a>
      </div>
    </form>
  </div>
</main>
<script src="customize.js" defer></script>
<?php pageFooter(); ?>
