<?php
/** @var string $name @var string $email @var string $panelUrl @var string $loginUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$panelUrl = htmlspecialchars($panelUrl, ENT_QUOTES, 'UTF-8');
$loginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
$emailH = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">Welcome to <strong>Armorbullet Host</strong>. Your account is ready — manage hosting, domains, billing, and apps from one panel.</p>
<p style="margin:0 0 6px;font-size:13px;color:#6b7280;">Signed up as</p>
<p style="margin:0 0 20px;font-family:ui-monospace,monospace;font-size:14px;background:#f4f5f7;padding:10px 12px;border-radius:5px;"><?= $emailH ?></p>
<p style="margin:0 0 20px;">
  <a href="<?= $panelUrl ?>" style="display:inline-block;background:#0B0C0A;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:0.04em;text-transform:uppercase;padding:14px 22px;border-radius:5px;">Open your panel</a>
</p>
<p style="margin:0;font-size:13px;color:#6b7280;">Next: order a plan, connect a domain, install WordPress or deploy Node/Python/Go.</p>
<p style="margin:16px 0 0;font-size:13px;color:#6b7280;">Sign in anytime: <a href="<?= $loginUrl ?>" style="color:#68714f;"><?= $loginUrl ?></a></p>
