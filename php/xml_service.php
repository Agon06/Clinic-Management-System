<?php
declare(strict_types=1);

$pageTitle = 'XML Shërbimi';
require_once __DIR__ . '/header.php';

$xmlFile = __DIR__ . '/../xml/patients.xml';

if (!file_exists($xmlFile)) {
    $bootstrap = new SimpleXMLElement('<patients></patients>');
    $bootstrap->asXML($xmlFile);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name !== '') {
        $xml = simplexml_load_file($xmlFile);
        $patient = $xml->addChild('patient');
        $patient->addChild('full_name', htmlspecialchars($name));
        $patient->addChild('phone', htmlspecialchars($phone));
        $patient->addChild('email', htmlspecialchars($email));
        $patient->addChild('created_at', date('Y-m-d H:i:s'));
        $xml->asXML($xmlFile);
        set_flash('success', 'Të dhënat u ruajtën në XML.');
        header('Location: xml_service.php');
        exit;
    }
}

$xmlData = simplexml_load_file($xmlFile);
?>
<section class="form-grid">
    <form method="POST" class="panel card-form" data-validate="xml">
        <div class="panel-header">
            <h2>Shkruaj në XML</h2>
        </div>
        <label>Emri i pacientit</label>
        <input type="text" name="full_name" required>
        <label>Telefoni</label>
        <input type="text" name="phone" required>
        <label>Email</label>
        <input type="email" name="email">
        <button class="btn btn-primary" type="submit">Ruaj në XML</button>
    </form>

    <section class="panel">
        <div class="panel-header">
            <h2>Lexo nga XML</h2>
        </div>
        <div class="table-scroll-area xml-list-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Emri</th>
                        <th>Telefoni</th>
                        <th>Email</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($xmlData->patient as $patient): ?>
                        <tr>
                            <td><?php echo escape((string) $patient->full_name); ?></td>
                            <td><?php echo escape((string) $patient->phone); ?></td>
                            <td><?php echo escape((string) $patient->email); ?></td>
                            <td><?php echo escape((string) $patient->created_at); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>
