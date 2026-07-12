<?php
/**
 * Customer invoices (cart checkout → open invoice).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notifications.php';

function ab_invoice_ensure_tables(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo = ab_db();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS invoices (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              customer_id INT UNSIGNED NOT NULL,
              invoice_number VARCHAR(32) NOT NULL UNIQUE,
              status ENUM('draft','open','paid','void','overdue') NOT NULL DEFAULT 'open',
              currency CHAR(3) NOT NULL DEFAULT 'USD',
              subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
              tax DECIMAL(12,2) NOT NULL DEFAULT 0,
              total DECIMAL(12,2) NOT NULL DEFAULT 0,
              notes TEXT NULL,
              due_at DATETIME NULL,
              paid_at DATETIME NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              KEY idx_inv_customer (customer_id),
              KEY idx_inv_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS invoice_items (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              invoice_id INT UNSIGNED NOT NULL,
              item_type VARCHAR(40) NOT NULL DEFAULT 'other',
              description VARCHAR(255) NOT NULL,
              qty DECIMAL(10,2) NOT NULL DEFAULT 1,
              unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
              line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
              meta_json TEXT NULL,
              sort_order INT NOT NULL DEFAULT 0,
              KEY idx_ii_invoice (invoice_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        error_log('ab_invoice_ensure_tables: ' . $e->getMessage());
    }
}

function ab_invoice_next_number(): string
{
    ab_invoice_ensure_tables();
    $year = date('Y');
    try {
        $stmt = ab_db()->query(
            "SELECT invoice_number FROM invoices
             WHERE invoice_number LIKE " . ab_db()->quote('INV-' . $year . '-%') . "
             ORDER BY id DESC LIMIT 1"
        );
        $last = $stmt ? (string) $stmt->fetchColumn() : '';
        $seq = 1;
        if (preg_match('/INV-\d{4}-(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }
        return sprintf('INV-%s-%04d', $year, $seq);
    } catch (Throwable $e) {
        return 'INV-' . $year . '-' . strtoupper(bin2hex(random_bytes(2)));
    }
}

/**
 * @param list<array{type?:string,label?:string,price?:float|int,key?:string,meta?:array}> $items
 * @return array<string,mixed>|null invoice row with items
 */
function ab_invoice_create_from_items(
    int $customerId,
    array $items,
    string $currency = 'USD',
    string $notes = '',
    string $status = 'open'
): ?array {
    ab_invoice_ensure_tables();
    if ($customerId < 1 || $items === []) {
        return null;
    }

    $lines = [];
    $subtotal = 0.0;
    $i = 0;
    foreach ($items as $it) {
        $price = round((float) ($it['price'] ?? 0), 2);
        $label = trim((string) ($it['label'] ?? $it['key'] ?? 'Item'));
        if ($label === '') {
            $label = 'Item';
        }
        $type = (string) ($it['type'] ?? 'other');
        $qty = 1.0;
        $lineTotal = round($price * $qty, 2);
        $subtotal += $lineTotal;
        $lines[] = [
            'item_type' => $type,
            'description' => mb_substr($label, 0, 255),
            'qty' => $qty,
            'unit_price' => $price,
            'line_total' => $lineTotal,
            'meta_json' => !empty($it['meta']) ? json_encode($it['meta']) : null,
            'sort_order' => $i++,
        ];
    }
    $tax = 0.0;
    $total = round($subtotal + $tax, 2);
    $number = ab_invoice_next_number();
    $due = date('Y-m-d H:i:s', strtotime('+7 days'));

    try {
        $pdo = ab_db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO invoices (customer_id, invoice_number, status, currency, subtotal, tax, total, notes, due_at)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $customerId,
            $number,
            $status,
            strtoupper(substr($currency, 0, 3)),
            $subtotal,
            $tax,
            $total,
            $notes !== '' ? $notes : null,
            $due,
        ]);
        $invoiceId = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare(
            'INSERT INTO invoice_items (invoice_id, item_type, description, qty, unit_price, line_total, meta_json, sort_order)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        foreach ($lines as $line) {
            $ins->execute([
                $invoiceId,
                $line['item_type'],
                $line['description'],
                $line['qty'],
                $line['unit_price'],
                $line['line_total'],
                $line['meta_json'],
                $line['sort_order'],
            ]);
        }
        $pdo->commit();

        ab_notify(
            $customerId,
            'Invoice ' . $number . ' created',
            'A new invoice for ' . number_format($total, 2) . ' ' . strtoupper($currency) . ' is ready. Due ' . date('M j, Y', strtotime($due)) . '.',
            'invoice',
            'invoice?id=' . $invoiceId
        );

        $created = ab_invoice_get($invoiceId, $customerId);
        try {
            require_once __DIR__ . '/mail.php';
            $st = ab_db()->prepare('SELECT id, name, email FROM customers WHERE id = ? LIMIT 1');
            $st->execute([$customerId]);
            $cust = $st->fetch();
            if ($cust && $created) {
                ab_mail_invoice_created($cust, $created);
            }
        } catch (Throwable $e) {
            error_log('invoice email: ' . $e->getMessage());
        }

        return $created;
    } catch (Throwable $e) {
        if (ab_db()->inTransaction()) {
            ab_db()->rollBack();
        }
        error_log('ab_invoice_create_from_items: ' . $e->getMessage());
        return null;
    }
}

/**
 * @return array<string,mixed>|null
 */
function ab_invoice_get(int $id, ?int $customerId = null): ?array
{
    ab_invoice_ensure_tables();
    try {
        if ($customerId !== null) {
            $stmt = ab_db()->prepare('SELECT * FROM invoices WHERE id = ? AND customer_id = ? LIMIT 1');
            $stmt->execute([$id, $customerId]);
        } else {
            $stmt = ab_db()->prepare('SELECT * FROM invoices WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
        }
        $inv = $stmt->fetch();
        if (!$inv) {
            return null;
        }
        $items = ab_db()->prepare(
            'SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $items->execute([(int) $inv['id']]);
        $inv['items'] = $items->fetchAll() ?: [];
        return $inv;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_invoice_list(int $customerId, int $limit = 50): array
{
    ab_invoice_ensure_tables();
    $limit = max(1, min(100, $limit));
    try {
        $stmt = ab_db()->prepare(
            'SELECT id, invoice_number, status, currency, total, due_at, paid_at, created_at
             FROM invoices WHERE customer_id = ?
             ORDER BY created_at DESC, id DESC LIMIT ' . $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @param bool|null $wasFreshTransition Set by reference to true only if THIS
 *   call is the one that actually flipped the invoice to paid (based on the
 *   atomic UPDATE's own rowCount — not a separate pre-read). Callers that need
 *   to know "should I email/provision, or did someone else already handle
 *   this?" must use this instead of reading invoice status themselves before
 *   calling, since a separate pre-read is racy under concurrent webhook
 *   deliveries for the same invoice.
 */
function ab_invoice_mark_paid(
    int $id,
    int $customerId,
    ?string $gatewayCode = null,
    ?string $gatewayRef = null,
    ?bool &$wasFreshTransition = null
): bool {
    ab_invoice_ensure_tables();
    $wasFreshTransition = false;
    try {
        // Already paid?
        $cur = ab_invoice_get($id, $customerId);
        if ($cur && ($cur['status'] ?? '') === 'paid') {
            return true;
        }

        $sql = "UPDATE invoices SET status = 'paid', paid_at = NOW()";
        $params = [];
        if ($gatewayCode !== null) {
            $sql .= ', gateway_code = ?';
            $params[] = $gatewayCode;
        }
        if ($gatewayRef !== null) {
            $sql .= ', gateway_ref = ?';
            $params[] = $gatewayRef;
        }
        $sql .= " WHERE id = ? AND customer_id = ? AND status IN ('open','overdue','draft')";
        $params[] = $id;
        $params[] = $customerId;

        $stmt = ab_db()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() < 1) {
            // re-check paid
            $cur = ab_invoice_get($id, $customerId);
            return $cur && ($cur['status'] ?? '') === 'paid';
        }
        // This request's UPDATE is the one that matched — MySQL guarantees only
        // one concurrent UPDATE can win the WHERE status IN (...) race, so this
        // is a reliable "fresh transition" signal even without an explicit lock.
        $wasFreshTransition = true;
        $inv = ab_invoice_get($id, $customerId);
        if ($inv) {
            ab_notify(
                $customerId,
                'Payment received — ' . $inv['invoice_number'],
                'We marked invoice ' . $inv['invoice_number'] . ' as paid. Thank you!',
                'payment',
                'invoice?id=' . $id
            );
        }
        return true;
    } catch (Throwable $e) {
        error_log('ab_invoice_mark_paid: ' . $e->getMessage());
        return false;
    }
}

function ab_invoice_status_badge_class(string $status): string
{
    return match ($status) {
        'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
        'open' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-100',
        'overdue' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200',
        'void' => 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300',
        default => 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200',
    };
}
