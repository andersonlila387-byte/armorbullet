<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/aapanel.php';
foreach (['/site?action=GetPHPVersion', '/ajax?action=GetPHPVersion', '/site?action=get_site_types'] as $path) {
    echo "=== $path ===\n";
    $r = ab_aapanel_request($path, []);
    echo json_encode($r, JSON_PRETTY_PRINT) . "\n\n";
}
