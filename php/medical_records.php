<?php
declare(strict_types=1);

$pageTitle = 'Kartela Mjekesore';
$bodyClass = 'staff-dashboard records-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Doktor']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $doctorId = is_doctor() ? current_user_id() : (int) ($_POST['doctor_id'] ?? 0);
    $recordCode = trim($_POST['record_code'] ?? '');
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $treatment = trim($_POST['treatment'] ?? '');
    $visitDate = $_POST['visit_date'] ?? date('Y-m-d');

    if ($recordCode !== '' && $diagnosis !== '') {
        $stmt = $conn->prepare(
            'INSERT INTO medical_records (patient_id, doctor_id, record_code, diagnosis, treatment, visit_date, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('iissss', $patientId, $doctorId, $recordCode, $diagnosis, $treatment, $visitDate);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Kartela mjekesore u ruajt.');
        header('Location: medical_records.php');
        exit;
    }
}

$recordsSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_records,
        COUNT(DISTINCT patient_id) AS patient_total,
        COUNT(DISTINCT doctor_id) AS doctor_total
     FROM medical_records"
)->fetch_assoc();

$records = $conn->query(
    'SELECT medical_records.*, patients.full_name AS patient_name, users.full_name AS doctor_name
     FROM medical_records
     INNER JOIN patients ON medical_records.patient_id = patients.id
     INNER JOIN users ON medical_records.doctor_id = users.id
     ORDER BY visit_date DESC, medical_records.id DESC'
);
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Kartela totale</span>
            <strong><?php echo (int) ($recordsSummary['total_records'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-notes-medical card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Paciente</span>
            <strong><?php echo (int) ($recordsSummary['patient_total'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-hospital-user card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Doktore</span>
            <strong><?php echo (int) ($recordsSummary['doctor_total'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-user-doctor card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Sot</span>
            <strong><?php echo date('d.m.Y'); ?></strong>
        </div>
        <i class="fa-solid fa-calendar-day card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel payments-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Historiku i kartelave</h2>
                <p>Menaxho kartelat mjekesore dhe historikun klinik ne nje pamje te vetme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko kartelen..." data-table-search="medical-records-table">
                <button type="button" class="btn btn-primary" data-open-records-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Kartele e re</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="medical-records-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pacienti</th>
                        <th>Doktori</th>
                        <th>Diagnoza</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $records->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo escape($row['record_code']); ?></td>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['patient_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['patient_name']); ?></strong>
                                        <span><?php echo escape($row['visit_date']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape($row['doctor_name']); ?></td>
                            <td><?php echo escape($row['diagnosis']); ?></td>
                            <td><?php echo escape($row['visit_date']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<div class="staff-modal-overlay" data-records-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="records-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="records-modal-title">Krijo kartele te re</h2>
                <p>Ploteso te dhenat per te ruajtur nje kartel mjekesore te re ne sistem.</p>
            </div>
            <div class="staff-modal-actions-head">
                <button type="button" class="modal-close-btn" data-close-records-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form">
            <div class="staff-form-grid payments-form-grid">
                <div class="staff-form-field">
                    <label>ID e karteles</label>
                    <input type="text" name="record_code" data-record-code readonly required>
                </div>

                <div class="staff-form-field">
                    <label>Pacienti</label>
                    <select name="patient_id" required>
                        <option value="">Zgjedh pacientin</option>
                        <?php
                        $patientsModal = $conn->query('SELECT id, full_name FROM patients ORDER BY full_name');
                        while ($patient = $patientsModal->fetch_assoc()):
                        ?>
                            <option value="<?php echo (int) $patient['id']; ?>"><?php echo escape($patient['full_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <?php if (!is_doctor()): ?>
                    <div class="staff-form-field">
                        <label>Doktori</label>
                        <select name="doctor_id" required>
                            <option value="">Zgjedh doktorin</option>
                            <?php
                            $doctorsModal = $conn->query("SELECT id, full_name FROM users WHERE role_id = 2 ORDER BY full_name");
                            while ($doctor = $doctorsModal->fetch_assoc()):
                            ?>
                                <option value="<?php echo (int) $doctor['id']; ?>"><?php echo escape($doctor['full_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="doctor_id" value="<?php echo current_user_id(); ?>">
                <?php endif; ?>

                <div class="staff-form-field payments-notes-field">
                    <label>Diagnoza</label>
                    <textarea name="diagnosis" required></textarea>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Trajtimi</label>
                    <textarea name="treatment"></textarea>
                </div>

                <div class="staff-form-field">
                    <label>Data e vizites</label>
                    <input type="date" name="visit_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit">Ruaj kartelen</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
