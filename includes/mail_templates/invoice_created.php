<?php
/**
 * @var string $name
 * @var string $invoiceNumber
 * @var string $totalFormatted
 * @var string $currency
 * @var string $invoiceUrl
 * @var list<array{description?:string,line_total?:float|string}> $items
 * @var string $dueDate
 */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$num = htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8');
$totalFormatted = htmlspecialchars($totalFormatted, ENT_QUOTES, 'UTF-8');
$currency = htmlspecialchars($currency, ENT_QUOTES, 'UTF-8');
$invoiceUrl = htmlspecialchars($invoiceUrl, ENT_QUOTES, 'UTF-8');
$dueDate = htmlspecialchars($dueDate ?? '', ENT_QUOTES, 'UTF-8');
$items = is_array($items ?? null) ? $items : [];
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">Your invoice <strong><?= $num ?></strong> is ready to pay.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px;border:1px solid #e5e7eb;border-radius:5px;overflow:hidden;font-size:13px;">
  <tr style="background:#f9fafb;">
    <th align="left" style="padding:10px 12px;font-size:10px;text-transform:uppercase;letter-spacing:0.08em;color:#9ca3af;">Description</th>
    <th align="right" style="padding:10px 12px;font-size:10px;text-transform:uppercase;letter-spacing:0.08em;color:#9ca3af;">Amount</th>
  </tr>
  <?php foreach ($items as $line): ?>
  <tr>
    <td style="padding:10px 12px;border-top:1px solid #f0f0f0;color:#374151;"><?= htmlspecialchars((string) ($line['description'] ?? 'Item'), ENT_QUOTES, 'UTF-8') ?></td>
    <td align="right" style="padding:10px 12px;border-top:1px solid #f0f0f0;font-family:ui-monospace,monospace;font-weight:600;"><?= htmlspecialchars($currency . ' ' . number_format((float) ($line['line_total'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?></td>
  </tr>
  <?php endforeach; ?>
  <tr>
    <td style="padding:12px;border-top:2px solid #e5e7eb;font-weight:700;">Total due</td>
    <td align="right" style="padding:12px;border-top:2px solid #e5e7eb;font-family:ui-monospace,monospace;font-weight:800;font-size:15px;"><?= $totalFormatted ?></td>
  </tr>
</table>
<?php if ($dueDate !== ''): ?>
<p style="margin:0 0 16px;font-size:13px;color:#6b7280;">Due date: <strong><?= $dueDate ?></strong></p>
<?php endif; ?>
<p style="margin:0 0 12px;">
  <a href="<?= $invoiceUrl ?>" style="display:inline-block;background:#0B0C0A;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:0.04em;text-transform:uppercase;padding:14px 22px;border-radius:5px;">View &amp; pay invoice</a>
</p>
<p style="margin:0;font-size:12px;color:#9ca3af;">Pay by card, crypto, or bank transfer from your account panel.</p>
