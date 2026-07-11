<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
ab_session_start();
if (ab_customer_logged_in()) {
    header('Location: ' . ab_account_url());
} else {
    header('Location: login');
}
exit;
