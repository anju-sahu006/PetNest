<?php
/**
 * PetNest Admin - Manage Veterinary Appointments
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$allowedStatuses = ['Scheduled', 'Confirmed', 'Completed', 'Cancelled'];
$errors = [];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired.';
        } else {
            $action = (string) ($_POST['action'] ?? 'update');
            $apptId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT) ?: 0;

            if ($action === 'delete' && $apptId > 0) {
                $del = $pdo->prepare('DELETE FROM appointments WHERE id = :id');
                $del->execute([':id' => $apptId]);
                set_flash('info', 'Appointment removed.');
                redirect_to('admin/manage-appointments.php');
            } elseif ($apptId > 0) {
                $status = trim((string) ($_POST['status'] ?? 'Scheduled'));
                $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));
                if (!in_array($status, $allowedStatuses, true)) {
                    $status = 'Scheduled';
                }
                $uStmt = $pdo->prepare('UPDATE appointments SET status = :status, admin_notes = :notes WHERE id = :id');
                $uStmt->execute([
                    ':status' => $status,
                    ':notes'  => $adminNotes !== '' ? $adminNotes : null,
                    ':id'     => $apptId,
                ]);
                set_flash('success', 'Appointment status updated.');
                redirect_to('admin/manage-appointments.php');
            }
        }
    }

    $appointments = $pdo->query(
        'SELECT a.*, u.full_name, u.email
         FROM appointments a
         INNER JOIN users u ON u.id = a.user_id
         ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    )->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $appointments = [];
}

$pageTitle = 'Manage Appointments';
$adminHeading = 'Veterinary Appointments';
$adminSubheading = 'Confirm, complete, and leave caring vet notes for pet parent visits';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<div class="pn-table-wrap">
    <div class="p-4 pb-2">
        <h2 class="h5 fw-bold pn-heading-font mb-0">All Appointments (<?= count($appointments) ?>)</h2>
    </div>
    <?php if (!empty($appointments)): ?>
        <div class="table-responsive">
            <table class="table pn-table">
                <thead>
                    <tr>
                        <th>Pet & Owner</th>
                        <th>Service & Vet</th>
                        <th>When</th>
                        <th>Update Status & Notes</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $ap): ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold"><?= e((string) $ap['pet_name']) ?> (<?= e((string) $ap['pet_type']) ?>)</div>
                                <div class="text-muted"><?= e((string) $ap['full_name']) ?></div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e((string) $ap['service_type']) ?></div>
                                <small class="text-muted"><?= e((string) $ap['vet_name']) ?></small>
                                <?php if (!empty($ap['notes'])): ?>
                                    <div class="text-muted mt-1"><em>“<?= e((string) $ap['notes']) ?>”</em></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e(format_date((string) $ap['appointment_date'])) ?></div>
                                <small class="text-muted"><?= e(format_time((string) $ap['appointment_time'])) ?></small>
                            </td>
                            <td style="min-width:250px;">
                                <form method="post" action="<?= e(app_url('admin/manage-appointments.php')) ?>" class="d-flex flex-column gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $ap['id'] ?>">
                                    <div class="d-flex gap-2">
                                        <select name="status" class="form-select form-select-sm">
                                            <?php foreach ($allowedStatuses as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $ap['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm pn-btn-mint">Save</button>
                                    </div>
                                    <input type="text" name="admin_notes" class="form-control form-control-sm" value="<?= e((string) ($ap['admin_notes'] ?? '')) ?>" placeholder="Clinic note for pet parent">
                                </form>
                            </td>
                            <td>
                                <form method="post" action="<?= e(app_url('admin/manage-appointments.php')) ?>" class="js-confirm-form" data-confirm="Delete this appointment record?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $ap['id'] ?>">
                                    <button type="submit" class="btn btn-sm pn-btn-outline text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="p-4 text-center text-muted small">No veterinary appointments booked yet.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
