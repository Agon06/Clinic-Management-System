<?php
declare(strict_types=1);

$pageTitle = 'Pacientet';
$bodyClass = 'staff-dashboard patients-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Doktor', 'Recepsionist']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $birthDate = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');

    if ($fullName !== '' && $phone !== '') {
        $stmt = $conn->prepare(
            'INSERT INTO patients (full_name, email, phone, birth_date, gender, address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('ssssss', $fullName, $email, $phone, $birthDate, $gender, $address);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Pacienti u regjistrua me sukses.');
        header('Location: patients.php');
        exit;
    }
}

$patientsSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_patients,
        SUM(CASE WHEN gender = 'Mashkull' THEN 1 ELSE 0 END) AS male_patients,
        SUM(CASE WHEN gender = 'Femer' THEN 1 ELSE 0 END) AS female_patients,
        SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS recent_patients
     FROM patients"
)->fetch_assoc();

$patients = $conn->query('SELECT * FROM patients ORDER BY created_at DESC, id DESC');
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Paciente totale</span>
            <strong><?php echo (int) ($patientsSummary['total_patients'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-users card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Regjistruar 30 dite</span>
            <strong><?php echo (int) ($patientsSummary['recent_patients'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-user-plus card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Meshkuj</span>
            <strong><?php echo (int) ($patientsSummary['male_patients'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-mars card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Femra</span>
            <strong><?php echo (int) ($patientsSummary['female_patients'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-venus card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel payments-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Pacientet ne sistem</h2>
                <p>Shiko dhe kerko pacientet e regjistruar ne klinike nga nje pamje e vetme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko pacient..." data-table-search="patients-table">
                <button type="button" class="btn btn-primary" data-open-patients-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Pacient i ri</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="patients-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>Profili</th>
                        <th>Email</th>
                        <th>Telefoni</th>
                        <th>Regjistruar me</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($patient = $patients->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($patient['full_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($patient['full_name']); ?></strong>
                                        <span><?php echo escape($patient['gender'] ?: 'Pacient'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape($patient['email']); ?></td>
                            <td><?php echo escape($patient['phone']); ?></td>
                            <td><?php echo escape(substr((string) $patient['created_at'], 0, 10)); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<div class="staff-modal-overlay" data-patients-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="patients-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="patients-modal-title">Regjistro pacient te ri</h2>
                <p>Ploteso te dhenat baze per te regjistruar nje pacient te ri ne sistem.</p>
            </div>
            <div class="staff-modal-actions-head">
                <button type="button" class="modal-close-btn" data-close-patients-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form" data-validate="patient">
            <div class="staff-form-grid payments-form-grid">
                <div class="staff-form-field">
                    <label>Emri i plote</label>
                    <input type="text" name="full_name" required>
                </div>

                <div class="staff-form-field">
                    <label>Email</label>
                    <input type="email" name="email">
                </div>

                <div class="staff-form-field">
                    <label>Telefoni</label>
                    <input type="text" name="phone" required>
                </div>

                <div class="staff-form-field">
                    <label>Data e lindjes</label>
                    <input type="date" name="birth_date">
                </div>

                <div class="staff-form-field">
                    <label>Gjinia</label>
                    <select name="gender">
                        <option value="Mashkull">Mashkull</option>
                        <option value="Femer">Femer</option>
                        <option value="Tjeter">Tjeter</option>
                    </select>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Adresa</label>
                    <textarea name="address"></textarea>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit">Ruaj pacientin</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
