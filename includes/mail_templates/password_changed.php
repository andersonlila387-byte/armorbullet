<?php
/** @var string $name @var string $loginUrl @var string $when */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$loginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
$when = htmlspecialchars($when, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">Your Armorbullet Host password was changed successfully<?= $when !== '' ? ' on <strong>' . $when . '</strong>' : '' ?>.</p>
<p style="margin:0 0 14px;font-size:13px;color:#6b7280;">If you made this change, you’re all set. If not, contact support immediately and secure your email account.</p>
<p style="margin:0;">
  <a href="<?= $loginUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Sign in</a>
</p>
