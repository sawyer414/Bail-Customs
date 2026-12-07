<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';
pageHeader('Sankaku Pro');
$palette = ['#000000' => 'Black', '#A6A6A6' => 'Gray', '#FFFFFF' => 'White', '#77FF58' => 'Green', '#00E5F0' => 'Cyan', '#008BE0' => 'Blue', '#8000D5' => 'Purple', '#E000FF' => 'Magenta', '#EE95EE' => 'Pink', '#FF0000' => 'Red', '#FF8C00' => 'Orange'];
$defaults = ['part-blade-body' => '#A6A6A6', 'part-blade-edge' => '#FFFFFF', 'part-safe-scale' => '#000000', 'part-safe-body' => '#000000', 'part-safe-spacer' => '#FF8C00', 'part-bite-scale' => '#000000', 'part-bite-body' => '#000000', 'part-bite-spacer' => '#FF8C00'];
$colorSelect = function (string $part) use ($palette, $defaults): void {
    echo '<select data-part="' . $part . '">';
    foreach ($palette as $hex => $name) {
        echo '<option value="' . $hex . '"' . ($hex === $defaults[$part] ? ' selected' : '') . '>' . $name . ' (' . $hex . ')</option>';
    }
    echo '</select>';
};
?>
<main class="customizer">
  <div class="container customizer-grid">
    <div class="customizer-preview">
      <svg id="knife-preview" viewBox="0 0 600 200" role="img" aria-label="Butterfly knife preview">
        <g id="part-blade-body"><path d="M20 100 L150 78 Q210 70 250 88 L250 112 Q210 130 150 122 Z" fill="#A6A6A6" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-blade-edge"><path d="M20 100 L150 122 Q210 130 250 112 L250 106 Q210 122 150 114 L60 100 Z" fill="#FFFFFF" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-scale"><path d="M250 70 L560 56 Q585 56 585 76 L585 82 L250 86 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-body"><path d="M250 86 L585 82 L585 94 L250 96 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-safe-spacer"><rect x="390" y="82" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="82" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-scale"><path d="M250 130 L560 144 Q585 144 585 124 L585 118 L250 114 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-body"><path d="M250 114 L585 118 L585 106 L250 104 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g id="part-bite-spacer"><rect x="390" y="104" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="104" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
      </svg>
    </div>
    <form class="customizer-controls" id="customizer-form">
      <p class="eyebrow">SANKAKU SERIES · CUSTOMIZE</p>
      <h1>Sankaku Pro</h1>
      <p>A distinctive Bali Customs design. Choose your colors below, then contact us for current availability and details.</p>
      <label>Blade body <?php $colorSelect('part-blade-body'); ?></label>
      <label>Blade edge <?php $colorSelect('part-blade-edge'); ?></label>
      <label>Safe handle scale <?php $colorSelect('part-safe-scale'); ?></label>
      <label>Safe handle body <?php $colorSelect('part-safe-body'); ?></label>
      <label>Safe handle spacer <?php $colorSelect('part-safe-spacer'); ?></label>
      <label>Bite handle scale <?php $colorSelect('part-bite-scale'); ?></label>
      <label>Bite handle body <?php $colorSelect('part-bite-body'); ?></label>
      <label>Bite handle spacer <?php $colorSelect('part-bite-spacer'); ?></label>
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
