<?php
/** @var string $name @var string $label @var string $type @var string $manageUrl @var string $domain @var string $extraHtml */
$first = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
$type = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');
$manageUrl = htmlspecialchars($manageUrl, ENT_QUOTES, 'UTF-8');
$domain = htmlspecialchars($domain ?? '', ENT_QUOTES, 'UTF-8');
$extraHtml = $extraHtml ?? '';
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">Your <strong><?= $type ?></strong> service is now active.</p>
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#0B0C0A;"><?= $label ?></p>
<?php if ($domain !== ''): ?>
<p style="margin:0 0 16px;font-family:ui-monospace,monospace;font-size:13px;color:#4b5563;"><?= $domain ?></p>
<?php endif; ?>
<?= $extraHtml ?>
<p style="margin:16px 0 0;">
  <a href="<?= $manageUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Manage service</a>
</p>
