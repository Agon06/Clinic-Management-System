<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login();

$flash = get_flash();
$currentFile = basename($_SERVER['PHP_SELF']);
$navItems = [
    ['module' => 'dashboard', 'href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'fa-solid fa-chart-line'],
    ['module' => 'patients', 'href' => 'patients.php', 'label' => 'Pacientet', 'icon' => 'fa-solid fa-hospital-user'],
    ['module' => 'appointments', 'href' => 'appointments.php', 'label' => 'Terminet', 'icon' => 'fa-solid fa-calendar-check'],
    ['module' => 'medical_records', 'href' => 'medical_records.php', 'label' => 'Kartela Mjekesore', 'icon' => 'fa-solid fa-notes-medical'],
    ['module' => 'prescriptions', 'href' => 'prescriptions.php', 'label' => 'Recetat', 'icon' => 'fa-solid fa-prescription-bottle-medical'],
    ['module' => 'lab_tests', 'href' => 'lab_tests.php', 'label' => 'Analizat', 'icon' => 'fa-solid fa-flask-vial'],
    ['module' => 'payments', 'href' => 'payments.php', 'label' => 'Pagesat', 'icon' => 'fa-solid fa-wallet'],
    ['module' => 'staff', 'href' => 'staff.php', 'label' => 'Stafi', 'icon' => 'fa-solid fa-user-shield'],
    ['module' => 'xml', 'href' => 'xml_service.php', 'label' => 'XML Service', 'icon' => 'fa-solid fa-code-branch'],
];

$fullName = $_SESSION['user']['full_name'] ?? '';
$username = $_SESSION['user']['username'] ?? '';
$roleName = current_user_role();
$initials = '';
foreach (preg_split('/\s+/', trim($fullName)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$roleIcon = match ($roleName) {
    'Admin' => 'fa-solid fa-user-shield',
    'Doktor' => 'fa-solid fa-user-doctor',
    'Recepsionist' => 'fa-solid fa-bell-concierge',
    default => 'fa-solid fa-user',
};
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($pageTitle ?? 'ClinicOS'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="enterprise-bg <?php echo escape($bodyClass ?? ''); ?>">
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand-panel">
                <div class="brand-mark"><i class="fa-solid fa-heart-pulse"></i></div>
                <div>
                    <h2>ClinicOS</h2>
                    <p><?php echo escape(current_user_role()); ?></p>
                </div>
            </div>

            <nav class="nav-links">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!can_access_module($item['module'])) { continue; } ?>
                    <a href="<?php echo escape($item['href']); ?>" class="<?php echo $currentFile === $item['href'] ? 'active' : ''; ?>">
                        <i class="<?php echo escape($item['icon']); ?>"></i>
                        <span><?php echo escape($item['label']); ?></span>
                    </a>
                <?php endforeach; ?>
                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Dil</span>
                </a>
            </nav>
        </aside>

        <main class="content">
            <div class="topbar">
                <div>
                    <span class="eyebrow">Enterprise Dashboard</span>
                    <h1><?php echo escape($pageTitle ?? 'ClinicOS'); ?></h1>
                </div>
                <div class="user-chip">
                    <div class="user-avatar"><?php echo escape($initials !== '' ? $initials : 'CL'); ?></div>
                    <div class="user-meta">
                        <div class="user-role-badge">
                            <i class="<?php echo escape($roleIcon); ?>"></i>
                            <span><?php echo escape($roleName); ?></span>
                        </div>
                        <strong><?php echo escape($fullName); ?></strong>
                        <span>@<?php echo escape($username); ?></span>
                    </div>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?php echo escape($flash['type']); ?>"><?php echo escape($flash['message']); ?></div>
            <?php endif; ?>
