<?php
/**
 * @var string $name
 * @var string $invoiceNumber
 * @var string $totalFormatted
 * @var string $currency
 * @var string $paidAt
 * @var string $gateway
 * @var string $ref
 * @var string $invoiceUrl
 * @var string $hostingUrl
 * @var list<array{description?:string,line_total?:float|string}> $items
 */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$num = htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8');
$totalFormatted = htmlspecialchars($totalFormatted, ENT_QUOTES, 'UTF-8');
$currency = htmlspecialchars($currency, ENT_QUOTES, 'UTF-8');
$paidAt = htmlspecialchars($paidAt ?? '', ENT_QUOTES, 'UTF-8');
$gateway = htmlspecialchars($gateway ?? 'Payment', ENT_QUOTES, 'UTF-8');
$ref = htmlspecialchars($ref ?? '', ENT_QUOTES, 'UTF-8');
$invoiceUrl = htmlspecialchars($invoiceUrl, ENT_QUOTES, 'UTF-8');
$hostingUrl = htmlspecialchars($hostingUrl, ENT_QUOTES, 'UTF-8');
$items = is_array($items ?? null) ? $items : [];
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 8px;">Payment received — thank you.</p>
<p style="margin:0 0 16px;display:inline-block;background:#ecfdf5;color:#065f46;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;padding:6px 10px;border-radius:5px;">Paid · Receipt</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px;border:1px solid #e5e7eb;border-radius:5px;font-size:13px;">
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">Invoice</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;font-weight:700;"><?= $num ?></td></tr>
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">Amount</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;font-family:ui-monospace,monospace;font-weight:700;"><?= $totalFormatted ?></td></tr>
  <?php if ($paidAt !== ''): ?><tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">Paid at</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;"><?= $paidAt ?></td></tr><?php endif; ?>
  <tr><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;color:#6b7280;">Method</td><td style="padding:10px 12px;border-bottom:1px solid #f0f0f0;"><?= $gateway ?></td></tr>
  <?php if ($ref !== ''): ?><tr><td style="padding:10px 12px;color:#6b7280;">Reference</td><td style="padding:10px 12px;font-family:ui-monospace,monospace;font-size:12px;"><?= $ref ?></td></tr><?php endif; ?>
</table>
<?php if ($items !== []): ?>
<p style="margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#9ca3af;">Items</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;font-size:13px;">
  <?php foreach ($items as $line): ?>
  <tr>
    <td style="padding:6px 0;color:#374151;"><?= htmlspecialchars((string) ($line['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
    <td align="right" style="padding:6px 0;font-family:ui-monospace,monospace;"><?= htmlspecialchars($currency . ' ' . number_format((float) ($line['line_total'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<p style="margin:0 0 14px;">Your services are activating. Check Hosting and Domains in your panel for DNS and setup.</p>
<p style="margin:0;">
  <a href="<?= $hostingUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;margin-right:8px;">Open Hosting</a>
  <a href="<?= $invoiceUrl ?>" style="display:inline-block;color:#68714f;font-weight:700;font-size:12px;text-decoration:underline;">View invoice</a>
</p>
