<?php
declare(strict_types=1);
// Included by product.php for the sankaku-pro product; expects $product.
$palette = ['#000000' => 'Black', '#A6A6A6' => 'Gray', '#FFFFFF' => 'White', '#77FF58' => 'Green', '#00E5F0' => 'Cyan', '#008BE0' => 'Blue', '#8000D5' => 'Purple', '#E000FF' => 'Magenta', '#EE95EE' => 'Pink', '#FF0000' => 'Red', '#FF8C00' => 'Orange'];
$defaults = ['part-blade-body' => '#A6A6A6', 'part-blade-edge' => '#FFFFFF', 'part-safe-scale' => '#000000', 'part-safe-body' => '#000000', 'part-safe-spacer' => '#FF8C00', 'part-bite-scale' => '#000000', 'part-bite-body' => '#000000', 'part-bite-spacer' => '#FF8C00'];
$colorSelect = function (string $part) use ($palette, $defaults): void {
    echo '<input type="hidden" data-part="' . $part . '" value="' . $defaults[$part] . '" data-name="' . $palette[$defaults[$part]] . '">';
    echo '<div class="swatches" role="radiogroup">';
    foreach ($palette as $hex => $name) {
        $on = $hex === $defaults[$part];
        echo '<button type="button" class="swatch' . ($on ? ' selected' : '') . '" role="radio" aria-checked="' . ($on ? 'true' : 'false') . '" data-value="' . $hex . '" data-name="' . $name . '" title="' . $name . '" aria-label="' . $name . '" style="background:' . $hex . '"></button>';
    }
    echo '</div>';
};
$honeyImages = ['Thin' => 'images/CarbonHoney_Thin.JPG', 'Medium' => 'images/CarbonHoney_Medium.JPG', 'Thick' => 'images/CarbonHoney_Thick.JPG'];
?>
<main class="customizer">
  <div class="container customizer-grid">
    <div class="customizer-preview">
      <div id="knife-stage" class="knife-stage" aria-label="Drag to rotate the knife"></div>
      <p class="knife-hint">Drag to rotate</p>
      <svg id="knife-preview" hidden viewBox="0 0 600 200" role="img" aria-label="Butterfly knife preview">
        <g data-g="part-blade-body"><path d="M20 100 L150 78 Q210 70 250 88 L250 112 Q210 130 150 122 Z" fill="#A6A6A6" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-blade-edge"><path d="M20 100 L150 122 Q210 130 250 112 L250 106 Q210 122 150 114 L60 100 Z" fill="#FFFFFF" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-safe-scale"><path d="M250 70 L560 56 Q585 56 585 76 L585 82 L250 86 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-safe-body"><path d="M250 86 L585 82 L585 94 L250 96 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-safe-spacer"><rect x="390" y="82" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="82" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-bite-scale"><path d="M250 130 L560 144 Q585 144 585 124 L585 118 L250 114 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-bite-body"><path d="M250 114 L585 118 L585 106 L250 104 Z" fill="#000000" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
        <g data-g="part-bite-spacer"><rect x="390" y="104" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/><rect x="500" y="104" width="14" height="14" fill="#FF8C00" stroke="#000" stroke-opacity=".5" stroke-width="2"/></g>
      </svg>
      <p class="customizer-description"><?= nl2br(e($product['description'])) ?></p>
    </div>
    <form class="customizer-controls" id="customizer-form">
      <p class="eyebrow"><?= e($product['series']) ?></p>
      <h1><?= e($product['name']) ?></h1>
      <p><?= e(priceText($product['price_cents'])) ?></p>
      <?php if ($product['price_cents'] !== null && (int) $product['price_cents'] >= 50): ?><div><a class="btn" href="checkout.php?id=<?= rawurlencode($product['id']) ?>">Buy now</a></div><?php endif; ?>
      <div class="field"><span class="field-label">Blade body</span> <?php $colorSelect('part-blade-body'); ?></div>
      <div class="field"><span class="field-label">Blade edge</span> <?php $colorSelect('part-blade-edge'); ?></div>
      <div class="field"><span class="field-label">Safe handle scale</span> <?php $colorSelect('part-safe-scale'); ?></div>
      <div class="field"><span class="field-label">Safe handle body</span> <?php $colorSelect('part-safe-body'); ?></div>
      <div class="field"><span class="field-label">Safe handle spacer</span> <?php $colorSelect('part-safe-spacer'); ?></div>
      <div class="field"><span class="field-label">Bite handle scale</span> <?php $colorSelect('part-bite-scale'); ?></div>
      <div class="field"><span class="field-label">Bite handle body</span> <?php $colorSelect('part-bite-body'); ?></div>
      <div class="field"><span class="field-label">Bite handle spacer</span> <?php $colorSelect('part-bite-spacer'); ?></div>
      <div class="field"><span class="field-label">Carbon Honey</span>
        <div class="honey-picker" role="radiogroup">
          <input type="hidden" id="carbon-honey-type" name="carbon-honey" value="Medium">
          <?php foreach ($honeyImages as $label => $src): $on = $label === 'Medium'; ?>
          <button type="button" class="honey-option<?= $on ? ' selected' : '' ?>" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" data-value="<?= $label ?>"><img src="<?= $src ?>" alt="<?= $label ?>" loading="lazy"><span><?= $label ?></span></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="customizer-actions">
        <button class="btn" type="button" id="customizer-reset">Reset</button>
        <a class="btn" id="customizer-contact" href="contact.html">Request this build <span aria-hidden="true">→</span></a>
      </div>
    </form>
  </div>
</main>
<script src="customize.js" defer></script>
