<?php
declare(strict_types=1);
require_once __DIR__ . '/storage.php';

function pageHeader(string $title): void
{
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($title) ?> | Bali Customs</title><link rel="stylesheet" href="style.css" /><script src="menu.js" defer></script><script src="site.js" defer></script></head>
<body><header><div class="container header-inner">
<a href="index.html" class="logo-image-link"><img class="logo-image" src="images/NYBC_LargeLogo.PNG" alt="Bali Customs" /></a>
<button class="menu-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
<nav id="site-nav" aria-label="Main navigation"><a href="index.html">Home</a><a href="all-products.html">All Products</a><a class="active" href="product.php?id=sankaku-pro">Sankaku Pro</a><a href="contact.html">Contact</a></nav>
</div></header><?php
}

function pageFooter(): void
{
    ?><footer><div class="container footer-inner"><a href="index.html" class="logo-image-link"><img class="logo-image" src="images/NYBC_LargeLogo.PNG" alt="Bali Customs" /></a><span>&copy; 2026 Bali Customs. All rights reserved.</span><a href="contact.html">Contact</a></div></footer></body></html><?php
}
