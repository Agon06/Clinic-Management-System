<?php
declare(strict_types=1);

require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user_role());
}

$error = '';
$selectedPortal = '';
$portalLabels = [
    'Admin' => 'Admin',
    'Doktor' => 'Doktor',
    'Recepsionist' => 'Recepsionist',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $selectedPortal = trim($_POST['portal_role'] ?? '');

    if ($selectedPortal === '' || !isset($portalLabels[$selectedPortal])) {
        $error = 'Zgjidhni fillimisht portalin ku deshironi te hyni.';
    } elseif ($username === '' || $password === '') {
        $error = 'Plotesoni username dhe password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT users.id, users.full_name, users.username, users.password, roles.role_name
             FROM users
             INNER JOIN roles ON users.role_id = roles.id
             WHERE users.username = ? AND users.is_active = 1
             LIMIT 1'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password']) && $user['role_name'] === $selectedPortal) {
            session_regenerate_id(true);
            $_SESSION['role'] = $user['role_name'];
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'role' => $user['role_name'],
            ];

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
            $action = 'Login success';
            $logStmt = $conn->prepare('INSERT INTO login_logs (user_id, action, ip_address, logged_at) VALUES (?, ?, ?, NOW())');
            $logStmt->bind_param('iss', $user['id'], $action, $ipAddress);
            $logStmt->execute();
            $logStmt->close();

            redirect_by_role($user['role_name']);
        }

        if ($user && password_verify($password, $user['password']) && $user['role_name'] !== $selectedPortal) {
            $error = 'Ky perdorues nuk ka qasje ne portalin e zgjedhur.';
        } else {
            $error = 'Kredencialet nuk jane te sakta.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinicos Enterprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page enterprise-bg">
    <main class="gateway-stage <?php echo $selectedPortal !== '' ? 'is-login-active' : ''; ?>" data-gateway-stage>
        <div class="gateway-orb gateway-orb-one" aria-hidden="true"></div>
        <div class="gateway-orb gateway-orb-two" aria-hidden="true"></div>

        <section class="glass-auth-card">
            <div class="gateway-badge">
                <span class="status-dot"></span>
                <span>Always Secure</span>
            </div>

            <header class="glass-auth-header">
                <span class="brand-kicker">Clinicos Enterprise</span>
                <h1>CLINICOS ENTERPRISE</h1>
                <p data-selector-title>
                    <?php echo $selectedPortal !== '' ? 'Vazhdoni hyrjen ne portalin e zgjedhur me kredencialet tuaja.' : 'Zgjidh portalin dhe vazhdo me nje hyrje te dedikuar sipas rolit ne ordinancen moderne.'; ?>
                </p>
            </header>

            <div class="gateway-panels">
                <div class="portal-selector <?php echo $selectedPortal !== '' ? 'is-hidden' : ''; ?>" data-portal-selector>
                    <div class="portal-grid">
                        <button type="button" class="portal-card admin-portal" data-portal-choice data-role="Admin" data-label="Admin">
                            <span class="portal-icon"><i class="fa-solid fa-user-shield"></i></span>
                            <strong>Admin</strong>
                            <span>Financa, staf dhe raportim i plote.</span>
                        </button>
                        <button type="button" class="portal-card doctor-portal" data-portal-choice data-role="Doktor" data-label="Doktor">
                            <span class="portal-icon"><i class="fa-solid fa-user-doctor"></i></span>
                            <strong>Doktor</strong>
                            <span>Paciente, termine, receta dhe analiza.</span>
                        </button>
                        <button type="button" class="portal-card reception-portal" data-portal-choice data-role="Recepsionist" data-label="Recepsionist">
                            <span class="portal-icon"><i class="fa-solid fa-bell-concierge"></i></span>
                            <strong>Recepsionist</strong>
                            <span>Regjistrime, termine dhe pagesa ditore.</span>
                        </button>
                    </div>
                </div>

                <div class="portal-login <?php echo $selectedPortal !== '' ? 'is-visible' : ''; ?>" data-portal-login>
                    <button type="button" class="back-link" data-back-to-portals>
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Kthehu mbrapa</span>
                    </button>

                    <div class="portal-login-intro">
                        <span class="eyebrow">Secure Role Login</span>
                        <h2 data-portal-title><?php echo $selectedPortal !== '' ? escape($portalLabels[$selectedPortal]) : 'Admin'; ?></h2>
                        <p data-portal-message>
                            <?php echo $selectedPortal !== '' ? 'Miresevini ne hyrjen per ' . escape($portalLabels[$selectedPortal]) . '. Ju lutem identifikohuni per te vazhduar.' : 'Miresevini ne hyrjen per Admin. Ju lutem identifikohuni per te vazhduar.'; ?>
                        </p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?php echo escape($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" class="card-form portal-form" data-validate="login" data-portal-form>
                        <input type="hidden" name="portal_role" value="<?php echo escape($selectedPortal); ?>" data-portal-role-input>

                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Shkruaj username" required>

                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Shkruaj password" required>
                            <button type="button" class="password-toggle" data-password-toggle aria-label="Shfaq ose fshih password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Kycu ne portal</button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <script src="js/script.js"></script>
</body>
</html>
