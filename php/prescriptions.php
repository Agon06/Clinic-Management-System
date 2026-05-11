<?php
declare(strict_types=1);

$pageTitle = 'Recetat';
$bodyClass = 'staff-dashboard prescriptions-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Doktor']);

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM prescriptions WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Receta u fshi.');
    header('Location: prescriptions.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $doctorId = is_doctor() ? current_user_id() : (int) ($_POST['doctor_id'] ?? 0);
    $medication = trim($_POST['medication'] ?? '');
    $dosage = trim($_POST['dosage'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $prescribedDate = $_POST['prescribed_date'] ?? date('Y-m-d');

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE prescriptions
             SET patient_id = ?, doctor_id = ?, medication = ?, dosage = ?, instructions = ?, prescribed_date = ?
             WHERE id = ?'
        );
        $stmt->bind_param('iissssi', $patientId, $doctorId, $medication, $dosage, $instructions, $prescribedDate, $id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Receta u perditesua.');
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO prescriptions (patient_id, doctor_id, medication, dosage, instructions, prescribed_date, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('iissss', $patientId, $doctorId, $medication, $dosage, $instructions, $prescribedDate);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Receta u shtua.');
    }

    header('Location: prescriptions.php');
    exit;
}

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM prescriptions WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$prescriptionSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_prescriptions,
        COUNT(DISTINCT patient_id) AS patient_total,
        COUNT(DISTINCT doctor_id) AS doctor_total
     FROM prescriptions"
)->fetch_assoc();

$prescriptionsQuery = is_doctor()
    ? 'SELECT prescriptions.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM prescriptions
       INNER JOIN patients ON prescriptions.patient_id = patients.id
       INNER JOIN users ON prescriptions.doctor_id = users.id
       WHERE prescriptions.doctor_id = ' . current_user_id() . '
       ORDER BY prescribed_date DESC, prescriptions.id DESC'
    : 'SELECT prescriptions.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM prescriptions
       INNER JOIN patients ON prescriptions.patient_id = patients.id
       INNER JOIN users ON prescriptions.doctor_id = users.id
       ORDER BY prescribed_date DESC, prescriptions.id DESC';

$prescriptions = $conn->query($prescriptionsQuery);
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Receta totale</span>
            <strong><?php echo (int) ($prescriptionSummary['total_prescriptions'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-prescription-bottle-medical card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Paciente</span>
            <strong><?php echo (int) ($prescriptionSummary['patient_total'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-hospital-user card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Doktore</span>
            <strong><?php echo (int) ($prescriptionSummary['doctor_total'] ?? 0); ?></strong>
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
                <h2>Lista e recetave</h2>
                <p>Menaxho recetat, pacientet dhe doktorin perkates ne nje pamje te vetme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko recete..." data-table-search="prescriptions-table">
                <button type="button" class="btn btn-primary" data-open-prescriptions-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Recete e re</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="prescriptions-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Doktori</th>
                        <th>Ilaqi</th>
                        <th>Data</th>
                        <th>Veprime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $prescriptions->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['patient_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['patient_name']); ?></strong>
                                        <span><?php echo escape($row['dosage']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape($row['doctor_name']); ?></td>
                            <td><?php echo escape($row['medication']); ?></td>
                            <td><?php echo escape($row['prescribed_date']); ?></td>
                            <td class="actions staff-row-actions">
                                <a class="icon-btn icon-btn-edit" href="prescriptions.php?edit=<?php echo (int) $row['id']; ?>" aria-label="Edito receten">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a class="icon-btn icon-btn-delete" href="prescriptions.php?delete=<?php echo (int) $row['id']; ?>" data-confirm="A deshironi ta fshini kete recete?" aria-label="Fshij receten">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<div class="staff-modal-overlay <?php echo $editData ? 'is-open' : ''; ?>" data-prescriptions-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="prescriptions-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="prescriptions-modal-title"><?php echo $editData ? 'Perditeso receten' : 'Shto recete te re'; ?></h2>
                <p><?php echo $editData ? 'Perditeso pacientin, doktorin, dozen dhe udhezimet e recetes.' : 'Ploteso te dhenat per te regjistruar nje recete te re ne sistem.'; ?></p>
            </div>
            <div class="staff-modal-actions-head">
                <?php if ($editData): ?>
                    <a class="btn btn-secondary" href="prescriptions.php">Anulo</a>
                <?php endif; ?>
                <button type="button" class="modal-close-btn" data-close-prescriptions-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form" data-validate="prescription">
            <input type="hidden" name="id" value="<?php echo (int) ($editData['id'] ?? 0); ?>">

            <div class="staff-form-grid payments-form-grid">
                <div class="staff-form-field">
                    <label>Pacienti</label>
                    <select name="patient_id" required>
                        <option value="">Zgjedh pacientin</option>
                        <?php
                        $patientsModal = $conn->query('SELECT id, full_name FROM patients ORDER BY full_name');
                        while ($patient = $patientsModal->fetch_assoc()):
                        ?>
                            <option value="<?php echo (int) $patient['id']; ?>" <?php echo (($editData['patient_id'] ?? 0) === (int) $patient['id']) ? 'selected' : ''; ?>>
                                <?php echo escape($patient['full_name']); ?>
                            </option>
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
                                <option value="<?php echo (int) $doctor['id']; ?>" <?php echo (($editData['doctor_id'] ?? 0) === (int) $doctor['id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($doctor['full_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="doctor_id" value="<?php echo current_user_id(); ?>">
                <?php endif; ?>

                <div class="staff-form-field">
                    <label>Ilaqi</label>
                    <input type="text" name="medication" value="<?php echo escape($editData['medication'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Doza</label>
                    <input type="text" name="dosage" value="<?php echo escape($editData['dosage'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Data</label>
                    <input type="date" name="prescribed_date" value="<?php echo escape($editData['prescribed_date'] ?? date('Y-m-d')); ?>" required>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Udhezime</label>
                    <textarea name="instructions"><?php echo escape($editData['instructions'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit"><?php echo $editData ? 'Ruaj ndryshimet' : 'Ruaj receten'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
