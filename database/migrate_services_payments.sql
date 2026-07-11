USE `armorbullet_host`;

CREATE TABLE IF NOT EXISTS customer_services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  service_type ENUM('hosting','domain','vps','email','addon') NOT NULL DEFAULT 'hosting',
  status ENUM('pending','active','suspended','cancelled','expired') NOT NULL DEFAULT 'pending',
  label VARCHAR(190) NOT NULL,
  plan_id INT UNSIGNED NULL,
  plan_slug VARCHAR(60) NULL,
  domain_name VARCHAR(190) NULL,
  billing_cycle ENUM('monthly','yearly','onetime') NOT NULL DEFAULT 'monthly',
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  invoice_id INT UNSIGNED NULL,
  meta_json TEXT NULL,
  starts_at DATETIME NULL,
  renews_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_cs_customer (customer_id),
  KEY idx_cs_status (status),
  KEY idx_cs_type (service_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_domains (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  domain_name VARCHAR(190) NOT NULL,
  status ENUM('pending','active','transferring','expired','failed') NOT NULL DEFAULT 'pending',
  registrar VARCHAR(40) NOT NULL DEFAULT 'namesilo',
  registrar_order_id VARCHAR(80) NULL,
  expires_at DATETIME NULL,
  auto_renew TINYINT(1) NOT NULL DEFAULT 1,
  nameservers_json TEXT NULL,
  meta_json TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_domain_name (domain_name),
  KEY idx_cd_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  gateway_code VARCHAR(40) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status ENUM('pending','processing','success','failed','cancelled') NOT NULL DEFAULT 'pending',
  gateway_ref VARCHAR(190) NULL,
  checkout_url VARCHAR(500) NULL,
  meta_json TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_pa_invoice (invoice_id),
  KEY idx_pa_customer (customer_id),
  KEY idx_pa_ref (gateway_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional columns on invoices for payment tracking
ALTER TABLE invoices
  ADD COLUMN IF NOT EXISTS gateway_code VARCHAR(40) NULL AFTER notes,
  ADD COLUMN IF NOT EXISTS gateway_ref VARCHAR(190) NULL AFTER gateway_code;
