<?php
/** @var string $resetUrl */
$resetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">We received a request to reset the password for your Armorbullet Host account.</p>
<p style="margin:0 0 20px;">
  <a href="<?= $resetUrl ?>" style="display:inline-block;background:#0B0C0A;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:0.04em;text-transform:uppercase;padding:14px 22px;border-radius:5px;">Reset password</a>
</p>
<p style="margin:0 0 10px;font-size:13px;color:#6b7280;">This link expires in <strong>1 hour</strong> and can only be used once.</p>
<p style="margin:0;font-size:13px;color:#6b7280;">If you did not request a reset, you can ignore this email — your password will stay the same.</p>
