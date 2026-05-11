<?php
declare(strict_types=1);

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ../index.php');
        exit;
    }
}

function current_user_role(): string
{
    return $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
}

function current_user_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function is_admin(): bool
{
    return current_user_role() === 'Admin';
}

function is_doctor(): bool
{
    return current_user_role() === 'Doktor';
}

function is_receptionist(): bool
{
    return current_user_role() === 'Recepsionist';
}

function redirect_by_role(string $role): void
{
    header('Location: php/dashboard.php');
    exit;
}

function require_roles(array $roles): void
{
    require_login();

    if (!in_array(current_user_role(), $roles, true)) {
        set_flash('danger', 'Nuk keni qasje ne kete modul.');
        header('Location: dashboard.php');
        exit;
    }
}

function can_access_module(string $module): bool
{
    if (is_admin()) {
        return true;
    }

    if (is_doctor()) {
        return in_array($module, ['dashboard', 'patients', 'appointments', 'medical_records', 'prescriptions', 'lab_tests', 'xml'], true);
    }

    if (is_receptionist()) {
        return in_array($module, ['dashboard', 'patients', 'appointments', 'payments', 'xml'], true);
    }

    return false;
}
