<?php
/** @var string $name @var string $email @var string $ip @var string $when @var string $userAgent @var string $panelUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$ip = htmlspecialchars($ip, ENT_QUOTES, 'UTF-8');
$when = htmlspecialchars($when, ENT_QUOTES, 'UTF-8');
$ua = htmlspecialchars(mb_substr($userAgent, 0, 160), ENT_QUOTES, 'UTF-8');
$panelUrl = htmlspecialchars($panelUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">Someone just signed in to your Armorbullet Host account.</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;font-size:13px;margin:0 0 18px;border:1px solid #e5e7eb;border-radius:5px;">
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;width:110px;">When</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;font-weight:600;"><?= $when ?></td></tr>
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">IP</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;font-family:ui-monospace,monospace;"><?= $ip ?></td></tr>
  <tr><td style="padding:10px 12px;color:#6b7280;">Device</td><td style="padding:10px 12px;font-size:12px;color:#4b5563;"><?= $ua !== '' ? $ua : 'Unknown' ?></td></tr>
</table>
<p style="margin:0 0 14px;font-size:13px;color:#6b7280;">If this was you, no action needed. If not, reset your password immediately and contact support.</p>
<p style="margin:0;">
  <a href="<?= $panelUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Account security</a>
</p>
