<?php
/**
 * Customer services (subscriptions) + domain records + provisioning from invoices.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/namesilo.php';
require_once __DIR__ . '/aapanel.php';

function ab_services_ensure_tables(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo = ab_db();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS customer_services (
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
              KEY idx_cs_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS customer_domains (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS payment_attempts (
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
              KEY idx_pa_ref (gateway_ref)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        // invoice payment columns (ignore if exist)
        try {
            $pdo->exec('ALTER TABLE invoices ADD COLUMN gateway_code VARCHAR(40) NULL');
        } catch (Throwable $e) {
        }
        try {
            $pdo->exec('ALTER TABLE invoices ADD COLUMN gateway_ref VARCHAR(190) NULL');
        } catch (Throwable $e) {
        }
    } catch (Throwable $e) {
        error_log('ab_services_ensure_tables: ' . $e->getMessage());
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_services_list(int $customerId, ?string $type = null): array
{
    ab_services_ensure_tables();
    try {
        if ($type) {
            $stmt = ab_db()->prepare(
                'SELECT * FROM customer_services WHERE customer_id = ? AND service_type = ?
                 ORDER BY FIELD(status,\'active\',\'pending\',\'suspended\',\'expired\',\'cancelled\'), id DESC'
            );
            $stmt->execute([$customerId, $type]);
        } else {
            $stmt = ab_db()->prepare(
                'SELECT * FROM customer_services WHERE customer_id = ?
                 ORDER BY FIELD(status,\'active\',\'pending\',\'suspended\',\'expired\',\'cancelled\'), id DESC'
            );
            $stmt->execute([$customerId]);
        }
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_domains_list(int $customerId): array
{
    ab_services_ensure_tables();
    try {
        $stmt = ab_db()->prepare(
            'SELECT * FROM customer_domains WHERE customer_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Provision services from a paid invoice (idempotent-ish: skip if services already exist for invoice).
 */
function ab_provision_invoice(int $invoiceId, int $customerId): bool
{
    ab_services_ensure_tables();
    require_once __DIR__ . '/invoices.php';

    $inv = ab_invoice_get($invoiceId, $customerId);
    if (!$inv || ($inv['status'] ?? '') !== 'paid') {
        return false;
    }

    // Already provisioned for this invoice?
    try {
        $chk = ab_db()->prepare('SELECT id, meta_json, service_type FROM customer_services WHERE invoice_id = ?');
        $chk->execute([$invoiceId]);
        $existing = $chk->fetchAll() ?: [];
        if ($existing !== []) {
            // Re-try aaPanel for hosting rows missing aapanel success
            foreach ($existing as $ex) {
                if (($ex['service_type'] ?? '') !== 'hosting') {
                    continue;
                }
                $em = json_decode((string) ($ex['meta_json'] ?? '{}'), true);
                if (!is_array($em)) {
                    $em = [];
                }
                if (!empty($em['aapanel']) && empty($em['error'])) {
                    continue;
                }
                ab_provision_hosting_aapanel((int) $ex['id'], $customerId, $em);
            }
            return true;
        }
    } catch (Throwable $e) {
        return false;
    }

    $customer = null;
    try {
        $st = ab_db()->prepare('SELECT id, name, email, phone FROM customers WHERE id = ? LIMIT 1');
        $st->execute([$customerId]);
        $customer = $st->fetch() ?: null;
    } catch (Throwable $e) {
    }
    if (!$customer) {
        return false;
    }

    $nameParts = preg_split('/\s+/', trim((string) $customer['name']), 2) ?: ['Customer'];
    $fn = $nameParts[0] ?: 'Customer';
    $ln = $nameParts[1] ?? 'User';

    $pdo = ab_db();
    foreach ($inv['items'] as $line) {
        $type = strtolower((string) ($line['item_type'] ?? 'other'));
        $label = (string) ($line['description'] ?? 'Service');
        $amount = (float) ($line['line_total'] ?? 0);
        $meta = json_decode((string) ($line['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $meta = [];
        }

        if ($type === 'domain') {
            $domain = strtolower((string) ($meta['domain'] ?? ''));
            if ($domain === '' && preg_match('/([a-z0-9][a-z0-9\-\.]*\.[a-z]{2,})/i', $label, $m)) {
                $domain = strtolower($m[1]);
            }
            $serviceId = ab_service_insert([
                'customer_id' => $customerId,
                'service_type' => 'domain',
                'status' => 'pending',
                'label' => $domain !== '' ? $domain : $label,
                'domain_name' => $domain !== '' ? $domain : null,
                'billing_cycle' => 'onetime',
                'amount' => $amount,
                'currency' => (string) $inv['currency'],
                'invoice_id' => $invoiceId,
                'meta_json' => json_encode($meta),
                'starts_at' => date('Y-m-d H:i:s'),
                'renews_at' => date('Y-m-d H:i:s', strtotime('+1 year')),
            ]);

            $regStatus = 'pending';
            $regOrder = null;
            $regDetail = 'Queued';
            if ($domain !== '' && ab_namesilo_enabled()) {
                $reg = ab_namesilo_register($domain, [
                    'fn' => $fn,
                    'ln' => $ln,
                    'em' => (string) $customer['email'],
                    'ph' => preg_replace('/\D+/', '', (string) ($customer['phone'] ?? '')) ?: '0000000000',
                ], 1);
                if ($reg['ok']) {
                    $regStatus = 'active';
                    $regOrder = $reg['order_id'] ?? null;
                    $regDetail = 'Registered via NameSilo';
                    ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")
                        ->execute([$serviceId]);
                } else {
                    $regStatus = 'failed';
                    $regDetail = $reg['detail'] ?? 'Register failed';
                    // Still keep service pending for manual fix
                }
            } else {
                // No API key: activate locally (dev / pending registrar)
                $regStatus = ab_namesilo_enabled() ? 'pending' : 'active';
                if ($regStatus === 'active') {
                    ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")
                        ->execute([$serviceId]);
                    $regDetail = 'Activated (registrar offline — mock)';
                }
            }

            try {
                $pdo->prepare(
                    'INSERT INTO customer_domains
                    (customer_id, service_id, domain_name, status, registrar, registrar_order_id, expires_at, meta_json)
                    VALUES (?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE status = VALUES(status), service_id = VALUES(service_id),
                      registrar_order_id = VALUES(registrar_order_id), expires_at = VALUES(expires_at)'
                )->execute([
                    $customerId,
                    $serviceId,
                    $domain !== '' ? $domain : ('pending-' . $serviceId . '.invalid'),
                    $regStatus,
                    'namesilo',
                    $regOrder,
                    date('Y-m-d H:i:s', strtotime('+1 year')),
                    json_encode(['note' => $regDetail]),
                ]);
            } catch (Throwable $e) {
                error_log('domain insert: ' . $e->getMessage());
            }

            ab_notify(
                $customerId,
                'Domain ' . ($domain ?: $label) . ' — ' . $regStatus,
                $regDetail,
                'domain',
                'domains'
            );
            if ($regStatus === 'active' && $customer) {
                ab_mail_service_activated($customer, $domain ?: $label, 'domain', $domain ?: '', 'domains');
            }
            continue;
        }

        // Hosting / plan — create local service then aaPanel site + DB
        // Cycle codes: 1m/3m/6m/1y/2y (see ab_plan_cycles()); billing_cycle stays
        // a coarse monthly/yearly/onetime bucket for the ENUM column, while
        // cycle_months keeps the exact term so renewal/refund math stays accurate.
        $cycle = (string) ($meta['cycle'] ?? '1m');
        $cycleMonths = ab_plan_cycles()[$cycle] ?? (int) ($meta['months'] ?? 1);
        $isOnetime = $cycle === 'onetime' || $cycleMonths <= 0;
        $renew = $isOnetime ? null : strtotime('+' . $cycleMonths . ' months');

        // Prefer a domain from the same invoice (if customer bought domain + hosting together)
        $linkedDomain = ab_provision_find_invoice_domain($inv['items'] ?? []);
        if ($linkedDomain === '' && !empty($meta['domain'])) {
            $linkedDomain = strtolower((string) $meta['domain']);
        }

        $serviceId = ab_service_insert([
            'customer_id' => $customerId,
            'service_type' => $type === 'plan' || $type === 'hosting' ? 'hosting' : ($type === 'vps' ? 'vps' : 'hosting'),
            'status' => 'pending',
            'label' => $label,
            'plan_id' => isset($meta['plan_id']) ? (int) $meta['plan_id'] : null,
            'plan_slug' => isset($meta['slug']) ? (string) $meta['slug'] : null,
            'domain_name' => $linkedDomain !== '' ? $linkedDomain : null,
            'billing_cycle' => $isOnetime ? 'onetime' : ($cycleMonths >= 12 ? 'yearly' : 'monthly'),
            'cycle_months' => $isOnetime ? null : $cycleMonths,
            'amount' => $amount,
            'currency' => (string) $inv['currency'],
            'invoice_id' => $invoiceId,
            'meta_json' => json_encode($meta),
            'starts_at' => date('Y-m-d H:i:s'),
            'renews_at' => $renew ? date('Y-m-d H:i:s', $renew) : null,
        ]);

        $meta['slug'] = $meta['slug'] ?? ($meta['plan_slug'] ?? null);
        $prov = ab_provision_hosting_aapanel($serviceId, $customerId, array_merge($meta, [
            'domain' => $linkedDomain,
            'label' => $label,
        ]));

        $finalLabel = $label;
        if (!empty($prov['domain'])) {
            $finalLabel = $label . ' @ ' . $prov['domain'];
            ab_db()->prepare('UPDATE customer_services SET domain_name = ?, label = ? WHERE id = ?')
                ->execute([$prov['domain'], $finalLabel, $serviceId]);
        }

        if (!empty($prov['ok'])) {
            ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")
                ->execute([$serviceId]);
            ab_notify(
                $customerId,
                'Hosting ready — ' . ($prov['domain'] ?? $label),
                'Your site was created on the server'
                . (!empty($prov['meta']['database']['name']) ? '. Database: ' . $prov['meta']['database']['name'] : '.')
                . ' Open Hosting in the panel for details.',
                'hosting',
                'hosting'
            );
            if ($customer) {
                ab_mail_service_activated(
                    $customer,
                    $prov['domain'] ?? $finalLabel,
                    'hosting',
                    (string) ($prov['domain'] ?? $linkedDomain),
                    'hosting'
                );
            }
        } else {
            // Keep active for billing even if panel API failed — staff can re-provision
            ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")
                ->execute([$serviceId]);
            $err = (string) ($prov['error'] ?? 'aaPanel provisioning failed');
            ab_notify(
                $customerId,
                'Hosting account created (server setup pending)',
                'Billing is active but server setup needs attention: ' . $err,
                'hosting',
                'hosting'
            );
            if ($customer) {
                ab_mail_service_activated($customer, $finalLabel . ' (pending server)', 'hosting', $linkedDomain, 'hosting');
            }
        }
    }

    return true;
}

/**
 * @param list<array<string,mixed>> $items
 */
function ab_provision_find_invoice_domain(array $items): string
{
    foreach ($items as $line) {
        $type = strtolower((string) ($line['item_type'] ?? ''));
        if ($type !== 'domain') {
            continue;
        }
        $meta = json_decode((string) ($line['meta_json'] ?? '{}'), true);
        if (is_array($meta) && !empty($meta['domain'])) {
            return strtolower((string) $meta['domain']);
        }
        $label = (string) ($line['description'] ?? '');
        if (preg_match('/([a-z0-9][a-z0-9\-\.]*\.[a-z]{2,})/i', $label, $m)) {
            return strtolower($m[1]);
        }
    }
    return '';
}

/**
 * Call aaPanel to create site/DB and merge into service meta_json.
 *
 * @param array<string,mixed> $meta
 * @return array{ok:bool,error?:string,domain?:string,meta:array}
 */
function ab_provision_hosting_aapanel(int $serviceId, int $customerId, array $meta): array
{
    $result = ab_aapanel_provision_hosting([
        'customer_id' => $customerId,
        'service_id' => $serviceId,
        'domain' => (string) ($meta['domain'] ?? ''),
        'label' => (string) ($meta['label'] ?? ''),
        'plan_slug' => (string) ($meta['slug'] ?? $meta['plan_slug'] ?? ''),
        'slug' => (string) ($meta['slug'] ?? $meta['plan_slug'] ?? ''),
    ]);

    $merged = array_merge($meta, $result['meta'] ?? []);
    if (!empty($result['domain'])) {
        $merged['domain'] = $result['domain'];
    }

    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ?, domain_name = COALESCE(?, domain_name) WHERE id = ? AND customer_id = ?')
            ->execute([
                json_encode($merged),
                $result['domain'] ?? null,
                $serviceId,
                $customerId,
            ]);
    } catch (Throwable $e) {
        error_log('ab_provision_hosting_aapanel save: ' . $e->getMessage());
    }

    return [
        'ok' => !empty($result['ok']),
        'error' => $result['error'] ?? null,
        'domain' => $result['domain'] ?? ($merged['domain'] ?? null),
        'meta' => $merged,
    ];
}

/**
 * @param array<string,mixed> $row
 */
function ab_service_insert(array $row): int
{
    ab_services_ensure_tables();
    $stmt = ab_db()->prepare(
        'INSERT INTO customer_services
        (customer_id, service_type, status, label, plan_id, plan_slug, domain_name,
         billing_cycle, cycle_months, amount, currency, invoice_id, meta_json, starts_at, renews_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        (int) $row['customer_id'],
        (string) $row['service_type'],
        (string) ($row['status'] ?? 'pending'),
        (string) $row['label'],
        $row['plan_id'] ?? null,
        $row['plan_slug'] ?? null,
        $row['domain_name'] ?? null,
        (string) ($row['billing_cycle'] ?? 'monthly'),
        $row['cycle_months'] ?? null,
        (float) ($row['amount'] ?? 0),
        (string) ($row['currency'] ?? 'USD'),
        $row['invoice_id'] ?? null,
        $row['meta_json'] ?? null,
        $row['starts_at'] ?? null,
        $row['renews_at'] ?? null,
    ]);
    return (int) ab_db()->lastInsertId();
}

function ab_service_cancel(int $serviceId, int $customerId): bool
{
    ab_services_ensure_tables();
    try {
        $stmt = ab_db()->prepare(
            "UPDATE customer_services SET status = 'cancelled', cancelled_at = NOW()
             WHERE id = ? AND customer_id = ? AND status IN ('active','pending','suspended')"
        );
        $stmt->execute([$serviceId, $customerId]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function ab_service_status_badge(string $status): string
{
    return match ($status) {
        'active' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
        'pending' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-100',
        'suspended' => 'bg-orange-100 text-orange-900 dark:bg-orange-900/40 dark:text-orange-100',
        'cancelled', 'expired' => 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300',
        default => 'bg-neutral-100 text-neutral-700 dark:bg-dark dark:text-neutral-300',
    };
}
