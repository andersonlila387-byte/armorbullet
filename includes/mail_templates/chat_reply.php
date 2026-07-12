<?php
/** @var string $name @var string $preview @var string $chatUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$preview = htmlspecialchars($preview, ENT_QUOTES, 'UTF-8');
$chatUrl = htmlspecialchars($chatUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">You have a new reply from Armorbullet Support.</p>
<p style="margin:0 0 16px;padding:12px 14px;background:#F4F5F7;border-radius:5px;font-size:14px;color:#374151;">&ldquo;<?= $preview ?>&rdquo;</p>
<p style="margin:16px 0 0;">
  <a href="<?= $chatUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Open chat</a>
</p>
