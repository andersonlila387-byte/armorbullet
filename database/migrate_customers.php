<?php
/**
 * Run once: php database/migrate_customers.php
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

$pdo = ab_db();

$statements = [
    "CREATE TABLE IF NOT EXISTS customers (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      phone VARCHAR(40) NULL,
      email_verified_at DATETIME NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      last_login_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_customers_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS password_resets (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      email VARCHAR(190) NOT NULL,
      token_hash CHAR(64) NOT NULL,
      expires_at DATETIME NOT NULL,
      used_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_pr_email (email),
      KEY idx_pr_token (token_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($statements as $sql) {
    $pdo->exec($sql);
    echo "OK: " . substr(preg_replace('/\s+/', ' ', $sql), 0, 60) . "...\n";
}

// Optional customer_id on orders
try {
    $cols = $pdo->query("SHOW COLUMNS FROM orders LIKE 'customer_id'")->fetchAll();
    if (!$cols) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN customer_id INT UNSIGNED NULL AFTER id, ADD KEY idx_orders_customer (customer_id)');
        echo "OK: orders.customer_id added\n";
    } else {
        echo "SKIP: orders.customer_id exists\n";
    }
} catch (Throwable $e) {
    echo "WARN orders.customer_id: " . $e->getMessage() . "\n";
}

echo "Migration complete.\n";
