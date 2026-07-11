<?php
declare(strict_types=1);
$ab_account_page = 'hosting-backups';
$ab_account_title = 'Backups';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Backups']];
$section_heading = 'Backups';
$section_text = 'Scheduled and on-demand backups so you can roll back when something breaks.';
$section_empty_title = 'No backups yet';
$section_empty_text = 'Backup jobs run once hosting is provisioned. You will restore websites and databases from here.';
require __DIR__ . '/_section.php';
