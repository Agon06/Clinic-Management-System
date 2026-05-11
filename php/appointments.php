<?php
declare(strict_types=1);

$pageTitle = 'Terminet';
$bodyClass = 'staff-dashboard appointments-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Doktor', 'Recepsionist']);

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM appointments WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Termini u fshi.');
    header('Location: appointments.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $doctorId = is_doctor() ? current_user_id() : (int) ($_POST['doctor_id'] ?? 0);
    $appointmentDateValue = trim($_POST['appointment_date_value'] ?? '');
    $appointmentTimeValue = trim($_POST['appointment_time_value'] ?? '');
    $appointmentDate = '';
    if ($appointmentDateValue !== '' && $appointmentTimeValue !== '') {
        $appointmentDate = $appointmentDateValue . ' ' . $appointmentTimeValue . ':00';
    }
    $reason = trim($_POST['reason'] ?? '');
    $status = $_POST['status'] ?? 'Scheduled';

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE appointments
             SET patient_id = ?, doctor_id = ?, appointment_date = ?, reason = ?, status = ?
             WHERE id = ?'
        );
        $stmt->bind_param('iisssi', $patientId, $doctorId, $appointmentDate, $reason, $status, $id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Termini u perditesua.');
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('iisss', $patientId, $doctorId, $appointmentDate, $reason, $status);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Termini u shtua.');
    }

    header('Location: appointments.php');
    exit;
}

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM appointments WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$appointmentsSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_appointments,
        SUM(CASE WHEN status = 'Scheduled' THEN 1 ELSE 0 END) AS scheduled_count,
        SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed_count
     FROM appointments"
)->fetch_assoc();

$appointmentsQuery = is_doctor()
    ? 'SELECT appointments.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM appointments
       INNER JOIN patients ON appointments.patient_id = patients.id
       INNER JOIN users ON appointments.doctor_id = users.id
       WHERE appointments.doctor_id = ' . current_user_id() . '
       ORDER BY appointment_date DESC, appointments.id DESC'
    : 'SELECT appointments.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM appointments
       INNER JOIN patients ON appointments.patient_id = patients.id
       INNER JOIN users ON appointments.doctor_id = users.id
       ORDER BY appointment_date DESC, appointments.id DESC';
$appointments = $conn->query($appointmentsQuery);
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Termine totale</span>
            <strong><?php echo (int) ($appointmentsSummary['total_appointments'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-calendar-check card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Te planifikuara</span>
            <strong><?php echo (int) ($appointmentsSummary['scheduled_count'] ?? 0); ?></strong>
        </div>
        <i class="fa-regular fa-clock card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Te konfirmuara</span>
            <strong><?php echo (int) ($appointmentsSummary['confirmed_count'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-circle-check card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Te perfunduara</span>
            <strong><?php echo (int) ($appointmentsSummary['completed_count'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-calendar-day card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel payments-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Lista e termineve</h2>
                <p>Menaxho terminet, pacientet dhe statuset ne nje pamje te vetme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko termin..." data-table-search="appointments-table">
                <button type="button" class="btn btn-primary" data-open-appointments-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Termin i ri</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="appointments-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Doktori</th>
                        <th>Data</th>
                        <th>Statusi</th>
                        <th>Veprime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['patient_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['patient_name']); ?></strong>
                                        <span><?php echo escape(date('H:i', strtotime($row['appointment_date']))); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape($row['doctor_name']); ?></td>
                            <td><?php echo escape($row['appointment_date']); ?></td>
                            <td>
                                <span class="badge <?php echo escape(status_badge_class($row['status'])); ?>">
                                    <span><?php echo escape(translate_status($row['status'])); ?></span>
                                </span>
                            </td>
                            <td class="actions staff-row-actions">
                                <a class="icon-btn icon-btn-edit" href="appointments.php?edit=<?php echo (int) $row['id']; ?>" aria-label="Edito terminin">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a class="icon-btn icon-btn-delete" href="appointments.php?delete=<?php echo (int) $row['id']; ?>" data-confirm="A deshironi ta fshini kete termin?" aria-label="Fshij terminin">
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

<div class="staff-modal-overlay <?php echo $editData ? 'is-open' : ''; ?>" data-appointments-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="appointments-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="appointments-modal-title"><?php echo $editData ? 'Perditeso terminin' : 'Shto termin te ri'; ?></h2>
                <p><?php echo $editData ? 'Perditeso pacientin, doktorin, daten dhe statusin e terminit.' : 'Ploteso te dhenat per te regjistruar nje termin te ri ne sistem.'; ?></p>
            </div>
            <div class="staff-modal-actions-head">
                <?php if ($editData): ?>
                    <a class="btn btn-secondary" href="appointments.php">Anulo</a>
                <?php endif; ?>
                <button type="button" class="modal-close-btn" data-close-appointments-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form compact-form" data-validate="appointment">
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
                            $doctorsModal = $conn->query(
                                "SELECT users.id, users.full_name
                                 FROM users
                                 INNER JOIN roles ON users.role_id = roles.id
                                 WHERE roles.role_name = 'Doktor'
                                 ORDER BY users.full_name"
                            );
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
                    <label>Data</label>
                    <input type="date" name="appointment_date_value" data-appointment-date-only value="<?php echo escape(isset($editData['appointment_date']) ? date('Y-m-d', strtotime($editData['appointment_date'])) : ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Ora</label>
                    <input type="time" name="appointment_time_value" data-appointment-time value="<?php echo escape(isset($editData['appointment_date']) ? date('H:i', strtotime($editData['appointment_date'])) : '09:00'); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Statusi</label>
                    <select name="status">
                        <option value="Scheduled" <?php echo (($editData['status'] ?? 'Scheduled') === 'Scheduled') ? 'selected' : ''; ?>>I planifikuar</option>
                        <option value="Confirmed" <?php echo (($editData['status'] ?? '') === 'Confirmed') ? 'selected' : ''; ?>>I konfirmuar</option>
                        <option value="Completed" <?php echo (($editData['status'] ?? '') === 'Completed') ? 'selected' : ''; ?>>I perfunduar</option>
                        <option value="Cancelled" <?php echo (($editData['status'] ?? '') === 'Cancelled') ? 'selected' : ''; ?>>I anuluar</option>
                    </select>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Arsyeja</label>
                    <textarea name="reason"><?php echo escape($editData['reason'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit"><?php echo $editData ? 'Ruaj ndryshimet' : 'Ruaj terminin'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
