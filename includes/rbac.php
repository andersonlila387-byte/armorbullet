<?php
/**
 * Fixed admin roles + permissions. Roles are hardcoded (not user-editable) —
 * simple to reason about; extend ROLE_PERMISSIONS to add a permission.
 */
declare(strict_types=1);

const AB_ROLES = [
    'super_admin' => 'Super Admin',
    'support' => 'Support',
    'billing' => 'Billing',
    'read_only' => 'Read-only',
];

const AB_PERMISSIONS = [
    'customers.view', 'customers.manage',
    'services.view', 'services.manage',
    'domains.view', 'domains.manage',
    'orders.view', 'orders.manage',
    'invoices.view', 'invoices.manage',
    'plans.view', 'plans.manage',
    'communication.view', 'communication.manage',
    'reports.view',
    'admins.view', 'admins.manage',
    'system.view', 'system.manage',
    'security.view', 'security.manage',
];

/** slug => list of permissions that role has */
const ROLE_PERMISSIONS = [
    'super_admin' => AB_PERMISSIONS, // everything
    'support' => [
        'customers.view', 'customers.manage',
        'services.view', 'services.manage',
        'domains.view', 'domains.manage',
        'orders.view',
        'invoices.view',
        'plans.view',
        'communication.view', 'communication.manage',
        'reports.view',
    ],
    'billing' => [
        'customers.view',
        'services.view',
        'domains.view',
        'orders.view', 'orders.manage',
        'invoices.view', 'invoices.manage',
        'plans.view', 'plans.manage',
        'reports.view',
    ],
    'read_only' => [
        'customers.view', 'services.view', 'domains.view', 'orders.view',
        'invoices.view', 'plans.view', 'communication.view', 'reports.view',
        'admins.view', 'system.view', 'security.view',
    ],
];

function ab_role_label(string $role): string
{
    return AB_ROLES[$role] ?? ucfirst($role);
}

function ab_role_permissions(string $role): array
{
    return ROLE_PERMISSIONS[$role] ?? [];
}

/** Does the currently logged-in admin have this permission? */
function ab_admin_can(string $permission): bool
{
    $role = (string) ($_SESSION['admin_role'] ?? 'super_admin');
    return in_array($permission, ab_role_permissions($role), true);
}

/** Guard a page: redirect to dashboard with a flash if the admin lacks the permission. */
function ab_require_permission(string $permission): void
{
    if (!ab_admin_can($permission)) {
        ab_flash('error', 'You do not have permission to access that.');
        header('Location: index');
        exit;
    }
}
