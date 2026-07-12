<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';

ab_session_start();
ab_customer_logout();
ab_flash('success', 'You have been signed out.');
header('Location: login');
exit;
