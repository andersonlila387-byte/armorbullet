<?php
declare(strict_types=1);
$ab_account_page = 'domains-transfer';
$ab_account_title = 'Transfer domain';
$ab_account_crumb = [['label' => 'Domains', 'href' => 'domains'], ['label' => 'Transfer']];
$section_heading = 'Transfer a domain';
$section_text = 'Move your domain to Armorbullet with an auth code from your current registrar.';
$section_empty_title = 'Transfers not started';
$section_empty_text = 'When transfer flow is live, you will unlock the domain here and update nameservers automatically.';
require __DIR__ . '/_section.php';
