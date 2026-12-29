<?php
/**
 * Offer Zone Menu API
 *
 * GET /api/offer_zone_api.php → { success, data: { enabled, label, icon, link } }
 *
 * Reads the admin-controlled Offer Zone mega-menu entry (shown as the first
 * item in the header mega menu / mobile sidebar, before the category list).
 * Settings are edited from the admin panel at offer-zone-menu.php.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Cache-Control, Pragma');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$configFile = __DIR__ . '/../config/offer_zone_menu.json';
$defaults = [
    'enabled' => false,
    'label' => 'Offer Zone',
    'icon' => 'tag',
    'link' => '/allproducts?discount=1',
];

$settings = $defaults;
if (file_exists($configFile)) {
    $raw = json_decode(file_get_contents($configFile), true);
    if (is_array($raw)) {
        $settings = array_merge($defaults, $raw);
    }
}

echo json_encode(['success' => true, 'data' => $settings]);
