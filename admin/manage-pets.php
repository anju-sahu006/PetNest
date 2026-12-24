<?php
/**
 * PetNest Admin - Manage Pets (Add, Edit, Delete, Upload Photo)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$allowedCategories = ['Dog', 'Cat', 'Rabbit', 'Bird', 'Small Pet'];
$allowedGenders = ['Male', 'Female'];
$allowedSizes = ['Small', 'Medium', 'Large'];
$allowedVacc = ['Fully Vaccinated', 'Partially Vaccinated', 'Pending'];
$allowedAdopt = ['Available', 'Pending', 'Adopted'];

$errors = [];
$editPet = null;

try {
    $pdo = get_db();

    if (isset($_GET['edit'])) {
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
        if ($editId > 0) {
            $eStmt = $pdo->prepare('SELECT * FROM pets WHERE id = :id LIMIT 1');
            $eStmt->execute([':id' => $editId]);
            $editPet = $eStmt->fetch() ?: null;
        }
    }

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired. Please refresh and try again.';
        } else {
            $action = (string) ($_POST['action'] ?? 'save');

            if ($action === 'delete') {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: 0;
                if ($petId > 0) {
                    $del = $pdo->prepare('DELETE FROM pets WHERE id = :id');
                    $del->execute([':id' => $petId]);
                    set_flash('info', 'Pet profile deleted.');
                    redirect_to('admin/manage-pets.php');
                }
            } else {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: 0;
                $name = trim((string) ($_POST['name'] ?? ''));
                $category = trim((string) ($_POST['category'] ?? 'Dog'));
                $breed = trim((string) ($_POST['breed'] ?? ''));
                $ageMonths = max(0, (int) ($_POST['age_months'] ?? 0));
                $ageGroup = derive_age_group($ageMonths);
                $gender = trim((string) ($_POST['gender'] ?? 'Female'));
                $size = trim((string) ($_POST['size'] ?? 'Medium'));
                $color = trim((string) ($_POST['color'] ?? ''));
                $weightRaw = trim((string) ($_POST['weight_kg'] ?? ''));
                $weight = $weightRaw !== '' && is_numeric($weightRaw) ? round((float) $weightRaw, 2) : null;
                $description = trim((string) ($_POST['description'] ?? ''));
                $personality = trim((string) ($_POST['personality'] ?? ''));
                $vaccStatus = trim((string) ($_POST['vaccination_status'] ?? 'Pending'));
                $healthInfo = trim((string) ($_POST['health_info'] ?? ''));
                $neutered = !empty($_POST['neutered_spayed']) ? 1 : 0;
                $microchipped = !empty($_POST['microchipped']) ? 1 : 0;
                $adoptStatus = trim((string) ($_POST['adoption_status'] ?? 'Available'));
                $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;

                if (strlen($name) < 1 || strlen($name) > 100) {
                    $errors[] = 'Pet name is required.';
                }
                if (!in_array($category, $allowedCategories, true)) {
                    $errors[] = 'Please choose a valid category.';
                }
                if (strlen($breed) < 1) {
                    $errors[] = 'Breed is required.';
                }
                if (!in_array($gender, $allowedGenders, true)) {
                    $errors[] = 'Invalid gender selected.';
                }
                if (!in_array($size, $allowedSizes, true)) {
                    $errors[] = 'Invalid size selected.';
                }
                if (!in_array($vaccStatus, $allowedVacc, true)) {
                    $vaccStatus = 'Pending';
                }
                if (!in_array($adoptStatus, $allowedAdopt, true)) {
                    $adoptStatus = 'Available';
                }
                if (strlen($description) < 10) {
                    $errors[] = 'Please add a warm description (10+ characters).';
                }

                // Handle photo upload safely
                $uploadedPath = null;
                if (isset($_FILES['photo']) && is_array($_FILES['photo'])) {
                    $uploadResult = handle_pet_photo_upload($_FILES['photo']);
                    if (!$uploadResult['ok']) {
                        $errors[] = (string) $uploadResult['error'];
                    } else {
                        $uploadedPath = $uploadResult['path'];
                    }
                }

                if (empty($errors)) {
                    if ($petId > 0) {
                        $curStmt = $pdo->prepare('SELECT photo_path FROM pets WHERE id = :id LIMIT 1');
                        $curStmt->execute([':id' => $petId]);
                        $existingPhoto = (string) ($curStmt->fetchColumn() ?: 'images/pets/default-pet.svg');
                        $photoPath = $uploadedPath ?? $existingPhoto;

                        $uStmt = $pdo->prepare(
                            'UPDATE pets SET
                                name = :name, category = :category, breed = :breed, age_months = :age_months,
                                age_group = :age_group, gender = :gender, size = :size, color = :color,
                                weight_kg = :weight_kg, description = :description, personality = :personality,
                                photo_path = :photo_path, vaccination_status = :vacc_status, health_info = :health_info,
                                neutered_spayed = :neutered, microchipped = :microchipped,
                                adoption_status = :adopt_status, is_featured = :is_featured
                             WHERE id = :id'
                        );
                        $uStmt->execute([
                            ':name'         => $name,
                            ':category'     => $category,
                            ':breed'        => $breed,
                            ':age_months'   => $ageMonths,
                            ':age_group'    => $ageGroup,
                            ':gender'       => $gender,
                            ':size'         => $size,
                            ':color'        => $color !== '' ? $color : null,
                            ':weight_kg'    => $weight,
                            ':description'  => $description,
                            ':personality'  => $personality !== '' ? $personality : null,
                            ':photo_path'   => $photoPath,
                            ':vacc_status'  => $vaccStatus,
                            ':health_info'  => $healthInfo !== '' ? $healthInfo : null,
                            ':neutered'     => $neutered,
                            ':microchipped' => $microchipped,
                            ':adopt_status' => $adoptStatus,
                            ':is_featured'  => $isFeatured,
                            ':id'           => $petId,
                        ]);
                        set_flash('success', $name . ' has been updated!');
                    } else {
                        $photoPath = $uploadedPath ?? 'images/pets/default-pet.svg';
                        $iStmt = $pdo->prepare(
                            'INSERT INTO pets
                             (name, category, breed, age_months, age_group, gender, size, color, weight_kg, description, personality, photo_path, vaccination_status, health_info, neutered_spayed, microchipped, adoption_status, is_featured, added_by)
                             VALUES
                             (:name, :category, :breed, :age_months, :age_group, :gender, :size, :color, :weight_kg, :description, :personality, :photo_path, :vacc_status, :health_info, :neutered, :microchipped, :adopt_status, :is_featured, :added_by)'
                        );
                        $iStmt->execute([
                            ':name'         => $name,
                            ':category'     => $category,
                            ':breed'        => $breed,
                            ':age_months'   => $ageMonths,
                            ':age_group'    => $ageGroup,
                            ':gender'       => $gender,
                            ':size'         => $size,
                            ':color'        => $color !== '' ? $color : null,
                            ':weight_kg'    => $weight,
                            ':description'  => $description,
                            ':personality'  => $personality !== '' ? $personality : null,
                            ':photo_path'   => $photoPath,
                            ':vacc_status'  => $vaccStatus,
                            ':health_info'  => $healthInfo !== '' ? $healthInfo : null,
                            ':neutered'     => $neutered,
                            ':microchipped' => $microchipped,
                            ':adopt_status' => $adoptStatus,
                            ':is_featured'  => $isFeatured,
                            ':added_by'     => (int) $admin['id'],
                        ]);
                        set_flash('success', $name . ' was added to PetNest!');
                    }
                    redirect_to('admin/manage-pets.php');
                }
            }
        }
    }

    $pets = $pdo->query('SELECT * FROM pets ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $pets = [];
}

$pageTitle = 'Manage Pets';
$adminHeading = 'Manage Pets';
$adminSubheading = 'Add, edit, feature, upload photos, and manage pet availability';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Add / Edit Form -->
<div class="pn-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold pn-heading-font mb-0">
            <i class="bi <?= $editPet ? 'bi-pencil-square text-lavender' : 'bi-plus-circle-fill text-pink' ?> me-2"></i>
            <?= $editPet ? 'Edit Pet: ' . e((string) $editPet['name']) : 'Add a New Pet' ?>
        </h2>
        <?php if ($editPet): ?>
            <a href="<?= e(app_url('admin/manage-pets.php')) ?>" class="btn btn-sm pn-btn-cream">Cancel Edit</a>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e(app_url('admin/manage-pets.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="pet_id" value="<?= (int) ($editPet['id'] ?? 0) ?>">

        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="name">Name *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?= e((string) ($editPet['name'] ?? '')) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="category">Category *</label>
                <select id="category" name="category" class="form-select">
                    <?php foreach ($allowedCategories as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editPet['category'] ?? 'Dog') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="breed">Breed *</label>
                <input type="text" id="breed" name="breed" class="form-control" value="<?= e((string) ($editPet['breed'] ?? '')) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="age_months">Age (months) *</label>
                <input type="number" id="age_months" name="age_months" class="form-control" min="0" max="360" value="<?= e((string) ($editPet['age_months'] ?? 6)) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="gender">Gender</label>
                <select id="gender" name="gender" class="form-select">
                    <?php foreach ($allowedGenders as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editPet['gender'] ?? 'Female') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="size">Size</label>
                <select id="size" name="size" class="form-select">
                    <?php foreach ($allowedSizes as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editPet['size'] ?? 'Medium') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="weight_kg">Weight (kg)</label>
                <input type="number" step="0.01" min="0" id="weight_kg" name="weight_kg" class="form-control" value="<?= e((string) ($editPet['weight_kg'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="color">Color</label>
                <input type="text" id="color" name="color" class="form-control" value="<?= e((string) ($editPet['color'] ?? '')) ?>" placeholder="e.g. Cream & White">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="personality">Personality Tags</label>
                <input type="text" id="personality" name="personality" class="form-control" value="<?= e((string) ($editPet['personality'] ?? '')) ?>" placeholder="Playful, Calm, Sweet">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="vaccination_status">Vaccination Status</label>
                <select id="vaccination_status" name="vaccination_status" class="form-select">
                    <?php foreach ($allowedVacc as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editPet['vaccination_status'] ?? 'Pending') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="adoption_status">Adoption Status</label>
                <select id="adoption_status" name="adoption_status" class="form-select">
                    <?php foreach ($allowedAdopt as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editPet['adoption_status'] ?? 'Available') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="photo">Upload Photo (JPG/PNG/WEBP, max 2 MB)</label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control js-photo-input" data-preview="#petPhotoPreview">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="description">Description *</label>
                <textarea id="description" name="description" rows="3" class="form-control" required><?= e((string) ($editPet['description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="health_info">Health Information / Vet Notes</label>
                <textarea id="health_info" name="health_info" rows="3" class="form-control"><?= e((string) ($editPet['health_info'] ?? '')) ?></textarea>
            </div>
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="neutered_spayed" name="neutered_spayed" value="1" <?= !empty($editPet['neutered_spayed']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="neutered_spayed">Neutered / Spayed</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="microchipped" name="microchipped" value="1" <?= !empty($editPet['microchipped']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="microchipped">Microchipped</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" <?= !empty($editPet['is_featured']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="is_featured">Feature on Homepage</label>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <img id="petPhotoPreview" src="<?= e($editPet ? pet_photo_url((string) $editPet['photo_path']) : asset_url('images/pets/default-pet.svg')) ?>"
                         alt="Preview" class="pn-admin-thumb <?= $editPet ? '' : 'd-none' ?>" <?= pet_photo_fallback_attrs() ?>>
                    <button type="submit" class="btn pn-btn-primary">
                        <i class="bi bi-check2-circle me-1"></i><?= $editPet ? 'Update Pet' : 'Add Pet' ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Pet Directory Table -->
<div class="pn-table-wrap">
    <div class="p-4 pb-2 d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold pn-heading-font mb-0">All Pets (<?= count($pets) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table pn-table">
            <thead>
                <tr>
                    <th>Pet</th>
                    <th>Details</th>
                    <th>Vaccination</th>
                    <th>Status</th>
                    <th>Featured</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pets as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(pet_photo_url((string) $p['photo_path'])) ?>" alt="<?= e((string) $p['name']) ?>" class="pn-admin-thumb" <?= pet_photo_fallback_attrs() ?>>
                                <div>
                                    <div class="fw-bold"><?= e((string) $p['name']) ?></div>
                                    <small class="text-muted"><?= e((string) $p['breed']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <div><?= e((string) $p['category']) ?> &middot; <?= e((string) $p['gender']) ?> &middot; <?= e((string) $p['size']) ?></div>
                            <small class="text-muted"><?= e(format_pet_age((int) $p['age_months'])) ?></small>
                        </td>
                        <td><span class="pn-badge <?= e(status_badge_class((string) $p['vaccination_status'])) ?>"><?= e((string) $p['vaccination_status']) ?></span></td>
                        <td><span class="pn-badge <?= e(status_badge_class((string) $p['adoption_status'])) ?>"><?= e((string) $p['adoption_status']) ?></span></td>
                        <td><?= !empty($p['is_featured']) ? '<span class="pn-badge pn-badge-yellow"><i class="bi bi-star-fill"></i> Yes</span>' : '<span class="text-muted small">No</span>' ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= e(app_url('admin/manage-pets.php?edit=' . (int) $p['id'])) ?>" class="btn btn-sm pn-btn-lavender">Edit</a>
                                <form method="post" action="<?= e(app_url('admin/manage-pets.php')) ?>" class="js-confirm-form" data-confirm="Delete <?= e((string) $p['name']) ?> permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="pet_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn btn-sm pn-btn-outline text-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
