<?php
/**
 * App project helpers (Railway-style runtime workspace).
 * Does not change account chrome — only data for project.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/services.php';

/** @return list<string> */
function ab_project_stacks(): array
{
    return ['php', 'wordpress', 'nodejs', 'python', 'golang'];
}

function ab_project_stack_label(string $stack): string
{
    return match ($stack) {
        'php' => 'PHP',
        'wordpress' => 'WordPress',
        'nodejs' => 'Node.js',
        'python' => 'Python',
        'golang' => 'Go',
        default => strtoupper($stack),
    };
}

function ab_project_is_app_stack(string $stack): bool
{
    return in_array($stack, ['nodejs', 'python', 'golang'], true);
}

/**
 * @return array<string,mixed>|null
 */
function ab_project_get(int $serviceId, int $customerId): ?array
{
    ab_services_ensure_tables();
    try {
        $st = ab_db()->prepare(
            "SELECT * FROM customer_services
             WHERE id = ? AND customer_id = ? AND service_type IN ('hosting','vps')
             LIMIT 1"
        );
        $st->execute([$serviceId, $customerId]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $meta = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $meta = [];
        }
        $stack = strtolower((string) ($meta['stack'] ?? 'php'));
        if (!in_array($stack, ab_project_stacks(), true)) {
            $stack = 'php';
        }
        $row['meta'] = $meta;
        $row['stack'] = $stack;
        $row['stack_label'] = ab_project_stack_label($stack);
        $row['is_app_stack'] = ab_project_is_app_stack($stack);
        $row['display_name'] = (string) ($meta['project_name'] ?? $row['label'] ?? 'Project');
        $row['domain'] = (string) ($row['domain_name'] ?? $meta['domain'] ?? $meta['custom_domain'] ?? '');
        $row['path'] = (string) ($meta['path'] ?? '');
        return $row;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Set runtime stack + optional project name on a service.
 */
function ab_project_set_stack(int $serviceId, int $customerId, string $stack, ?string $projectName = null): bool
{
    $stack = strtolower(preg_replace('/[^a-z0-9]/', '', $stack) ?? '');
    if (!in_array($stack, ab_project_stacks(), true)) {
        return false;
    }
    $proj = ab_project_get($serviceId, $customerId);
    if (!$proj) {
        return false;
    }
    $meta = $proj['meta'];
    $meta['stack'] = $stack;
    if ($projectName !== null && trim($projectName) !== '') {
        $meta['project_name'] = mb_substr(trim($projectName), 0, 80);
    }
    $meta['stack_set_at'] = date('c');
    // Sensible deploy defaults per stack (filled more in later tasks)
    $meta['runtime'] = $meta['runtime'] ?? [];
    if (!is_array($meta['runtime'])) {
        $meta['runtime'] = [];
    }
    // Unique app port per service (Node/Python/Go) — avoids collisions
    $appPort = 10000 + ($serviceId % 50000);
    if ($appPort < 1024) {
        $appPort = 3000 + ($serviceId % 1000);
    }

    $defaults = [
        'start_command' => match ($stack) {
            'nodejs' => 'npm start',
            'python' => 'python app.py',
            'golang' => './app',
            'wordpress', 'php' => '',
            default => '',
        },
        'build_command' => match ($stack) {
            'nodejs' => 'npm install',
            'python' => 'pip install -r requirements.txt',
            'golang' => 'go build -o app .',
            default => '',
        },
        'port' => match ($stack) {
            'nodejs', 'python', 'golang' => $appPort,
            default => 80,
        },
        'env' => is_array($meta['runtime']['env'] ?? null) ? $meta['runtime']['env'] : [],
    ];
    // Keep existing port/commands/env when re-saving same stack
    $meta['runtime'] = array_merge($defaults, $meta['runtime']);
    // If switching TO app stack and port still default 80/3000 shared, assign unique
    if (in_array($stack, ['nodejs', 'python', 'golang'], true)) {
        $p = (int) ($meta['runtime']['port'] ?? 0);
        if ($p < 1024 || $p === 80 || $p === 3000) {
            // only reassign if looks like a shared default and not already customized long ago
            if (empty($meta['runtime']['port_locked'])) {
                $meta['runtime']['port'] = $appPort;
            }
        }
    }

    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ? WHERE id = ? AND customer_id = ?')
            ->execute([json_encode($meta), $serviceId, $customerId]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** @return list<string> */
function ab_project_tabs(string $stack): array
{
    if (ab_project_is_app_stack($stack)) {
        return ['overview', 'files', 'deploy', 'variables', 'logs', 'terminal', 'settings'];
    }
    // PHP / WordPress — lighter project view; WP tab opens panel auto-login
    if ($stack === 'wordpress') {
        return ['overview', 'wordpress', 'files', 'deploy', 'logs', 'terminal', 'settings'];
    }
    return ['overview', 'files', 'deploy', 'logs', 'terminal', 'settings'];
}
