<?php
/**
 * PetNest Admin - Manage Vaccination & Medical Records
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$errors = [];

$vaccStatuses = ['Completed', 'Due Soon', 'Overdue', 'Scheduled'];
$recordTypes = ['Checkup', 'Treatment', 'Surgery', 'Lab Test', 'Prescription', 'Allergy', 'Dental'];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired.';
        } else {
            $action = (string) ($_POST['action'] ?? '');

            if ($action === 'add_vaccination') {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: 0;
                $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: null;
                $vaccineName = trim((string) ($_POST['vaccine_name'] ?? ''));
                $dose = trim((string) ($_POST['dose_number'] ?? 'Dose 1'));
                $dateAdmin = trim((string) ($_POST['date_administered'] ?? ''));
                $nextDue = trim((string) ($_POST['next_due_date'] ?? ''));
                $vet = trim((string) ($_POST['veterinarian'] ?? 'Dr. Maya Patel'));
                $batch = trim((string) ($_POST['batch_number'] ?? ''));
                $status = trim((string) ($_POST['status'] ?? 'Completed'));
                $notes = trim((string) ($_POST['notes'] ?? ''));

                if ($petId <= 0 || $vaccineName === '' || $dateAdmin === '') {
                    $errors[] = 'Pet, vaccine name, and administered date are required.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO vaccinations
                         (pet_id, user_id, vaccine_name, dose_number, date_administered, next_due_date, veterinarian, batch_number, status, notes)
                         VALUES
                         (:pid, :uid, :vname, :dose, :dadmin, :ndue, :vet, :batch, :status, :notes)'
                    );
                    $stmt->execute([
                        ':pid'    => $petId,
                        ':uid'    => $userId,
                        ':vname'  => $vaccineName,
                        ':dose'   => $dose !== '' ? $dose : null,
                        ':dadmin' => $dateAdmin,
                        ':ndue'   => $nextDue !== '' ? $nextDue : null,
                        ':vet'    => $vet !== '' ? $vet : 'Dr. Maya Patel',
                        ':batch'  => $batch !== '' ? $batch : null,
                        ':status' => in_array($status, $vaccStatuses, true) ? $status : 'Completed',
                        ':notes'  => $notes !== '' ? $notes : null,
                    ]);
                    set_flash('success', 'Vaccination record added.');
                    redirect_to('admin/manage-health.php');
                }
            } elseif ($action === 'delete_vaccination') {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
                if ($id > 0) {
                    $pdo->prepare('DELETE FROM vaccinations WHERE id = :id')->execute([':id' => $id]);
                    set_flash('info', 'Vaccination record removed.');
                    redirect_to('admin/manage-health.php');
                }
            } elseif ($action === 'add_medical') {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: 0;
                $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: null;
                $visitDate = trim((string) ($_POST['visit_date'] ?? ''));
                $recType = trim((string) ($_POST['record_type'] ?? 'Checkup'));
                $diagnosis = trim((string) ($_POST['diagnosis'] ?? ''));
                $treatment = trim((string) ($_POST['treatment'] ?? ''));
                $medication = trim((string) ($_POST['medication'] ?? ''));
                $weightRaw = trim((string) ($_POST['weight_kg'] ?? ''));
                $weight = $weightRaw !== '' && is_numeric($weightRaw) ? round((float) $weightRaw, 2) : null;
                $vet = trim((string) ($_POST['veterinarian'] ?? 'Dr. Maya Patel'));
                $followUp = trim((string) ($_POST['follow_up_date'] ?? ''));
                $notes = trim((string) ($_POST['notes'] ?? ''));

                if ($petId <= 0 || $visitDate === '' || $diagnosis === '' || $treatment === '') {
                    $errors[] = 'Pet, visit date, diagnosis, and treatment are required.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO medical_records
                         (pet_id, user_id, visit_date, record_type, diagnosis, treatment, medication, weight_kg, veterinarian, follow_up_date, notes)
                         VALUES
                         (:pid, :uid, :vdate, :rtype, :diag, :treat, :med, :weight, :vet, :fup, :notes)'
                    );
                    $stmt->execute([
                        ':pid'    => $petId,
                        ':uid'    => $userId,
                        ':vdate'  => $visitDate,
                        ':rtype'  => in_array($recType, $recordTypes, true) ? $recType : 'Checkup',
                        ':diag'   => $diagnosis,
                        ':treat'  => $treatment,
                        ':med'    => $medication !== '' ? $medication : null,
                        ':weight' => $weight,
                        ':vet'    => $vet !== '' ? $vet : 'Dr. Maya Patel',
                        ':fup'    => $followUp !== '' ? $followUp : null,
                        ':notes'  => $notes !== '' ? $notes : null,
                    ]);
                    set_flash('success', 'Medical record added.');
                    redirect_to('admin/manage-health.php#medical');
                }
            } elseif ($action === 'delete_medical') {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
                if ($id > 0) {
                    $pdo->prepare('DELETE FROM medical_records WHERE id = :id')->execute([':id' => $id]);
                    set_flash('info', 'Medical record removed.');
                    redirect_to('admin/manage-health.php#medical');
                }
            }
        }
    }

    $pets = $pdo->query('SELECT id, name, category FROM pets ORDER BY name ASC')->fetchAll();
    $users = $pdo->query('SELECT id, full_name FROM users ORDER BY full_name ASC')->fetchAll();

    $vaccinations = $pdo->query(
        'SELECT v.*, p.name AS pet_name, u.full_name AS owner_name
         FROM vaccinations v
         INNER JOIN pets p ON p.id = v.pet_id
         LEFT JOIN users u ON u.id = v.user_id
         ORDER BY v.date_administered DESC'
    )->fetchAll();

    $medicalRecords = $pdo->query(
        'SELECT m.*, p.name AS pet_name, u.full_name AS owner_name
         FROM medical_records m
         INNER JOIN pets p ON p.id = m.pet_id
         LEFT JOIN users u ON u.id = m.user_id
         ORDER BY m.visit_date DESC'
    )->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $pets = [];
    $users = [];
    $vaccinations = [];
    $medicalRecords = [];
}

$pageTitle = 'Manage Health & Vaccines';
$adminHeading = 'Health & Vaccination Records';
$adminSubheading = 'Maintain complete immunization histories and veterinary treatment logs';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<!-- VACCINATIONS -->
<div class="pn-card p-4 mb-4">
    <h2 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-shield-plus text-mint me-2"></i>Add Vaccination Record</h2>
    <form method="post" action="<?= e(app_url('admin/manage-health.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_vaccination">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Pet *</label>
                <select name="pet_id" class="form-select" required>
                    <?php foreach ($pets as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e((string) $p['name']) ?> (<?= e((string) $p['category']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Pet Parent (optional)</label>
                <select name="user_id" class="form-select">
                    <option value="">Shelter Pet (Unassigned)</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Vaccine Name *</label>
                <input type="text" name="vaccine_name" class="form-control" placeholder="e.g. Rabies, DHPP" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Dose</label>
                <input type="text" name="dose_number" class="form-control" value="Dose 1">
            </div>
            <div class="col-md-3">
                <label class="form-label">Date Administered *</label>
                <input type="date" name="date_administered" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Next Due Date</label>
                <input type="date" name="next_due_date" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Veterinarian</label>
                <input type="text" name="veterinarian" class="form-control" value="Dr. Maya Patel">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach ($vaccStatuses as $st): ?>
                        <option value="<?= e($st) ?>"><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Batch Number</label>
                <input type="text" name="batch_number" class="form-control" placeholder="Optional">
            </div>
            <div class="col-md-6">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control" placeholder="Optional observation">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn pn-btn-mint w-100">Add Vaccine</button>
            </div>
        </div>
    </form>
</div>

<div class="pn-table-wrap mb-5">
    <div class="p-4 pb-2"><h3 class="h5 fw-bold pn-heading-font mb-0">Vaccination Logs (<?= count($vaccinations) ?>)</h3></div>
    <div class="table-responsive">
        <table class="table pn-table">
            <thead>
                <tr><th>Pet</th><th>Vaccine & Dose</th><th>Given / Next</th><th>Vet</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($vaccinations as $v): ?>
                    <tr>
                        <td class="small">
                            <div class="fw-bold"><?= e((string) $v['pet_name']) ?></div>
                            <small class="text-muted"><?= e((string) ($v['owner_name'] ?: 'Shelter')) ?></small>
                        </td>
                        <td class="small"><strong><?= e((string) $v['vaccine_name']) ?></strong><br><?= e((string) ($v['dose_number'] ?? '')) ?></td>
                        <td class="small"><?= e(format_date((string) $v['date_administered'])) ?><br><small class="text-muted">Due: <?= e(format_date($v['next_due_date'] ?? null)) ?></small></td>
                        <td class="small"><?= e((string) $v['veterinarian']) ?></td>
                        <td><span class="pn-badge <?= e(status_badge_class((string) $v['status'])) ?>"><?= e((string) $v['status']) ?></span></td>
                        <td>
                            <form method="post" action="<?= e(app_url('admin/manage-health.php')) ?>" class="js-confirm-form" data-confirm="Delete this vaccination record?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_vaccination">
                                <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                <button type="submit" class="btn btn-sm pn-btn-outline text-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MEDICAL RECORDS -->
<div class="pn-card p-4 mb-4" id="medical">
    <h2 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-clipboard2-pulse text-lavender me-2"></i>Add Medical Record</h2>
    <form method="post" action="<?= e(app_url('admin/manage-health.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_medical">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Pet *</label>
                <select name="pet_id" class="form-select" required>
                    <?php foreach ($pets as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e((string) $p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Pet Parent (optional)</label>
                <select name="user_id" class="form-select">
                    <option value="">Shelter Pet (Unassigned)</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Visit Date *</label>
                <input type="date" name="visit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Record Type</label>
                <select name="record_type" class="form-select">
                    <?php foreach ($recordTypes as $rt): ?>
                        <option value="<?= e($rt) ?>"><?= e($rt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Diagnosis *</label>
                <input type="text" name="diagnosis" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Medication</label>
                <input type="text" name="medication" class="form-control" placeholder="Optional">
            </div>
            <div class="col-12">
                <label class="form-label">Treatment *</label>
                <textarea name="treatment" rows="2" class="form-control" required></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label">Weight (kg)</label>
                <input type="number" step="0.01" name="weight_kg" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Veterinarian</label>
                <input type="text" name="veterinarian" class="form-control" value="Dr. Maya Patel">
            </div>
            <div class="col-md-3">
                <label class="form-label">Follow-up Date</label>
                <input type="date" name="follow_up_date" class="form-control">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn pn-btn-lavender w-100">Add Record</button>
            </div>
        </div>
    </form>
</div>

<div class="pn-table-wrap">
    <div class="p-4 pb-2"><h3 class="h5 fw-bold pn-heading-font mb-0">Medical History Logs (<?= count($medicalRecords) ?>)</h3></div>
    <div class="table-responsive">
        <table class="table pn-table">
            <thead>
                <tr><th>Date</th><th>Pet</th><th>Type</th><th>Diagnosis & Treatment</th><th>Vet</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($medicalRecords as $m): ?>
                    <tr>
                        <td class="small"><?= e(format_date((string) $m['visit_date'])) ?></td>
                        <td class="small">
                            <div class="fw-bold"><?= e((string) $m['pet_name']) ?></div>
                            <small class="text-muted"><?= e((string) ($m['owner_name'] ?: 'Shelter')) ?></small>
                        </td>
                        <td><span class="pn-badge pn-badge-cream"><?= e((string) $m['record_type']) ?></span></td>
                        <td class="small"><strong><?= e((string) $m['diagnosis']) ?></strong><br><span class="text-muted"><?= e((string) $m['treatment']) ?></span></td>
                        <td class="small"><?= e((string) $m['veterinarian']) ?></td>
                        <td>
                            <form method="post" action="<?= e(app_url('admin/manage-health.php')) ?>" class="js-confirm-form" data-confirm="Delete this medical record?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_medical">
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn btn-sm pn-btn-outline text-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
