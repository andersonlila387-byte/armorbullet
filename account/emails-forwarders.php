<?php
declare(strict_types=1);
$ab_account_page = 'emails-forwarders';
$ab_account_title = 'Email forwarders';
$ab_account_crumb = [['label' => 'Emails', 'href' => 'emails'], ['label' => 'Forwarders']];
$section_heading = 'Email forwarders';
$section_text = 'Forward addresses to Gmail, Outlook, or another mailbox without a full account.';
$section_empty_title = 'No forwarders';
$section_empty_text = 'Add forwarders when email service is active on your domain.';
require __DIR__ . '/_section.php';
