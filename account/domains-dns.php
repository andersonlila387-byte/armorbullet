<?php
declare(strict_types=1);
$ab_account_page = 'domains-dns';
$ab_account_title = 'DNS management';
$ab_account_crumb = [['label' => 'Domains', 'href' => 'domains'], ['label' => 'DNS']];
$section_heading = 'DNS management';
$section_text = 'Edit DNS records for domains on your account — A, AAAA, CNAME, MX, TXT, NS.';
$section_empty_title = 'No DNS zones';
$section_empty_text = 'DNS zones appear after you register or transfer a domain to Armorbullet.';
require __DIR__ . '/_section.php';
