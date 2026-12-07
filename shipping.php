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

function easypostConfigured(): bool
{
    return getenv('EASYPOST_API_KEY') !== false && getenv('EASYPOST_API_KEY') !== '' && getenv('SHIP_FROM_ZIP') !== false && getenv('SHIP_FROM_ZIP') !== '';
}

// Cheapest live USD carrier rate in cents from EasyPost; null if unavailable.
function easypostRateCents(array $to): ?int
{
    $env = static fn(string $name, string $default = ''): string => getenv($name) === false || getenv($name) === '' ? $default : (string) getenv($name);
    $payload = ['shipment' => [
        'to_address' => [
            'street1' => $to['line1'] ?? '', 'street2' => $to['line2'] ?? '', 'city' => $to['city'] ?? '',
            'state' => $to['state'] ?? '', 'zip' => $to['postal_code'] ?? '', 'country' => $to['country'] ?? '',
        ],
        'from_address' => [
            'street1' => $env('SHIP_FROM_STREET1'), 'city' => $env('SHIP_FROM_CITY'), 'state' => $env('SHIP_FROM_STATE'),
            'zip' => $env('SHIP_FROM_ZIP'), 'country' => $env('SHIP_FROM_COUNTRY', 'US'),
        ],
        'parcel' => [
            'length' => (float) $env('SHIP_PARCEL_LENGTH_IN', '10'), 'width' => (float) $env('SHIP_PARCEL_WIDTH_IN', '8'),
            'height' => (float) $env('SHIP_PARCEL_HEIGHT_IN', '4'), 'weight' => (float) $env('SHIP_PARCEL_WEIGHT_OZ', '16'),
        ],
    ]];
    $ch = curl_init('https://api.easypost.com/v2/shipments');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERPWD => $env('EASYPOST_API_KEY') . ':',
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($data) || $status >= 400 || empty($data['rates']) || !is_array($data['rates'])) {
        error_log('EasyPost rate lookup failed (' . $status . '): ' . (string) $body);
        return null;
    }
    $best = null;
    foreach ($data['rates'] as $rate) {
        if (!is_array($rate) || strtoupper((string) ($rate['currency'] ?? '')) !== 'USD' || !is_numeric($rate['rate'] ?? null)) {
            continue;
        }
        $cents = (int) round((float) $rate['rate'] * 100);
        if ($best === null || $cents < $best) {
            $best = $cents;
        }
    }
    return $best;
}

// Live rate for a full address, falling back to the flat country rate.
function shippingQuoteCents(array $address): int
{
    if (easypostConfigured()) {
        $live = easypostRateCents($address);
        if ($live !== null) {
            return $live;
        }
    }
    return shippingCents((string) ($address['country'] ?? ''));
}
