<?php
declare(strict_types=1);
require_once __DIR__ . '/storage.php';

function pageHeader(string $title): void
{
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($title) ?> | Bail Customs</title><link rel="stylesheet" href="style.css" /><script src="menu.js" defer></script><script src="site.js" defer></script></head>
<body><header><div class="container header-inner">
<a href="index.html" class="logo-image-link"><img class="logo-image" src="images/MiniLogo.JPG" alt="Bail Customs" /></a>
<a class="btn header-cta" href="customize.php">Customize Your Knife</a>
<button class="menu-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
<nav id="site-nav" aria-label="Main navigation"><a href="index.html">Home</a><a href="all-products.html">All Products</a><a href="customize.php">Customize</a><a href="contact.html">Contact</a></nav>
</div></header><?php
}

function pageFooter(): void
{
    ?><footer><div class="container footer-inner"><a href="index.html" class="logo-image-link"><img class="logo-image" src="images/MiniLogo.JPG" alt="Bail Customs" /></a><span>&copy; 2026 Bail Customs. All rights reserved.</span><a href="contact.html">Contact</a></div></footer></body></html><?php
}
