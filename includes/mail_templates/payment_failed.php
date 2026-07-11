<?php
/** @var string $name @var string $invoiceNumber @var string $invoiceUrl @var string $reason */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$num = htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8');
$invoiceUrl = htmlspecialchars($invoiceUrl, ENT_QUOTES, 'UTF-8');
$reason = htmlspecialchars($reason ?? '', ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">We could not complete payment for invoice <strong><?= $num ?></strong>.</p>
<?php if ($reason !== ''): ?>
<p style="margin:0 0 14px;font-size:13px;color:#6b7280;">Details: <?= $reason ?></p>
<?php endif; ?>
<p style="margin:0 0 16px;">No charges were finalized. You can try again with another method from your panel.</p>
<p style="margin:0;">
  <a href="<?= $invoiceUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Retry payment</a>
</p>
