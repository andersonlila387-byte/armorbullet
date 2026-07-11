<?php
/** @var string $name @var string $invoiceNumber @var string $totalFormatted @var string $instructions @var string $invoiceUrl */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$num = htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8');
$totalFormatted = htmlspecialchars($totalFormatted, ENT_QUOTES, 'UTF-8');
$instructions = nl2br(htmlspecialchars($instructions, ENT_QUOTES, 'UTF-8'));
$invoiceUrl = htmlspecialchars($invoiceUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">You selected <strong>manual / bank transfer</strong> for invoice <strong><?= $num ?></strong> (<?= $totalFormatted ?>).</p>
<div style="margin:0 0 18px;padding:14px 16px;background:#fffbeb;border:1px solid #fde68a;border-radius:5px;font-size:13px;color:#78350f;line-height:1.55;">
  <?= $instructions ?>
</div>
<p style="margin:0 0 14px;font-size:13px;color:#6b7280;">Include your invoice number in the transfer reference. Services activate after we confirm payment.</p>
<p style="margin:0;">
  <a href="<?= $invoiceUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">View invoice</a>
</p>
