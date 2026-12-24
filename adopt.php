<?php
/**
 * PetNest - Browse & Filter Adoptable Pets
 */

declare(strict_types=1);

$pageTitle = 'Adopt a Pet';
require_once __DIR__ . '/includes/header.php';

$q = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$ageGroup = trim((string) ($_GET['age_group'] ?? ''));
$gender = trim((string) ($_GET['gender'] ?? ''));
$size = trim((string) ($_GET['size'] ?? ''));
$status = trim((string) ($_GET['status'] ?? 'Available'));

$allowedCategories = ['Dog', 'Cat', 'Rabbit', 'Bird', 'Small Pet'];
$allowedAges = ['Baby', 'Young', 'Adult', 'Senior'];
$allowedGenders = ['Male', 'Female'];
$allowedSizes = ['Small', 'Medium', 'Large'];
$allowedStatuses = ['Available', 'Pending', 'Adopted', 'All'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'Available';
}

$pets = [];
$dbError = null;

try {
    $pdo = get_db();
    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(name LIKE :q_name OR breed LIKE :q_breed OR description LIKE :q_desc OR personality LIKE :q_pers)';
        $like = '%' . $q . '%';
        $params[':q_name'] = $like;
        $params[':q_breed'] = $like;
        $params[':q_desc'] = $like;
        $params[':q_pers'] = $like;
    }

    if ($category !== '' && in_array($category, $allowedCategories, true)) {
        $where[] = 'category = :category';
        $params[':category'] = $category;
    } else {
        $category = '';
    }

    if ($ageGroup !== '' && in_array($ageGroup, $allowedAges, true)) {
        $where[] = 'age_group = :age_group';
        $params[':age_group'] = $ageGroup;
    } else {
        $ageGroup = '';
    }

    if ($gender !== '' && in_array($gender, $allowedGenders, true)) {
        $where[] = 'gender = :gender';
        $params[':gender'] = $gender;
    } else {
        $gender = '';
    }

    if ($size !== '' && in_array($size, $allowedSizes, true)) {
        $where[] = 'size = :size';
        $params[':size'] = $size;
    } else {
        $size = '';
    }

    if ($status !== 'All') {
        $where[] = 'adoption_status = :status';
        $params[':status'] = $status;
    }

    $sql = 'SELECT * FROM pets';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY CASE adoption_status WHEN 'Available' THEN 1 WHEN 'Pending' THEN 2 ELSE 3 END, is_featured DESC, created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pets = $stmt->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="text-center mb-4">
            <span class="pn-section-eyebrow bg-pink-soft text-pink"><i class="bi bi-hearts"></i> Pet Adoption Directory</span>
            <h1 class="pn-section-title">Find Your Paw-fect Companion</h1>
            <p class="text-muted mx-auto" style="max-width:600px;">Search and filter our lovely dogs, cats, bunnies, birds, and small pets ready for loving homes.</p>
        </div>

        <!-- Category Quick Pills -->
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <?php
            $chipCats = array_merge(['' => 'All Friends'], array_combine($allowedCategories, $allowedCategories));
            foreach ($chipCats as $val => $label):
                $paramsCopy = $_GET;
                if ($val === '') {
                    unset($paramsCopy['category']);
                } else {
                    $paramsCopy['category'] = $val;
                }
                $href = app_url('adopt.php') . (!empty($paramsCopy) ? '?' . http_build_query($paramsCopy) : '');
            ?>
                <a href="<?= e($href) ?>" class="btn <?= $category === $val ? 'pn-btn-primary' : 'pn-btn-outline' ?> btn-sm">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Advanced Filter Bar -->
        <form action="<?= e(app_url('adopt.php')) ?>" method="get" class="pn-filter-bar mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label for="q" class="form-label">Search</label>
                    <input type="text" id="q" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Name, breed, trait...">
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($allowedCategories as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $category === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label for="age_group" class="form-label">Age</label>
                    <select id="age_group" name="age_group" class="form-select">
                        <option value="">Any Age</option>
                        <?php foreach ($allowedAges as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $ageGroup === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label for="gender" class="form-label">Gender</label>
                    <select id="gender" name="gender" class="form-select">
                        <option value="">Any</option>
                        <?php foreach ($allowedGenders as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $gender === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label for="size" class="form-label">Size</label>
                    <select id="size" name="size" class="form-select">
                        <option value="">Any</option>
                        <?php foreach ($allowedSizes as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $size === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <?php foreach ($allowedStatuses as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $status === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn pn-btn-mint flex-grow-1">Filter</button>
                    <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-cream" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>
        </form>

        <?php if ($dbError !== null): ?>
            <div class="alert alert-warning pn-alert"><i class="bi bi-database-exclamation me-2"></i><?= e($dbError) ?></div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0 text-muted fw-semibold">
                Showing <strong><?= count($pets) ?></strong> <?= count($pets) === 1 ? 'pet' : 'pets' ?>
            </p>
        </div>

        <?php if (!empty($pets)): ?>
            <div class="row g-4">
                <?php foreach ($pets as $pet): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="pn-card pn-card-hover pn-pet-card">
                            <div class="pn-pet-img-wrap">
                                <img src="<?= e(pet_photo_url((string) $pet['photo_path'])) ?>"
                                     alt="<?= e((string) $pet['name']) ?> — <?= e((string) $pet['breed']) ?>"
                                     <?= pet_photo_fallback_attrs() ?>>
                                <span class="pn-badge <?= e(status_badge_class((string) $pet['adoption_status'])) ?> pn-pet-status-float">
                                    <?= e((string) $pet['adoption_status']) ?>
                                </span>
                                <span class="pn-pet-category-float"><?= e((string) $pet['category']) ?></span>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h2 class="h4 mb-0 fw-bold pn-heading-font"><?= e((string) $pet['name']) ?></h2>
                                        <small class="text-muted fw-semibold"><?= e((string) $pet['breed']) ?></small>
                                    </div>
                                    <span class="pn-badge pn-badge-cream"><?= e((string) $pet['size']) ?></span>
                                </div>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e(truncate_text((string) $pet['description'], 100)) ?></p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="pn-badge pn-badge-lavender"><i class="bi bi-hourglass-split"></i> <?= e(format_pet_age((int) $pet['age_months'])) ?></span>
                                    <span class="pn-badge pn-badge-pink"><i class="bi bi-gender-ambiguous"></i> <?= e((string) $pet['gender']) ?></span>
                                    <span class="pn-badge <?= e(status_badge_class((string) $pet['vaccination_status'])) ?>">
                                        <i class="bi bi-shield-plus"></i> <?= e((string) $pet['vaccination_status']) ?>
                                    </span>
                                </div>
                                <a href="<?= e(app_url('pet-details.php?id=' . (int) $pet['id'])) ?>" class="btn pn-btn-primary w-100">
                                    View Profile & Apply <i class="bi bi-arrow-right-short ms-1"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($dbError === null): ?>
            <div class="pn-empty-state">
                <i class="bi bi-search-heart fs-1 text-lavender mb-2 d-block"></i>
                <h3 class="h4 fw-bold">No pets matched your filters</h3>
                <p class="text-muted mb-3">Try clearing one or two filters to discover more adorable companions waiting for you.</p>
                <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-lavender">Reset All Filters</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
