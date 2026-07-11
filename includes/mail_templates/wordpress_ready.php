<?php
/** @var string $name @var string $domain @var string $adminUser @var string $wpPanelUrl @var string $siteUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$domain = htmlspecialchars($domain, ENT_QUOTES, 'UTF-8');
$adminUser = htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8');
$wpPanelUrl = htmlspecialchars($wpPanelUrl, ENT_QUOTES, 'UTF-8');
$siteUrl = htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">WordPress is installed and ready on <strong><?= $domain ?></strong>.</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;font-size:13px;margin:0 0 18px;border:1px solid #e5e7eb;border-radius:5px;">
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">Site</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;"><a href="<?= $siteUrl ?>" style="color:#68714f;font-weight:600;"><?= $domain ?></a></td></tr>
  <tr><td style="padding:10px 12px;color:#6b7280;">Admin user</td><td style="padding:10px 12px;font-family:ui-monospace,monospace;"><?= $adminUser ?></td></tr>
</table>
<p style="margin:0 0 14px;font-size:13px;color:#6b7280;">Use one-click admin login from your Armorbullet panel (Hostinger/cPanel style). Password is also shown in the WP panel for recovery.</p>
<p style="margin:0;">
  <a href="<?= $wpPanelUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Open WordPress panel</a>
</p>
