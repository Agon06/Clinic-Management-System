<?php
declare(strict_types=1);

session_start();

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'klinika_db';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    die('Lidhja me databazen deshtoi: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

function escape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function status_badge_class(string $status): string
{
    $normalized = strtolower(trim($status));

    if (in_array($normalized, ['paid', 'completed', 'confirmed', 'perfunduar', 'paguara'], true)) {
        return 'badge-success';
    }

    if (in_array($normalized, ['unpaid', 'cancelled', 'anuluar', 'borxh'], true)) {
        return 'badge-danger';
    }

    return 'badge-warning';
}

function translate_status(string $status): string
{
    return match (strtolower(trim($status))) {
        'scheduled' => 'I planifikuar',
        'confirmed' => 'I konfirmuar',
        'completed' => 'I perfunduar',
        'cancelled' => 'I anuluar',
        'paid' => 'E paguar',
        'unpaid' => 'E papaguar',
        'pending' => 'Ne pritje',
        'delivered' => 'E dorezuar',
        default => $status,
    };
}

function status_icon_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'scheduled', 'pending' => 'fa-regular fa-clock',
        'confirmed', 'completed', 'paid', 'delivered' => 'fa-solid fa-circle-check',
        'cancelled', 'unpaid' => 'fa-solid fa-circle-xmark',
        default => 'fa-solid fa-circle-info',
    };
}

function format_money(float $amount): string
{
    return number_format($amount, 2) . ' EUR';
}
