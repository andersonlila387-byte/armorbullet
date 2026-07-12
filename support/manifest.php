<?php
/**
 * Web app manifest for the support app. start_url/scope are relative to this
 * file's own location (not hardcoded to /hosting/...) so this works whether
 * it's served at /hosting/support/ or as the docroot of its own subdomain.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

echo json_encode([
    'name' => 'Armorbullet Support',
    'short_name' => 'AB Support',
    'description' => 'Support agent app — live chat, hosting, DNS, and payments on the go.',
    'start_url' => 'app-home',
    'scope' => './',
    'display' => 'standalone',
    'background_color' => '#0B0C0A',
    'theme_color' => '#0B0C0A',
    'orientation' => 'portrait',
    'icons' => [
        ['src' => ab_base_path() . '/logo/favicon.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => ab_base_path() . '/logo/logo.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
    ],
]);
