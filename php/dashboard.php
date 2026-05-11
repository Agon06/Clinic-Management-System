<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$pageTitle = 'Dashboard';
$bodyClass = 'dashboard-page';
if (($_SESSION['role'] ?? '') === 'Doktor') {
    $bodyClass = 'dashboard-page doctor-dashboard';
} elseif (($_SESSION['role'] ?? '') === 'Recepsionist') {
    $bodyClass = 'dashboard-page receptionist-dashboard';
} elseif (($_SESSION['role'] ?? '') === 'Admin') {
    $bodyClass = 'dashboard-page admin-dashboard';
}

require_once __DIR__ . '/header.php';

$patientCount = (int) ($conn->query('SELECT COUNT(*) AS total FROM patients')->fetch_assoc()['total'] ?? 0);
$appointmentCount = (int) ($conn->query('SELECT COUNT(*) AS total FROM appointments')->fetch_assoc()['total'] ?? 0);
$staffCount = (int) ($conn->query('SELECT COUNT(*) AS total FROM users WHERE is_active = 1')->fetch_assoc()['total'] ?? 0);
$prescriptionCount = (int) ($conn->query('SELECT COUNT(*) AS total FROM prescriptions')->fetch_assoc()['total'] ?? 0);
$labCount = (int) ($conn->query('SELECT COUNT(*) AS total FROM lab_tests')->fetch_assoc()['total'] ?? 0);

$mainContentTitle = 'Aktiviteti i fundit';
$mainContentRows = null;
$nextAppointment = null;

if (is_admin()) {
    $paidRevenue = (float) ($conn->query("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'Paid'")->fetch_assoc()['total'] ?? 0);
    $unpaidInvoices = (int) ($conn->query("SELECT COUNT(*) AS total FROM payments WHERE status = 'Unpaid'")->fetch_assoc()['total'] ?? 0);
    $mainContentTitle = 'Pagesat e fundit';
    $mainContentRows = $conn->query(
        "SELECT payments.payment_date, payments.amount, payments.status, patients.full_name AS patient_name
         FROM payments
         INNER JOIN patients ON payments.patient_id = patients.id
         ORDER BY payments.payment_date DESC, payments.id DESC
         LIMIT 8"
    );
} elseif (is_doctor()) {
    $doctorId = current_user_id();
    $todayAppointments = (int) ($conn->query("SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = {$doctorId} AND DATE(appointment_date) = CURDATE()")->fetch_assoc()['total'] ?? 0);
    $myPatients = (int) ($conn->query("SELECT COUNT(DISTINCT patient_id) AS total FROM appointments WHERE doctor_id = {$doctorId}")->fetch_assoc()['total'] ?? 0);
    $myPrescriptions = (int) ($conn->query("SELECT COUNT(*) AS total FROM prescriptions WHERE doctor_id = {$doctorId}")->fetch_assoc()['total'] ?? 0);
    $nextAppointment = $conn->query(
        "SELECT appointments.appointment_date, patients.full_name AS patient_name, appointments.reason
         FROM appointments
         INNER JOIN patients ON appointments.patient_id = patients.id
         WHERE appointments.doctor_id = {$doctorId} AND appointments.appointment_date >= NOW()
         ORDER BY appointments.appointment_date ASC
         LIMIT 1"
    )->fetch_assoc();
    $mainContentTitle = 'Terminet e mia';
    $mainContentRows = $conn->query(
        "SELECT appointments.appointment_date, appointments.status, patients.full_name AS patient_name, appointments.reason
         FROM appointments
         INNER JOIN patients ON appointments.patient_id = patients.id
         WHERE appointments.doctor_id = {$doctorId}
         ORDER BY appointments.appointment_date ASC
         LIMIT 8"
    );
} else {
    $newAdmissions = (int) ($conn->query("SELECT COUNT(*) AS total FROM patients WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc()['total'] ?? 0);
    $upcomingWeek = (int) ($conn->query("SELECT COUNT(*) AS total FROM appointments WHERE appointment_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['total'] ?? 0);
    $latestPayments = (int) ($conn->query("SELECT COUNT(*) AS total FROM payments WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)")->fetch_assoc()['total'] ?? 0);
    $mainContentTitle = 'Pagesat e fundit';
    $mainContentRows = $conn->query(
        "SELECT payments.payment_date, payments.amount, payments.status, patients.full_name AS patient_name
         FROM payments
         INNER JOIN patients ON payments.patient_id = patients.id
         ORDER BY payments.payment_date DESC, payments.id DESC
         LIMIT 8"
    );
}
?>

<?php if (is_admin()): ?>
    <section class="stats-grid">
        <article class="stat-card accent-blue">
            <div>
                <span class="stat-label">Fitimet totale</span>
                <strong><?php echo escape(format_money($paidRevenue)); ?></strong>
            </div>
            <i class="fa-solid fa-wallet card-icon"></i>
        </article>
        <article class="stat-card accent-dark">
            <div>
                <span class="stat-label">Numri i stafit</span>
                <strong><?php echo $staffCount; ?></strong>
            </div>
            <i class="fa-solid fa-user-shield card-icon"></i>
        </article>
        <article class="stat-card accent-green">
            <div>
                <span class="stat-label">Pacientet</span>
                <strong><?php echo $patientCount; ?></strong>
            </div>
            <i class="fa-solid fa-hospital-user card-icon"></i>
        </article>
        <article class="stat-card accent-orange">
            <div>
                <span class="stat-label">Borxhe aktive</span>
                <strong><?php echo $unpaidInvoices; ?></strong>
            </div>
            <i class="fa-solid fa-file-invoice-dollar card-icon"></i>
        </article>
    </section>
<?php elseif (is_doctor()): ?>
    <section class="stats-grid">
        <article class="stat-card accent-blue">
            <div>
                <span class="stat-label">Terminet e dites</span>
                <strong><?php echo $todayAppointments; ?></strong>
            </div>
            <i class="fa-solid fa-calendar-day card-icon"></i>
        </article>
        <article class="stat-card accent-green">
            <div>
                <span class="stat-label">Pacientet e mi</span>
                <strong><?php echo $myPatients; ?></strong>
            </div>
            <i class="fa-solid fa-user-doctor card-icon"></i>
        </article>
        <article class="stat-card accent-dark">
            <div>
                <span class="stat-label">Recetat e mia</span>
                <strong><?php echo $myPrescriptions; ?></strong>
            </div>
            <i class="fa-solid fa-prescription-bottle-medical card-icon"></i>
        </article>
        <article class="stat-card accent-orange">
            <div>
                <span class="stat-label">Analiza ne sistem</span>
                <strong><?php echo $labCount; ?></strong>
            </div>
            <i class="fa-solid fa-flask-vial card-icon"></i>
        </article>
    </section>

    <?php if ($nextAppointment): ?>
        <section class="panel next-appointment-panel">
            <div class="panel-header">
                <h2>Termini i radhes</h2>
                <span class="badge badge-warning">Njoftim</span>
            </div>
            <div class="next-appointment-card">
                <div class="next-appointment-icon">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <div class="next-appointment-details">
                    <p><strong>Pacienti:</strong> <?php echo escape($nextAppointment['patient_name']); ?></p>
                    <p><strong>Data:</strong> <?php echo escape($nextAppointment['appointment_date']); ?></p>
                    <p><strong>Arsyeja:</strong> <?php echo escape($nextAppointment['reason']); ?></p>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php else: ?>
    <section class="stats-grid">
        <article class="stat-card accent-green">
            <div>
                <span class="stat-label">Pranimet e reja</span>
                <strong><?php echo $newAdmissions; ?></strong>
            </div>
            <i class="fa-solid fa-user-plus card-icon"></i>
        </article>
        <article class="stat-card accent-blue">
            <div>
                <span class="stat-label">Termine java tjeter</span>
                <strong><?php echo $upcomingWeek; ?></strong>
            </div>
            <i class="fa-solid fa-calendar-week card-icon"></i>
        </article>
        <article class="stat-card accent-dark">
            <div>
                <span class="stat-label">Pagesat e fundit</span>
                <strong><?php echo $latestPayments; ?></strong>
            </div>
            <i class="fa-solid fa-cash-register card-icon"></i>
        </article>
        <article class="stat-card accent-orange">
            <div>
                <span class="stat-label">Pacientet totale</span>
                <strong><?php echo $patientCount; ?></strong>
            </div>
            <i class="fa-solid fa-users card-icon"></i>
        </article>
    </section>
<?php endif; ?>

<section class="panel dashboard-list-panel">
    <div class="panel-header">
        <h2><?php echo escape($mainContentTitle); ?></h2>
    </div>

    <?php if (is_admin() || is_receptionist()): ?>
        <div class="table-scroll-area dashboard-table-scroll dashboard-scroll-fade">
            <table>
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Data</th>
                        <th>Shuma</th>
                        <th>Statusi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $mainContentRows->fetch_assoc()): ?>
                        <tr data-payment-status="<?php echo escape($row['status']); ?>">
                            <td><?php echo escape($row['patient_name']); ?></td>
                            <td><?php echo escape($row['payment_date']); ?></td>
                            <td><?php echo escape(format_money((float) $row['amount'])); ?></td>
                            <td>
                                <span class="badge <?php echo escape(status_badge_class($row['status'])); ?>">
                                    <span><?php echo escape(translate_status($row['status'])); ?></span>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-scroll-area dashboard-table-scroll dashboard-scroll-fade">
            <table>
                <thead>
                    <tr>
                        <th>Pacienti</th>
                        <th>Data</th>
                        <th>Arsyeja</th>
                        <th>Statusi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $mainContentRows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo escape($row['patient_name']); ?></td>
                            <td><?php echo escape($row['appointment_date']); ?></td>
                            <td><?php echo escape($row['reason']); ?></td>
                            <td>
                                <span class="badge <?php echo escape(status_badge_class($row['status'])); ?>">
                                    <span><?php echo escape(translate_status($row['status'])); ?></span>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
