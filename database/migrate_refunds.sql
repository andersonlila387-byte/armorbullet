USE `armorbullet_host`;

CREATE TABLE IF NOT EXISTS refunds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  invoice_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  days_total INT UNSIGNED NULL,
  days_remaining INT UNSIGNED NULL,
  deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  reason VARCHAR(255) NULL,
  method ENUM('original_payment','manual','store_credit') NOT NULL DEFAULT 'original_payment',
  status ENUM('pending','approved','rejected','processed') NOT NULL DEFAULT 'pending',
  notes TEXT NULL,
  requested_by INT UNSIGNED NULL,
  processed_by INT UNSIGNED NULL,
  processed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_rf_invoice (invoice_id),
  KEY idx_rf_customer (customer_id),
  KEY idx_rf_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
