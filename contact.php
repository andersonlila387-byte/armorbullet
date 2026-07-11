<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/site_helpers.php';
require_once __DIR__ . '/includes/ab_alert.php';
require_once __DIR__ . '/includes/ab_theme.php';
require_once __DIR__ . '/includes/fonts.php';

$GLOBALS['ab_current_page'] = 'contact';
$sent = false;
$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim((string) ($_POST['name'] ?? ''));
    $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $old['message'] = trim((string) ($_POST['message'] ?? ''));

    if ($old['name'] === '' || mb_strlen($old['name']) < 2) {
        $errors[] = 'Please enter your name.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if ($old['subject'] === '') {
        $errors[] = 'Please enter a subject.';
    }
    if ($old['message'] === '' || mb_strlen($old['message']) < 10) {
        $errors[] = 'Message should be at least 10 characters.';
    }

    if (!$errors) {
        // Log contact for ops (swap for mailer later)
        error_log(sprintf(
            '[contact] %s <%s> — %s — %s',
            $old['name'],
            $old['email'],
            $old['subject'],
            str_replace(["\r", "\n"], ' ', $old['message'])
        ));
        $sent = true;
        $old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Contact — Armorbullet Host</title>
    <meta name="description" content="Contact Armorbullet Host support, sales, or legal.">
    <link rel="icon" href="logo/favicon.png" type="image/png">
    <?php require __DIR__ . '/includes/site_styles.php'; ?>
</head>
<body class="shell-lock bg-neutral-100 dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans w-full flex flex-col theme-transition min-h-screen">
<?php require __DIR__ . '/includes/site_header.php'; ?>
        <main class="flex-1">
            <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-10 sm:py-14">
                <nav aria-label="Breadcrumb" class="mb-6 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                    <a href="<?= htmlspecialchars(ab_page(''), ENT_QUOTES, 'UTF-8') ?>" class="text-olive-600 dark:text-olive-400 hover:underline">Home</a>
                    <span class="mx-1.5 text-neutral-400">/</span>
                    <span class="text-neutral-800 dark:text-neutral-200">Contact</span>
                </nav>

                <div class="max-w-2xl mb-10">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-olive-600 dark:text-olive-400 mb-2">Contact</p>
                    <h1 class="font-fancy font-light text-3xl sm:text-4xl lg:text-5xl text-neutral-900 dark:text-white tracking-tight">We’re here to help</h1>
                    <p class="mt-4 text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">Sales, support, abuse, and legal. Prefer email? Reach us directly below.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
                    <div class="space-y-3">
                        <?php
                        $channels = [
                            ['Support', 'support@armorbullet.host', 'Account & technical help'],
                            ['Sales', 'sales@armorbullet.host', 'Plans & enterprise'],
                            ['Abuse', 'abuse@armorbullet.host', 'Spam, malware, phishing'],
                            ['Legal / Privacy', 'legal@armorbullet.host', 'Contracts & data requests'],
                            ['Security', 'security@armorbullet.host', 'Vulnerability reports'],
                        ];
                        foreach ($channels as $ch):
                        ?>
                        <div class="border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-4">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400"><?= htmlspecialchars($ch[0], ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="mailto:<?= htmlspecialchars($ch[1], ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline text-sm"><?= htmlspecialchars($ch[1], ENT_QUOTES, 'UTF-8') ?></a>
                            <p class="text-xs text-neutral-500 mt-1"><?= htmlspecialchars($ch[2], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="lg:col-span-2 border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-5 sm:p-8">
                        <?php if ($sent): ?>
                        <?php ab_alert_boot('success', 'Thanks — your message was received. We will reply to your email shortly.', 'Message sent'); ?>
                        <p class="text-sm text-neutral-600 dark:text-neutral-300">Thanks for reaching out. Check your inbox for our reply.</p>
                        <?php else: ?>
                        <?php ab_alert_errors($errors, 'Could not send'); ?>
                        <form method="post" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-1.5">Name</label>
                                    <input name="name" required value="<?= htmlspecialchars($old['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-full bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-500">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-1.5">Email</label>
                                    <input type="email" name="email" required value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-full bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-1.5">Subject</label>
                                <input name="subject" required value="<?= htmlspecialchars($old['subject'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-1.5">Message</label>
                                <textarea name="message" required rows="6"
                                    class="w-full bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-500"><?= htmlspecialchars($old['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <button type="submit" class="bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-6 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">
                                Send message
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php require __DIR__ . '/includes/site_footer.php'; ?>
        </main>
<?php require __DIR__ . '/includes/site_scripts.php'; ?>
</body>
</html>
