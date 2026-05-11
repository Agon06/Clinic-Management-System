<?php
declare(strict_types=1);

$pageTitle = 'Analizat';
$bodyClass = 'staff-dashboard lab-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Doktor']);

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM lab_tests WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Analiza u fshi.');
    header('Location: lab_tests.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $doctorId = is_doctor() ? current_user_id() : (int) ($_POST['doctor_id'] ?? 0);
    $testName = trim($_POST['test_name'] ?? '');
    $resultText = trim($_POST['result_text'] ?? '');
    $testDate = $_POST['test_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Pending';

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE lab_tests
             SET patient_id = ?, doctor_id = ?, test_name = ?, result_text = ?, test_date = ?, status = ?
             WHERE id = ?'
        );
        $stmt->bind_param('iissssi', $patientId, $doctorId, $testName, $resultText, $testDate, $status, $id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Analiza u perditesua.');
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO lab_tests (patient_id, doctor_id, test_name, result_text, test_date, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('iissss', $patientId, $doctorId, $testName, $resultText, $testDate, $status);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Analiza u shtua.');
    }

    header('Location: lab_tests.php');
    exit;
}

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM lab_tests WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$labSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_tests,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_tests,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed_tests,
        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_tests
     FROM lab_tests"
)->fetch_assoc();

$testsQuery = is_doctor()
    ? 'SELECT lab_tests.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM lab_tests
       INNER JOIN patients ON lab_tests.patient_id = patients.id
       INNER JOIN users ON lab_tests.doctor_id = users.id
       WHERE lab_tests.doctor_id = ' . current_user_id() . '
       ORDER BY test_date DESC, lab_tests.id DESC'
    : 'SELECT lab_tests.*, patients.full_name AS patient_name, users.full_name AS doctor_name
       FROM lab_tests
       INNER JOIN patients ON lab_tests.patient_id = patients.id
       INNER JOIN users ON lab_tests.doctor_id = users.id
       ORDER BY test_date DESC, lab_tests.id DESC';

$tests = $conn->query($testsQuery);
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Analiza totale</span>
            <strong><?php echo (int) ($labSummary['total_tests'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-flask-vial card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Ne pritje</span>
            <strong><?php echo (int) ($labSummary['pending_tests'] ?? 0); ?></strong>
        </div>
        <i class="fa-regular fa-clock card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Te perfunduara</span>
            <strong><?php echo (int) ($labSummary['completed_tests'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-circle-check card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Te dorezuara</span>
            <strong><?php echo (int) ($labSummary['delivered_tests'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-vial-circle-check card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel payments-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Lista e analizave</h2>
                <p>Menaxho analizat laboratorike, statuset dhe rezultatet nga nje pamje e vetme.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko analize..." data-table-search="lab-tests-table">
                <button type="button" class="btn btn-primary" data-open-lab-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Analize e re</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="lab-tests-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Doktori</th>
                        <th>Analiza</th>
                        <th>Data</th>
                        <th>Statusi</th>
                        <th>Veprime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $tests->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['patient_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['patient_name']); ?></strong>
                                        <span><?php echo escape($row['test_date']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape($row['doctor_name']); ?></td>
                            <td><?php echo escape($row['test_name']); ?></td>
                            <td><?php echo escape($row['test_date']); ?></td>
                            <td>
                                <span class="badge <?php echo escape(status_badge_class($row['status'])); ?>">
                                    <span><?php echo escape(translate_status($row['status'])); ?></span>
                                </span>
                            </td>
                            <td class="actions staff-row-actions">
                                <a class="icon-btn icon-btn-edit" href="lab_tests.php?edit=<?php echo (int) $row['id']; ?>" aria-label="Edito analizen">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a class="icon-btn icon-btn-delete" href="lab_tests.php?delete=<?php echo (int) $row['id']; ?>" data-confirm="A deshironi ta fshini kete analize?" aria-label="Fshij analizen">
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

<div class="staff-modal-overlay <?php echo $editData ? 'is-open' : ''; ?>" data-lab-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="lab-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="lab-modal-title"><?php echo $editData ? 'Perditeso analizen' : 'Shto analize te re'; ?></h2>
                <p><?php echo $editData ? 'Perditeso pacientin, doktorin, testin dhe statusin e analizes.' : 'Ploteso te dhenat per te regjistruar nje analize te re laboratorike.'; ?></p>
            </div>
            <div class="staff-modal-actions-head">
                <?php if ($editData): ?>
                    <a class="btn btn-secondary" href="lab_tests.php">Anulo</a>
                <?php endif; ?>
                <button type="button" class="modal-close-btn" data-close-lab-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form" data-validate="lab">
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
                    <label>Analiza</label>
                    <input type="text" name="test_name" value="<?php echo escape($editData['test_name'] ?? ''); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Data</label>
                    <input type="date" name="test_date" value="<?php echo escape($editData['test_date'] ?? date('Y-m-d')); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Statusi</label>
                    <select name="status">
                        <option value="Pending" <?php echo (($editData['status'] ?? 'Pending') === 'Pending') ? 'selected' : ''; ?>>Ne pritje</option>
                        <option value="Completed" <?php echo (($editData['status'] ?? '') === 'Completed') ? 'selected' : ''; ?>>E perfunduar</option>
                        <option value="Delivered" <?php echo (($editData['status'] ?? '') === 'Delivered') ? 'selected' : ''; ?>>E dorezuar</option>
                    </select>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Rezultati</label>
                    <textarea name="result_text"><?php echo escape($editData['result_text'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit"><?php echo $editData ? 'Ruaj ndryshimet' : 'Ruaj analizen'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
