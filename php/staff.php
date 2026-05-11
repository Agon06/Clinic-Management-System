<?php
declare(strict_types=1);

$pageTitle = 'Stafi';
$bodyClass = 'staff-dashboard';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login();

$currentUsername = $_SESSION['user']['username'] ?? '';
if (!is_admin() || strtolower($currentUsername) !== 'albert') {
    set_flash('danger', 'Nuk keni autorizim per kete faqe.');
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/header.php';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id === current_user_id()) {
        set_flash('danger', 'Nuk mund ta fshini llogarine tuaj aktive.');
        header('Location: staff.php');
        exit;
    }

    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    set_flash('success', 'Anetari i stafit u fshi me sukses.');
    header('Location: staff.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $isActive = (int) ($_POST['is_active'] ?? 1);

    if ($roleId === 0 || $fullName === '' || $username === '' || $email === '' || ($id === 0 && $password === '')) {
        set_flash('danger', 'Plotesoni te gjitha fushat e detyrueshme per stafin.');
        header('Location: staff.php' . ($id > 0 ? '?edit=' . $id : ''));
        exit;
    }

    try {
        if ($id > 0) {
            if ($password !== '') {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare(
                    'UPDATE users
                     SET role_id = ?, full_name = ?, username = ?, password = ?, email = ?, is_active = ?
                     WHERE id = ?'
                );
                $stmt->bind_param('issssii', $roleId, $fullName, $username, $hashedPassword, $email, $isActive, $id);
            } else {
                $stmt = $conn->prepare(
                    'UPDATE users
                     SET role_id = ?, full_name = ?, username = ?, email = ?, is_active = ?
                     WHERE id = ?'
                );
                $stmt->bind_param('isssii', $roleId, $fullName, $username, $email, $isActive, $id);
            }

            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Te dhenat e stafit u perditesuan.');
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO users (role_id, full_name, username, password, email, is_active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $stmt->bind_param('issssi', $roleId, $fullName, $username, $hashedPassword, $email, $isActive);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Anetari i ri i stafit u shtua me sukses.');
        }
    } catch (mysqli_sql_exception $exception) {
        $message = str_contains(strtolower($exception->getMessage()), 'duplicate')
            ? 'Username ose email ekziston tashme. Perdorni vlera unike.'
            : 'Ndodhi nje gabim gjate ruajtjes se stafit.';
        set_flash('danger', $message);
        header('Location: staff.php' . ($id > 0 ? '?edit=' . $id : ''));
        exit;
    }

    header('Location: staff.php');
    exit;
}

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$roles = $conn->query('SELECT id, role_name FROM roles ORDER BY role_name');
$staffSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_staff,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_staff,
        SUM(CASE WHEN role_id = 1 THEN 1 ELSE 0 END) AS admin_staff,
        SUM(CASE WHEN role_id = 2 THEN 1 ELSE 0 END) AS doctor_staff,
        SUM(CASE WHEN role_id = 3 THEN 1 ELSE 0 END) AS receptionist_staff
     FROM users"
)->fetch_assoc();
$staff = $conn->query(
    'SELECT users.id, users.role_id, users.full_name, users.username, users.email, users.is_active, users.created_at, roles.role_name
     FROM users
     INNER JOIN roles ON users.role_id = roles.id
     ORDER BY roles.role_name, users.full_name'
);
?>
<section class="stats-grid staff-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Stafi total</span>
            <strong><?php echo (int) ($staffSummary['total_staff'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-users card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Aktiv tani</span>
            <strong><?php echo (int) ($staffSummary['active_staff'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-user-check card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Doktore</span>
            <strong><?php echo (int) ($staffSummary['doctor_staff'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-user-doctor card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Admin / Recepsion</span>
            <strong><?php echo (int) ($staffSummary['admin_staff'] ?? 0) + (int) ($staffSummary['receptionist_staff'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-user-gear card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Menaxhimi i stafit</h2>
                <p>Kerko, modifiko dhe menaxho qasjen e secilit anetar ne platforme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko staf..." data-table-search="staff-table">
                <button type="button" class="btn btn-primary" data-open-staff-modal>
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Staf i ri</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap">
            <table id="staff-table" class="staff-table">
                <thead>
                    <tr>
                        <th>Profili</th>
                        <th>Roli</th>
                        <th>Email</th>
                        <th>Statusi</th>
                        <th>Aktiv prej</th>
                        <th>Veprime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $staff->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['full_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['full_name']); ?></strong>
                                        <span>@<?php echo escape($row['username']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-neutral"><?php echo escape($row['role_name']); ?></span></td>
                            <td><?php echo escape($row['email']); ?></td>
                            <td>
                                <span class="badge <?php echo (int) $row['is_active'] === 1 ? 'badge-success' : 'badge-danger'; ?>">
                                    <span><?php echo (int) $row['is_active'] === 1 ? 'Aktiv' : 'Jo aktiv'; ?></span>
                                </span>
                            </td>
                            <td><?php echo escape(substr((string) $row['created_at'], 0, 10)); ?></td>
                            <td class="actions staff-row-actions">
                                <a class="icon-btn icon-btn-edit" href="staff.php?edit=<?php echo (int) $row['id']; ?>" aria-label="Edito stafin">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <?php if ((int) $row['id'] !== current_user_id()): ?>
                                    <a class="icon-btn icon-btn-delete" href="staff.php?delete=<?php echo (int) $row['id']; ?>" data-confirm="A deshironi ta fshini kete anetar te stafit?" aria-label="Fshij stafin">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<div class="staff-modal-overlay <?php echo $editData ? 'is-open' : ''; ?>" data-staff-modal>
    <div class="staff-modal-card" role="dialog" aria-modal="true" aria-labelledby="staff-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="staff-modal-title"><?php echo $editData ? 'Modifiko anetarin' : 'Shto Anetar te Ri'; ?></h2>
                <p><?php echo $editData ? 'Perditeso te dhenat baze, rolin dhe statusin e anetarit te stafit.' : 'Ploteso te dhenat me poshte per te regjistruar nje administrator, doktor ose recepsionist te ri.'; ?></p>
            </div>
            <div class="staff-modal-actions-head">
                <?php if ($editData): ?>
                    <a class="btn btn-secondary" href="staff.php">Anulo</a>
                <?php endif; ?>
                <button type="button" class="modal-close-btn" data-close-staff-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form" data-validate="staff">
            <input type="hidden" name="id" value="<?php echo (int) ($editData['id'] ?? 0); ?>">

            <div class="staff-form-grid">
                <div class="staff-form-field">
                    <label>Emri i plote</label>
                    <input type="text" name="full_name" value="<?php echo escape($editData['full_name'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo escape($editData['email'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Username</label>
                    <input type="text" name="username" value="<?php echo escape($editData['username'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label><?php echo $editData ? 'Password i ri (opsionale)' : 'Password'; ?></label>
                    <input type="password" name="password" placeholder="<?php echo $editData ? 'Lere bosh per ta ruajtur password-in aktual' : 'Shkruaj password'; ?>" <?php echo $editData ? '' : 'required'; ?>>
                </div>

                <div class="staff-form-field">
                    <label>Roli</label>
                    <select name="role_id" required>
                        <option value="">Zgjedh rolin</option>
                        <?php
                        $rolesModal = $conn->query('SELECT id, role_name FROM roles ORDER BY role_name');
                        while ($role = $rolesModal->fetch_assoc()):
                        ?>
                            <option value="<?php echo (int) $role['id']; ?>" <?php echo ((int) ($editData['role_id'] ?? 0) === (int) $role['id']) ? 'selected' : ''; ?>>
                                <?php echo escape($role['role_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="staff-form-field">
                    <label>Statusi</label>
                    <select name="is_active">
                        <option value="1" <?php echo ((int) ($editData['is_active'] ?? 1) === 1) ? 'selected' : ''; ?>>Aktiv</option>
                        <option value="0" <?php echo ((int) ($editData['is_active'] ?? 1) === 0) ? 'selected' : ''; ?>>Jo aktiv</option>
                    </select>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit"><?php echo $editData ? 'Ruaj ndryshimet' : 'Shto ne staf'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
