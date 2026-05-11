<?php
declare(strict_types=1);

$pageTitle = 'Pagesat';
$bodyClass = 'staff-dashboard payments-dashboard';

require_once __DIR__ . '/header.php';
require_roles(['Admin', 'Recepsionist']);

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM payments WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Pagesa u fshi.');
    header('Location: payments.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $paymentDate = $_POST['payment_date'] ?? date('Y-m-d');
    $paymentMethod = $_POST['payment_method'] ?? 'Cash';
    $status = $_POST['status'] ?? 'Paid';
    $notes = trim($_POST['notes'] ?? '');

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE payments
             SET patient_id = ?, amount = ?, payment_date = ?, payment_method = ?, status = ?, notes = ?
             WHERE id = ?'
        );
        $stmt->bind_param('idssssi', $patientId, $amount, $paymentDate, $paymentMethod, $status, $notes, $id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Pagesa u perditesua.');
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO payments (patient_id, amount, payment_date, payment_method, status, notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param('idssss', $patientId, $amount, $paymentDate, $paymentMethod, $status, $notes);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Pagesa u regjistrua.');
    }

    header('Location: payments.php');
    exit;
}

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM payments WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$paymentsSummary = $conn->query(
    "SELECT
        COUNT(*) AS total_payments,
        COALESCE(SUM(amount), 0) AS total_amount,
        SUM(CASE WHEN status = 'Paid' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN status = 'Unpaid' THEN 1 ELSE 0 END) AS unpaid_count
     FROM payments"
)->fetch_assoc();

$patients = $conn->query('SELECT id, full_name FROM patients ORDER BY full_name');
$payments = $conn->query(
    'SELECT payments.*, patients.full_name AS patient_name
     FROM payments
     INNER JOIN patients ON payments.patient_id = patients.id
     ORDER BY payment_date DESC, payments.id DESC'
);
?>
<section class="stats-grid payments-stats-grid">
    <article class="stat-card accent-blue">
        <div>
            <span class="stat-label">Pagesa totale</span>
            <strong><?php echo (int) ($paymentsSummary['total_payments'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-receipt card-icon"></i>
    </article>
    <article class="stat-card accent-green">
        <div>
            <span class="stat-label">Te paguara</span>
            <strong><?php echo (int) ($paymentsSummary['paid_count'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-circle-check card-icon"></i>
    </article>
    <article class="stat-card accent-dark">
        <div>
            <span class="stat-label">Te papaguara</span>
            <strong><?php echo (int) ($paymentsSummary['unpaid_count'] ?? 0); ?></strong>
        </div>
        <i class="fa-solid fa-file-invoice-dollar card-icon"></i>
    </article>
    <article class="stat-card accent-orange">
        <div>
            <span class="stat-label">Shuma totale</span>
            <strong><?php echo escape(format_money((float) ($paymentsSummary['total_amount'] ?? 0))); ?></strong>
        </div>
        <i class="fa-solid fa-wallet card-icon"></i>
    </article>
</section>

<section class="staff-workspace">
    <section class="panel staff-directory-panel payments-directory-panel">
        <div class="staff-directory-header">
            <div class="staff-directory-title">
                <h2>Historiku i pagesave</h2>
                <p>Shiko, kerko dhe menaxho pagesat e pacienteve ne nje vend.</p>
            </div>
            <div class="staff-toolbar">
                <input type="text" class="staff-search" placeholder="Kerko pagese..." data-table-search="payments-table">
                <button type="button" class="btn btn-primary" data-open-payments-modal>
                    <i class="fa-solid fa-plus"></i>
                    <span>Pagese e re</span>
                </button>
            </div>
        </div>

        <div class="table-scroll-area staff-table-wrap payments-table-wrap">
            <table id="payments-table" class="staff-table payments-table">
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Shuma</th>
                        <th>Data</th>
                        <th>Menyra</th>
                        <th>Statusi</th>
                        <th>Veprime</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $payments->fetch_assoc()): ?>
                        <tr data-payment-status="<?php echo escape($row['status']); ?>">
                            <td>
                                <div class="staff-person-cell">
                                    <div class="staff-avatar"><?php echo escape(strtoupper(substr($row['patient_name'], 0, 1))); ?></div>
                                    <div>
                                        <strong><?php echo escape($row['patient_name']); ?></strong>
                                        <span><?php echo escape($row['payment_method']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escape(format_money((float) $row['amount'])); ?></td>
                            <td><?php echo escape($row['payment_date']); ?></td>
                            <td><?php echo escape($row['payment_method']); ?></td>
                            <td>
                                <span class="badge <?php echo escape(status_badge_class($row['status'])); ?>">
                                    <span><?php echo escape(translate_status($row['status'])); ?></span>
                                </span>
                            </td>
                            <td class="actions staff-row-actions">
                                <a class="icon-btn icon-btn-edit" href="payments.php?edit=<?php echo (int) $row['id']; ?>" aria-label="Edito pagesen">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a class="icon-btn icon-btn-delete" href="payments.php?delete=<?php echo (int) $row['id']; ?>" data-confirm="A deshironi ta fshini kete pagese?" aria-label="Fshij pagesen">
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

<div class="staff-modal-overlay <?php echo $editData ? 'is-open' : ''; ?>" data-payments-modal>
    <div class="staff-modal-card payments-modal-card" role="dialog" aria-modal="true" aria-labelledby="payments-modal-title">
        <div class="staff-modal-header">
            <div class="staff-editor-title">
                <h2 id="payments-modal-title"><?php echo $editData ? 'Perditeso pagesen' : 'Shto pagese te re'; ?></h2>
                <p><?php echo $editData ? 'Perditeso shumen, daten dhe statusin e pageses se zgjedhur.' : 'Ploteso te dhenat per te regjistruar nje pagese te re ne sistem.'; ?></p>
            </div>
            <div class="staff-modal-actions-head">
                <?php if ($editData): ?>
                    <a class="btn btn-secondary" href="payments.php">Anulo</a>
                <?php endif; ?>
                <button type="button" class="modal-close-btn" data-close-payments-modal aria-label="Mbyll modalin">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" class="card-form staff-editor-form" data-validate="payment">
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

                <div class="staff-form-field">
                    <label>Shuma</label>
                    <input type="number" name="amount" min="0" step="0.01" value="<?php echo escape((string) ($editData['amount'] ?? '')); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Data e pageses</label>
                    <input type="date" name="payment_date" value="<?php echo escape($editData['payment_date'] ?? date('Y-m-d')); ?>" required>
                </div>

                <div class="staff-form-field">
                    <label>Menyra e pageses</label>
                    <select name="payment_method">
                        <option value="Cash" <?php echo (($editData['payment_method'] ?? 'Cash') === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="Card" <?php echo (($editData['payment_method'] ?? '') === 'Card') ? 'selected' : ''; ?>>Card</option>
                        <option value="Transfer" <?php echo (($editData['payment_method'] ?? '') === 'Transfer') ? 'selected' : ''; ?>>Transfer</option>
                    </select>
                </div>

                <div class="staff-form-field">
                    <label>Statusi</label>
                    <select name="status">
                        <option value="Paid" <?php echo (($editData['status'] ?? 'Paid') === 'Paid') ? 'selected' : ''; ?>>E paguar</option>
                        <option value="Unpaid" <?php echo (($editData['status'] ?? '') === 'Unpaid') ? 'selected' : ''; ?>>E papaguar</option>
                        <option value="Pending" <?php echo (($editData['status'] ?? '') === 'Pending') ? 'selected' : ''; ?>>Ne pritje</option>
                    </select>
                </div>

                <div class="staff-form-field payments-notes-field">
                    <label>Shenime</label>
                    <textarea name="notes"><?php echo escape($editData['notes'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="staff-form-actions">
                <button class="btn btn-primary" type="submit"><?php echo $editData ? 'Ruaj ndryshimet' : 'Ruaj pagesen'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
