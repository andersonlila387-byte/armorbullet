<?php
/** @var string $name @var string $introHtml @var string $ctaUrl @var string $ctaLabel */
$first = htmlspecialchars(explode(' ', trim($name ?? 'there'))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$introHtml = $introHtml ?? '<p>Update from Armorbullet Host.</p>';
$ctaUrl = htmlspecialchars($ctaUrl ?? '', ENT_QUOTES, 'UTF-8');
$ctaLabel = htmlspecialchars($ctaLabel ?? 'Open panel', ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<?= $introHtml ?>
<?php if ($ctaUrl !== ''): ?>
<p style="margin:20px 0 0;">
  <a href="<?= $ctaUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;"><?= $ctaLabel ?></a>
</p>
<?php endif; ?>
