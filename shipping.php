<?php
declare(strict_types=1);

// Flat shipping rates in cents, by destination country (ISO 3166-1 alpha-2).
const SHIPPING_DOMESTIC_COUNTRY = 'US';
const SHIPPING_DOMESTIC_CENTS = 800;
const SHIPPING_INTERNATIONAL_CENTS = 2500;

function shippingCents(string $country): int
{
    return strtoupper($country) === SHIPPING_DOMESTIC_COUNTRY ? SHIPPING_DOMESTIC_CENTS : SHIPPING_INTERNATIONAL_CENTS;
}
