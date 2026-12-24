<?php
/**
 * PetNest - User Vaccination & Medical Records Viewer
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$vaccinations = [];
$medicalRecords = [];
$dbError = null;

try {
    $pdo = get_db();
    $uid = (int) $user['id'];

    // Records belonging directly to user OR to pets they have an approved/active application for
    $vStmt = $pdo->prepare(
        "SELECT DISTINCT v.*, p.name AS pet_name, p.breed, p.category
         FROM vaccinations v
         INNER JOIN pets p ON p.id = v.pet_id
         LEFT JOIN adoption_applications a ON a.pet_id = p.id AND a.user_id = :uid_app
         WHERE v.user_id = :uid_direct OR a.status IN ('Approved', 'Under Review', 'Pending')
         ORDER BY v.date_administered DESC"
    );
    $vStmt->execute([':uid_app' => $uid, ':uid_direct' => $uid]);
    $vaccinations = $vStmt->fetchAll();

    $mStmt = $pdo->prepare(
        "SELECT DISTINCT m.*, p.name AS pet_name, p.breed, p.category
         FROM medical_records m
         INNER JOIN pets p ON p.id = m.pet_id
         LEFT JOIN adoption_applications a ON a.pet_id = p.id AND a.user_id = :uid_app
         WHERE m.user_id = :uid_direct OR a.status IN ('Approved', 'Under Review', 'Pending')
         ORDER BY m.visit_date DESC"
    );
    $mStmt->execute([':uid_app' => $uid, ':uid_direct' => $uid]);
    $medicalRecords = $mStmt->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'Healthcare & Vaccination Records';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-3 gap-2">
            <div>
                <h1 class="h2 fw-bold pn-heading-font mb-1">Healthcare & Vaccination Records</h1>
                <p class="text-muted mb-0">View immunization dates, diagnoses, treatments, and vet follow-ups for your pets.</p>
            </div>
            <a href="<?= e(app_url('user/appointments.php')) ?>" class="btn pn-btn-mint btn-sm">
                <i class="bi bi-calendar2-plus me-1"></i> Book Follow-Up
            </a>
        </div>

        <?php require_once __DIR__ . '/../includes/user_nav.php'; ?>

        <?php if ($dbError !== null): ?>
            <div class="alert alert-danger pn-alert"><?= e($dbError) ?></div>
        <?php endif; ?>

        <!-- Vaccination Records -->
        <div class="pn-table-wrap mb-4">
            <div class="p-4 pb-2 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold pn-heading-font mb-0"><i class="bi bi-shield-plus text-mint me-2"></i>Vaccination Records</h2>
                <span class="pn-badge pn-badge-mint"><?= count($vaccinations) ?> records</span>
            </div>
            <?php if (!empty($vaccinations)): ?>
                <div class="table-responsive">
                    <table class="table pn-table">
                        <thead>
                            <tr>
                                <th>Pet</th>
                                <th>Vaccine</th>
                                <th>Dose</th>
                                <th>Date Given</th>
                                <th>Next Due</th>
                                <th>Veterinarian</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vaccinations as $v): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= e((string) $v['pet_name']) ?></div>
                                        <small class="text-muted"><?= e((string) $v['category']) ?></small>
                                    </td>
                                    <td class="fw-semibold"><?= e((string) $v['vaccine_name']) ?></td>
                                    <td><?= e((string) ($v['dose_number'] ?? '—')) ?></td>
                                    <td><?= e(format_date((string) $v['date_administered'])) ?></td>
                                    <td><?= e(format_date($v['next_due_date'] ?? null)) ?></td>
                                    <td><?= e((string) $v['veterinarian']) ?></td>
                                    <td><span class="pn-badge <?= e(status_badge_class((string) $v['status'])) ?>"><?= e((string) $v['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 text-center text-muted small">
                    No vaccination records linked to your account yet. Once you apply for or adopt a pet, their full records appear here automatically.
                </div>
            <?php endif; ?>
        </div>

        <!-- Medical History -->
        <div class="pn-table-wrap">
            <div class="p-4 pb-2 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold pn-heading-font mb-0"><i class="bi bi-clipboard2-pulse text-lavender me-2"></i>Medical History & Treatments</h2>
                <span class="pn-badge pn-badge-lavender"><?= count($medicalRecords) ?> records</span>
            </div>
            <?php if (!empty($medicalRecords)): ?>
                <div class="table-responsive">
                    <table class="table pn-table">
                        <thead>
                            <tr>
                                <th>Visit Date</th>
                                <th>Pet</th>
                                <th>Type</th>
                                <th>Diagnosis & Treatment</th>
                                <th>Medication</th>
                                <th>Vet / Follow-up</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($medicalRecords as $m): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e(format_date((string) $m['visit_date'])) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= e((string) $m['pet_name']) ?></div>
                                        <small class="text-muted"><?= e((string) $m['breed']) ?></small>
                                    </td>
                                    <td><span class="pn-badge pn-badge-cream"><?= e((string) $m['record_type']) ?></span></td>
                                    <td class="small">
                                        <div class="fw-bold"><?= e((string) $m['diagnosis']) ?></div>
                                        <div class="text-muted"><?= e((string) $m['treatment']) ?></div>
                                    </td>
                                    <td class="small"><?= e((string) ($m['medication'] ?: '—')) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= e((string) $m['veterinarian']) ?></div>
                                        <small class="text-muted">Next: <?= e(format_date($m['follow_up_date'] ?? null)) ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 text-center text-muted small">
                    No medical records linked to your account yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
