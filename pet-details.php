<?php
/**
 * PetNest - Individual Pet Details & Adoption Application Form
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$petId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($petId <= 0) {
    set_flash('warning', 'Please pick a pet from our adoption directory.');
    redirect_to('adopt.php');
}

$user = current_user();
$pet = null;
$vaccinations = [];
$existingApplication = null;
$errors = [];

try {
    $pdo = get_db();

    $stmt = $pdo->prepare('SELECT * FROM pets WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $petId]);
    $pet = $stmt->fetch() ?: null;

    if ($pet === null) {
        set_flash('danger', 'Sorry, we could not find that pet profile.');
        redirect_to('adopt.php');
    }

    // Load vaccination records for this pet
    $vStmt = $pdo->prepare(
        'SELECT vaccine_name, dose_number, date_administered, next_due_date, veterinarian, status
         FROM vaccinations
         WHERE pet_id = :pet_id
         ORDER BY date_administered DESC'
    );
    $vStmt->execute([':pet_id' => $petId]);
    $vaccinations = $vStmt->fetchAll();

    // Check if logged-in user already has an active application for this pet
    if ($user !== null) {
        $dupStmt = $pdo->prepare(
            "SELECT id, status, created_at
             FROM adoption_applications
             WHERE user_id = :user_id
               AND pet_id = :pet_id
               AND status IN ('Pending', 'Under Review', 'Approved')
             ORDER BY created_at DESC
             LIMIT 1"
        );
        $dupStmt->execute([
            ':user_id' => (int) $user['id'],
            ':pet_id'  => $petId,
        ]);
        $existingApplication = $dupStmt->fetch() ?: null;
    }

    // Handle Adoption Application Submission
    if (is_post()) {
        if ($user === null) {
            set_flash('warning', 'Please log in to submit an adoption application.');
            redirect_to('login.php?next=' . urlencode('pet-details.php?id=' . $petId));
        }

        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please refresh and try again.';
        }

        if (($pet['adoption_status'] ?? '') !== 'Available') {
            $errors[] = 'This pet is not currently available for new adoption applications.';
        }

        if ($existingApplication !== null) {
            $errors[] = 'You already have an active adoption application (' . $existingApplication['status'] . ') for ' . $pet['name'] . '.';
        }

        $phone = trim((string) ($_POST['applicant_phone'] ?? ''));
        $address = trim((string) ($_POST['applicant_address'] ?? ''));
        $housingType = trim((string) ($_POST['housing_type'] ?? 'Apartment'));
        $hasOtherPets = !empty($_POST['has_other_pets']) ? 1 : 0;
        $otherPetsDetails = trim((string) ($_POST['other_pets_details'] ?? ''));
        $householdMembers = (int) ($_POST['household_members'] ?? 1);
        $experienceLevel = trim((string) ($_POST['experience_level'] ?? 'First-Time Owner'));
        $reason = trim((string) ($_POST['reason_for_adoption'] ?? ''));

        $allowedHousing = ['House with Yard', 'House without Yard', 'Apartment', 'Townhouse', 'Other'];
        $allowedExp = ['First-Time Owner', 'Some Experience', 'Experienced'];

        if (strlen($phone) < 7 || strlen($phone) > 30) {
            $errors[] = 'Please enter a valid contact phone number.';
        }
        if (strlen($address) < 8 || strlen($address) > 255) {
            $errors[] = 'Please provide your full home address.';
        }
        if (!in_array($housingType, $allowedHousing, true)) {
            $errors[] = 'Please select a valid housing type.';
        }
        if ($householdMembers < 1 || $householdMembers > 25) {
            $errors[] = 'Household members must be between 1 and 25.';
        }
        if (!in_array($experienceLevel, $allowedExp, true)) {
            $errors[] = 'Please select a valid experience level.';
        }
        if (strlen($reason) < 20) {
            $errors[] = 'Please share at least a short sentence (20+ characters) about why you would love to adopt ' . $pet['name'] . '.';
        }

        if (empty($errors)) {
            // Re-check inside transaction to avoid race-condition duplicates
            $pdo->beginTransaction();
            $check = $pdo->prepare(
                "SELECT id FROM adoption_applications
                 WHERE user_id = :uid AND pet_id = :pid
                   AND status IN ('Pending', 'Under Review', 'Approved')
                 LIMIT 1 FOR UPDATE"
            );
            $check->execute([':uid' => (int) $user['id'], ':pid' => $petId]);

            if ($check->fetch()) {
                $pdo->rollBack();
                $errors[] = 'You already have an active adoption application for this pet.';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO adoption_applications
                     (user_id, pet_id, applicant_phone, applicant_address, housing_type, has_other_pets, other_pets_details, household_members, experience_level, reason_for_adoption, status)
                     VALUES
                     (:user_id, :pet_id, :phone, :address, :housing, :other_pets, :other_details, :members, :experience, :reason, 'Pending')"
                );
                $insert->execute([
                    ':user_id'       => (int) $user['id'],
                    ':pet_id'        => $petId,
                    ':phone'         => $phone,
                    ':address'       => $address,
                    ':housing'       => $housingType,
                    ':other_pets'    => $hasOtherPets,
                    ':other_details' => $hasOtherPets ? ($otherPetsDetails ?: null) : null,
                    ':members'       => $householdMembers,
                    ':experience'    => $experienceLevel,
                    ':reason'        => $reason,
                ]);
                $pdo->commit();

                set_flash('success', 'Yay! Your adoption application for ' . $pet['name'] . ' has been submitted. You can track its status anytime here.');
                redirect_to('user/my-adoptions.php');
            }
        }
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $errors[] = $e->getMessage();
}

$pageTitle = $pet ? 'Meet ' . $pet['name'] : 'Pet Details';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-cream btn-sm mb-4">
            <i class="bi bi-arrow-left me-1"></i> Back to All Pets
        </a>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger pn-alert mb-4">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($pet !== null): ?>
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <img src="<?= e(pet_photo_url((string) $pet['photo_path'])) ?>"
                             alt="<?= e((string) $pet['name']) ?> — <?= e((string) $pet['breed']) ?>"
                             class="pn-detail-photo"
                             <?= pet_photo_fallback_attrs() ?>>
                        <span class="pn-badge <?= e(status_badge_class((string) $pet['adoption_status'])) ?> position-absolute"
                              style="top:18px;left:18px;font-size:0.9rem;padding:0.45rem 1rem;">
                            <?= e((string) $pet['adoption_status']) ?>
                        </span>
                    </div>

                    <!-- Quick Health Badges -->
                    <div class="pn-card p-4 mt-4">
                        <h3 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-shield-heart text-mint me-2"></i>Health & Readiness</h3>
                        <div class="d-flex flex-column gap-2 small">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-semibold">Vaccination Status</span>
                                <span class="pn-badge <?= e(status_badge_class((string) $pet['vaccination_status'])) ?>">
                                    <?= e((string) $pet['vaccination_status']) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-semibold">Neutered / Spayed</span>
                                <span class="fw-bold"><?= !empty($pet['neutered_spayed']) ? 'Yes ✓' : 'Not yet' ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-semibold">Microchipped</span>
                                <span class="fw-bold"><?= !empty($pet['microchipped']) ? 'Yes ✓' : 'Not yet' ?></span>
                            </div>
                            <?php if ($pet['weight_kg'] !== null): ?>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted fw-semibold">Weight</span>
                                    <span class="fw-bold"><?= e((string) $pet['weight_kg']) ?> kg</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($pet['health_info'])): ?>
                            <hr class="my-3 opacity-10">
                            <p class="small text-muted mb-0"><strong>Vet Notes:</strong> <?= e((string) $pet['health_info']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="pn-card p-4 p-lg-5 mb-4">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="pn-badge pn-badge-pink"><?= e((string) $pet['category']) ?></span>
                            <span class="pn-badge pn-badge-lavender"><?= e((string) $pet['age_group']) ?></span>
                            <span class="pn-badge pn-badge-cream"><?= e((string) $pet['size']) ?></span>
                        </div>
                        <h1 class="display-6 fw-bold pn-heading-font mb-1"><?= e((string) $pet['name']) ?></h1>
                        <p class="text-muted fw-semibold mb-4"><?= e((string) $pet['breed']) ?><?= !empty($pet['color']) ? ' &middot; ' . e((string) $pet['color']) : '' ?></p>

                        <div class="row g-3 mb-4">
                            <div class="col-6 col-sm-3">
                                <div class="bg-cream rounded-4 p-3 text-center">
                                    <small class="text-muted d-block fw-semibold">Age</small>
                                    <strong><?= e(format_pet_age((int) $pet['age_months'])) ?></strong>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bg-cream rounded-4 p-3 text-center">
                                    <small class="text-muted d-block fw-semibold">Gender</small>
                                    <strong><?= e((string) $pet['gender']) ?></strong>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bg-cream rounded-4 p-3 text-center">
                                    <small class="text-muted d-block fw-semibold">Size</small>
                                    <strong><?= e((string) $pet['size']) ?></strong>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bg-cream rounded-4 p-3 text-center">
                                    <small class="text-muted d-block fw-semibold">Category</small>
                                    <strong><?= e((string) $pet['category']) ?></strong>
                                </div>
                            </div>
                        </div>

                        <h2 class="h5 fw-bold pn-heading-font mb-2">About <?= e((string) $pet['name']) ?></h2>
                        <p class="text-muted mb-3"><?= nl2br(e((string) $pet['description'])) ?></p>

                        <?php if (!empty($pet['personality'])): ?>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <?php foreach (explode(',', (string) $pet['personality']) as $trait): ?>
                                    <span class="pn-badge pn-badge-yellow"><i class="bi bi-stars"></i> <?= e(trim($trait)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Vaccination History -->
                    <?php if (!empty($vaccinations)): ?>
                        <div class="pn-card p-4 mb-4">
                            <h2 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-journal-medical text-lavender me-2"></i>Vaccination History</h2>
                            <div class="table-responsive">
                                <table class="table table-sm pn-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Vaccine</th>
                                            <th>Dose</th>
                                            <th>Given</th>
                                            <th>Next Due</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vaccinations as $v): ?>
                                            <tr>
                                                <td class="fw-bold"><?= e((string) $v['vaccine_name']) ?></td>
                                                <td><?= e((string) ($v['dose_number'] ?? '—')) ?></td>
                                                <td><?= e(format_date((string) $v['date_administered'])) ?></td>
                                                <td><?= e(format_date($v['next_due_date'] ?? null)) ?></td>
                                                <td><span class="pn-badge <?= e(status_badge_class((string) $v['status'])) ?>"><?= e((string) $v['status']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Adoption Application Box -->
                    <div class="pn-card p-4 p-lg-5" id="apply-form">
                        <h2 class="h4 fw-bold pn-heading-font mb-2">
                            <i class="bi bi-heart-fill text-pink me-2"></i>Adopt <?= e((string) $pet['name']) ?>
                        </h2>

                        <?php if (($pet['adoption_status'] ?? '') !== 'Available'): ?>
                            <div class="alert alert-info pn-alert mb-0 mt-3">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                <?= e((string) $pet['name']) ?> is currently marked as <strong><?= e((string) $pet['adoption_status']) ?></strong>.
                                <a href="<?= e(app_url('adopt.php')) ?>" class="alert-link">Browse other available pets!</a>
                            </div>
                        <?php elseif ($user === null): ?>
                            <p class="text-muted mb-3">Create a free PetNest account or log in to apply to adopt <?= e((string) $pet['name']) ?> and track your application live.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="<?= e(app_url('login.php?next=' . urlencode('pet-details.php?id=' . $petId))) ?>" class="btn pn-btn-primary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>Log In to Apply
                                </a>
                                <a href="<?= e(app_url('register.php')) ?>" class="btn pn-btn-outline">
                                    <i class="bi bi-person-plus me-1"></i>Create Account
                                </a>
                            </div>
                        <?php elseif ($existingApplication !== null): ?>
                            <div class="alert alert-success pn-alert mt-3 mb-0">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                You already have an active application for <?= e((string) $pet['name']) ?>!
                                Current status: <strong><?= e((string) $existingApplication['status']) ?></strong>
                                (submitted <?= e(format_date((string) $existingApplication['created_at'])) ?>).
                                <div class="mt-2">
                                    <a href="<?= e(app_url('user/my-adoptions.php')) ?>" class="btn pn-btn-mint btn-sm">Track My Application</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-4">Tell us a bit about your home so our team can make sure <?= e((string) $pet['name']) ?> is a wonderful fit.</p>
                            <form method="post" action="<?= e(app_url('pet-details.php?id=' . $petId)) ?>" novalidate>
                                <?= csrf_field() ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="applicant_phone" class="form-label">Phone Number *</label>
                                        <input type="text" id="applicant_phone" name="applicant_phone" class="form-control"
                                               value="<?= e((string) ($_POST['applicant_phone'] ?? ($user['phone'] ?? ''))) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="housing_type" class="form-label">Housing Type *</label>
                                        <select id="housing_type" name="housing_type" class="form-select" required>
                                            <?php
                                            $selHousing = (string) ($_POST['housing_type'] ?? 'Apartment');
                                            foreach (['House with Yard', 'House without Yard', 'Apartment', 'Townhouse', 'Other'] as $opt):
                                            ?>
                                                <option value="<?= e($opt) ?>" <?= $selHousing === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="applicant_address" class="form-label">Home Address *</label>
                                        <input type="text" id="applicant_address" name="applicant_address" class="form-control"
                                               value="<?= e((string) ($_POST['applicant_address'] ?? trim(($user['address'] ?? '') . ' ' . ($user['city'] ?? '')))) ?>"
                                               placeholder="Street address, area, city" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="household_members" class="form-label">Household Members *</label>
                                        <input type="number" id="household_members" name="household_members" class="form-control" min="1" max="25"
                                               value="<?= e((string) ($_POST['household_members'] ?? 2)) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="experience_level" class="form-label">Pet Care Experience *</label>
                                        <select id="experience_level" name="experience_level" class="form-select" required>
                                            <?php
                                            $selExp = (string) ($_POST['experience_level'] ?? 'First-Time Owner');
                                            foreach (['First-Time Owner', 'Some Experience', 'Experienced'] as $opt):
                                            ?>
                                                <option value="<?= e($opt) ?>" <?= $selExp === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="has_other_pets" name="has_other_pets" value="1"
                                                   <?= !empty($_POST['has_other_pets']) ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-semibold" for="has_other_pets">I currently have other pets at home</label>
                                        </div>
                                    </div>
                                    <div class="col-12" id="otherPetsDetailsWrap" style="display:none;">
                                        <label for="other_pets_details" class="form-label">Tell us about your current pets</label>
                                        <input type="text" id="other_pets_details" name="other_pets_details" class="form-control"
                                               value="<?= e((string) ($_POST['other_pets_details'] ?? '')) ?>"
                                               placeholder="e.g. One friendly 3-year-old Golden Retriever">
                                    </div>
                                    <div class="col-12">
                                        <label for="reason_for_adoption" class="form-label">Why would you love to adopt <?= e((string) $pet['name']) ?>? *</label>
                                        <textarea id="reason_for_adoption" name="reason_for_adoption" rows="4" class="form-control"
                                                  placeholder="Share a little about your daily routine and the home you will provide..." required><?= e((string) ($_POST['reason_for_adoption'] ?? '')) ?></textarea>
                                    </div>
                                    <div class="col-12 d-grid">
                                        <button type="submit" class="btn pn-btn-primary btn-lg">
                                            <i class="bi bi-send-heart-fill me-2"></i>Submit Adoption Application
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
