<?php
/** @var string $name @var string $domain @var string $message @var string $hostingUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$domain = htmlspecialchars($domain, ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
$hostingUrl = htmlspecialchars($hostingUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;"><?= $message ?></p>
<p style="margin:0 0 16px;font-family:ui-monospace,monospace;font-size:14px;background:#f4f5f7;padding:10px 12px;border-radius:5px;"><?= $domain ?></p>
<p style="margin:0;">
  <a href="<?= $hostingUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Open Hosting</a>
</p>
