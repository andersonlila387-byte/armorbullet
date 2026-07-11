<?php
/**
 * Shared HTML email shell — Olive / dark brand.
 *
 * @var string $title
 * @var string $preheader
 * @var string $bodyHtml
 * @var string $appName
 * @var string $appUrl
 * @var string $year
 * @var string $supportEmail
 */
$title = $title ?? 'Armorbullet Host';
$preheader = $preheader ?? '';
$bodyHtml = $bodyHtml ?? '';
$appName = $appName ?? 'Armorbullet Host';
$appUrl = $appUrl ?? 'https://armorbullet.host';
$year = $year ?? date('Y');
$supportEmail = $supportEmail ?? 'support@armorbullet.host';

$esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $esc($title) ?></title>
<!--[if mso]><style>table,td{font-family:Arial,sans-serif!important}</style><![endif]-->
</head>
<body style="margin:0;padding:0;background:#F4F5F7;font-family:'Segoe UI',system-ui,-apple-system,sans-serif;color:#1a1a1a;">
<?php if ($preheader !== ''): ?>
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;"><?= $esc($preheader) ?>&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;</div>
<?php endif; ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F5F7;padding:28px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border:1px solid #e5e7eb;border-radius:5px;overflow:hidden;">
        <tr>
          <td style="background:#0B0C0A;padding:20px 28px;">
            <p style="margin:0;font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:#abb295;font-weight:700;"><?= $esc($appName) ?></p>
            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;color:#ffffff;font-weight:800;"><?= $esc($title) ?></h1>
          </td>
        </tr>
        <tr>
          <td style="padding:28px;font-size:15px;line-height:1.6;color:#374151;">
            <?= $bodyHtml ?>
          </td>
        </tr>
        <tr>
          <td style="padding:16px 28px 24px;border-top:1px solid #f0f0f0;background:#fafafa;">
            <p style="margin:0 0 6px;font-size:12px;color:#9ca3af;">Need help? <a href="mailto:<?= $esc($supportEmail) ?>" style="color:#68714f;font-weight:600;"><?= $esc($supportEmail) ?></a></p>
            <p style="margin:0;font-size:11px;color:#b0b0b0;">© <?= $esc($year) ?> <?= $esc($appName) ?> · <a href="<?= $esc($appUrl) ?>" style="color:#9ca3af;"><?= $esc($appUrl) ?></a></p>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
