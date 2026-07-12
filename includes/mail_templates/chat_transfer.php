<?php
/** @var string $agentName @var string $customerName @var string $customerEmail @var string $conversationUrl */
$first = htmlspecialchars(explode(' ', trim($agentName))[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$customerName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
$customerEmail = htmlspecialchars($customerEmail, ENT_QUOTES, 'UTF-8');
$conversationUrl = htmlspecialchars($conversationUrl, ENT_QUOTES, 'UTF-8');
?>
<p style="margin:0 0 14px;">Hi <?= $first ?>,</p>
<p style="margin:0 0 14px;">A conversation was transferred to you.</p>
<p style="margin:0 0 4px;font-size:15px;font-weight:800;color:#0B0C0A;"><?= $customerName ?></p>
<p style="margin:0 0 16px;font-size:13px;color:#6b7280;"><?= $customerEmail ?></p>
<p style="margin:16px 0 0;">
  <a href="<?= $conversationUrl ?>" style="display:inline-block;background:#0B0C0A;color:#fff;text-decoration:none;font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;padding:12px 18px;border-radius:5px;">Open conversation</a>
</p>
