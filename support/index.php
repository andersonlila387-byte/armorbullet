<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
header('Location: ' . (ab_admin_logged_in() ? 'app-home' : 'login'));
exit;
