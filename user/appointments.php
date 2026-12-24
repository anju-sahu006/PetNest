<?php
/**
 * PetNest - Veterinary Appointments Booking & Tracking
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$allowedServices = [
    'General Checkup',
    'Vaccination',
    'Dental Care',
    'Grooming & Hygiene',
    'Nutrition Consultation',
    'Spay/Neuter Consultation',
    'Emergency Follow-up',
    'Deworming',
];
$vets = ['Dr. Maya Patel', 'Dr. Kabir Mehta', 'Dr. Ananya Rao'];
$errors = [];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired. Please refresh and try again.';
        } else {
            $action = (string) ($_POST['action'] ?? 'book');

            if ($action === 'cancel') {
                $apptId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT) ?: 0;
                if ($apptId > 0) {
                    $cStmt = $pdo->prepare(
                        "UPDATE appointments
                         SET status = 'Cancelled'
                         WHERE id = :id AND user_id = :uid AND status IN ('Scheduled', 'Confirmed')"
                    );
                    $cStmt->execute([':id' => $apptId, ':uid' => (int) $user['id']]);
                    set_flash('info', 'Appointment cancelled.');
                    redirect_to('user/appointments.php');
                }
            } else {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: null;
                $petName = trim((string) ($_POST['pet_name'] ?? ''));
                $petType = trim((string) ($_POST['pet_type'] ?? 'Dog'));
                $service = trim((string) ($_POST['service_type'] ?? ''));
                $vetName = trim((string) ($_POST['vet_name'] ?? $vets[0]));
                $apptDate = trim((string) ($_POST['appointment_date'] ?? ''));
                $apptTime = trim((string) ($_POST['appointment_time'] ?? ''));
                $notes = trim((string) ($_POST['notes'] ?? ''));

                if ($petId !== null && $petId > 0) {
                    $pCheck = $pdo->prepare('SELECT id, name, category FROM pets WHERE id = :id LIMIT 1');
                    $pCheck->execute([':id' => $petId]);
                    $pRow = $pCheck->fetch();
                    if ($pRow) {
                        if ($petName === '') {
                            $petName = (string) $pRow['name'];
                        }
                        $petType = (string) $pRow['category'];
                    } else {
                        $petId = null;
                    }
                }

                if (strlen($petName) < 1 || strlen($petName) > 100) {
                    $errors[] = 'Please enter your pet\'s name.';
                }
                if (!in_array($service, $allowedServices, true)) {
                    $errors[] = 'Please choose a valid veterinary service.';
                }
                if (!in_array($vetName, $vets, true)) {
                    $vetName = $vets[0];
                }
                $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $apptDate);
                if (!$dateObj || $apptDate < date('Y-m-d')) {
                    $errors[] = 'Please choose today or a future date for your appointment.';
                }
                if (!preg_match('/^\d{2}:\d{2}$/', $apptTime)) {
                    $errors[] = 'Please select a valid appointment time.';
                }

                if (empty($errors)) {
                    $ins = $pdo->prepare(
                        "INSERT INTO appointments
                         (user_id, pet_id, pet_name, pet_type, service_type, vet_name, appointment_date, appointment_time, notes, status)
                         VALUES
                         (:uid, :pid, :pname, :ptype, :service, :vet, :adate, :atime, :notes, 'Scheduled')"
                    );
                    $ins->execute([
                        ':uid'     => (int) $user['id'],
                        ':pid'     => $petId,
                        ':pname'   => $petName,
                        ':ptype'   => $petType,
                        ':service' => $service,
                        ':vet'     => $vetName,
                        ':adate'   => $apptDate,
                        ':atime'   => $apptTime . ':00',
                        ':notes'   => $notes !== '' ? $notes : null,
                    ]);
                    set_flash('success', 'Your veterinary appointment for ' . $petName . ' is booked!');
                    redirect_to('user/appointments.php');
                }
            }
        }
    }

    // Load pets associated with user for convenience dropdown
    $petsStmt = $pdo->prepare(
        "SELECT DISTINCT p.id, p.name, p.category
         FROM pets p
         LEFT JOIN adoption_applications a ON a.pet_id = p.id AND a.user_id = :uid
         WHERE a.status IN ('Approved', 'Under Review', 'Pending')
         ORDER BY p.name ASC"
    );
    $petsStmt->execute([':uid' => (int) $user['id']]);
    $userPets = $petsStmt->fetchAll();

    // Load user's appointments
    $listStmt = $pdo->prepare(
        'SELECT * FROM appointments WHERE user_id = :uid ORDER BY appointment_date DESC, appointment_time DESC'
    );
    $listStmt->execute([':uid' => (int) $user['id']]);
    $appointments = $listStmt->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $userPets = [];
    $appointments = [];
}

$pageTitle = 'Veterinary Appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="mb-3">
            <h1 class="h2 fw-bold pn-heading-font mb-1">Veterinary Appointments</h1>
            <p class="text-muted mb-0">Schedule gentle checkups, vaccinations, dental care, or grooming with our caring vets.</p>
        </div>

        <?php require_once __DIR__ . '/../includes/user_nav.php'; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger pn-alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Booking Form -->
            <div class="col-lg-5">
                <div class="pn-card p-4">
                    <h2 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-calendar2-plus text-mint me-2"></i>Book New Visit</h2>
                    <form method="post" action="<?= e(app_url('user/appointments.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="book">

                        <?php if (!empty($userPets)): ?>
                            <div class="mb-3">
                                <label for="pet_id" class="form-label">Select PetNest Pet (optional)</label>
                                <select id="pet_id" name="pet_id" class="form-select">
                                    <option value="">-- Or type your pet's name below --</option>
                                    <?php foreach ($userPets as $up): ?>
                                        <option value="<?= (int) $up['id'] ?>"><?= e((string) $up['name']) ?> (<?= e((string) $up['category']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-7">
                                <label for="pet_name" class="form-label">Pet Name *</label>
                                <input type="text" id="pet_name" name="pet_name" class="form-control"
                                       value="<?= e((string) ($_POST['pet_name'] ?? '')) ?>" placeholder="e.g. Mochi" required>
                            </div>
                            <div class="col-5">
                                <label for="pet_type" class="form-label">Pet Type</label>
                                <select id="pet_type" name="pet_type" class="form-select">
                                    <?php foreach (['Dog', 'Cat', 'Rabbit', 'Bird', 'Small Pet'] as $t): ?>
                                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="service_type" class="form-label">Service *</label>
                                <select id="service_type" name="service_type" class="form-select" required>
                                    <?php foreach ($allowedServices as $srv): ?>
                                        <option value="<?= e($srv) ?>"><?= e($srv) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="vet_name" class="form-label">Preferred Veterinarian</label>
                                <select id="vet_name" name="vet_name" class="form-select">
                                    <?php foreach ($vets as $v): ?>
                                        <option value="<?= e($v) ?>"><?= e($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label for="appointment_date" class="form-label">Date *</label>
                                <input type="date" id="appointment_date" name="appointment_date" class="form-control"
                                       value="<?= e((string) ($_POST['appointment_date'] ?? date('Y-m-d', strtotime('+2 days')))) ?>" required>
                            </div>
                            <div class="col-6">
                                <label for="appointment_time" class="form-label">Time *</label>
                                <input type="time" id="appointment_time" name="appointment_time" class="form-control"
                                       value="<?= e((string) ($_POST['appointment_time'] ?? '10:30')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label">Notes / Symptoms</label>
                                <textarea id="notes" name="notes" rows="3" class="form-control" placeholder="Anything our vet should know?"></textarea>
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn pn-btn-mint btn-lg">
                                    <i class="bi bi-calendar2-check-fill me-2"></i>Confirm Booking
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Appointments List -->
            <div class="col-lg-7">
                <div class="pn-table-wrap">
                    <div class="p-4 pb-2">
                        <h2 class="h5 fw-bold pn-heading-font mb-0"><i class="bi bi-list-check text-lavender me-2"></i>My Appointments</h2>
                    </div>
                    <?php if (!empty($appointments)): ?>
                        <div class="table-responsive">
                            <table class="table pn-table">
                                <thead>
                                    <tr>
                                        <th>Pet</th>
                                        <th>Service & Vet</th>
                                        <th>When</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $ap): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= e((string) $ap['pet_name']) ?></div>
                                                <small class="text-muted"><?= e((string) $ap['pet_type']) ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= e((string) $ap['service_type']) ?></div>
                                                <small class="text-muted"><?= e((string) $ap['vet_name']) ?></small>
                                                <?php if (!empty($ap['admin_notes'])): ?>
                                                    <div class="small text-lavender mt-1"><i class="bi bi-chat-dots me-1"></i><?= e((string) $ap['admin_notes']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div class="fw-semibold"><?= e(format_date((string) $ap['appointment_date'])) ?></div>
                                                <small class="text-muted"><?= e(format_time((string) $ap['appointment_time'])) ?></small>
                                            </td>
                                            <td><span class="pn-badge <?= e(status_badge_class((string) $ap['status'])) ?>"><?= e((string) $ap['status']) ?></span></td>
                                            <td>
                                                <?php if (in_array((string) $ap['status'], ['Scheduled', 'Confirmed'], true)): ?>
                                                    <form method="post" action="<?= e(app_url('user/appointments.php')) ?>" class="js-confirm-form" data-confirm="Cancel this appointment?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="appointment_id" value="<?= (int) $ap['id'] ?>">
                                                        <button type="submit" class="btn btn-sm pn-btn-outline text-danger">Cancel</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted small">
                            No veterinary appointments yet. Book your first checkup using the form!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
