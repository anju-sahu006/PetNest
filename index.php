<?php
/**
 * PetNest - Public Homepage
 * Tagline: A Little Place for a Lot of Love
 */

declare(strict_types=1);

$pageTitle = 'Find Your New Best Friend';
require_once __DIR__ . '/includes/header.php';

$featuredPets = [];
$approvedReviews = [];
$stats = [
    'available' => 0,
    'adopted'   => 0,
    'families'  => 0,
];
$dbNotice = null;

try {
    $pdo = get_db();

    $featuredStmt = $pdo->query(
        "SELECT id, name, category, breed, age_months, age_group, gender, size, photo_path, vaccination_status, adoption_status, description
         FROM pets
         WHERE adoption_status = 'Available'
         ORDER BY is_featured DESC, created_at DESC
         LIMIT 6"
    );
    $featuredPets = $featuredStmt->fetchAll();

    $reviewStmt = $pdo->query(
        "SELECT r.id, r.rating, r.title, r.comment, r.review_type, r.created_at,
                u.full_name, p.name AS pet_name
         FROM reviews r
         INNER JOIN users u ON u.id = r.user_id
         LEFT JOIN pets p ON p.id = r.pet_id
         WHERE r.status = 'Approved'
         ORDER BY r.created_at DESC
         LIMIT 3"
    );
    $approvedReviews = $reviewStmt->fetchAll();

    $stats['available'] = (int) $pdo->query("SELECT COUNT(*) FROM pets WHERE adoption_status = 'Available'")->fetchColumn();
    $stats['adopted']   = (int) $pdo->query("SELECT COUNT(*) FROM pets WHERE adoption_status = 'Adopted'")->fetchColumn();
    $stats['families']  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
} catch (Throwable $e) {
    $dbNotice = $e->getMessage();
}
?>

<!-- HERO SECTION -->
<section class="pn-hero">
    <div class="container">
        <div class="pn-hero-card pn-paw-pattern">
            <div class="row align-items-center g-4 g-lg-5 position-relative">
                <div class="col-lg-6">
                    <span class="pn-badge pn-badge-pink mb-3">
                        <i class="bi bi-heart-fill"></i> A Little Place for a Lot of Love
                    </span>
                    <h1 class="pn-hero-title mb-3">
                        Find Your New <span class="pn-hero-highlight">Best Friend</span>
                    </h1>
                    <p class="lead text-muted mb-4">
                        Welcome to PetNest — a warm, caring haven where rescued dogs, cats, bunnies, and cheerful little companions meet loving families, complete with trusted veterinary healthcare.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary btn-lg">
                            <i class="bi bi-heart-fill me-2"></i>Adopt Now
                        </a>
                        <a href="#featured-pets" class="btn pn-btn-outline btn-lg">
                            <i class="bi bi-compass me-2"></i>Explore Pets
                        </a>
                    </div>

                    <div class="row g-3 pt-2">
                        <div class="col-4">
                            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                                <div class="h4 mb-0 fw-bold pn-heading-font text-pink"><?= e($stats['available'] ?: '—') ?></div>
                                <small class="text-muted fw-bold">Waiting Pets</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                                <div class="h4 mb-0 fw-bold pn-heading-font text-mint"><?= e($stats['adopted'] ?: '—') ?></div>
                                <small class="text-muted fw-bold">Happy Homes</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                                <div class="h4 mb-0 fw-bold pn-heading-font text-lavender">100%</div>
                                <small class="text-muted fw-bold">Vet Checked</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="pn-hero-img-frame">
                        <img src="<?= e(pet_photo_url('images/hero-pets.jpg')) ?>"
                             alt="Happy puppy and kitten relaxing together at PetNest"
                             <?= pet_photo_fallback_attrs() ?>>
                        <div class="pn-hero-float-chip chip-1">
                            <span class="pn-icon-bubble bg-mint-soft text-mint" style="width:40px;height:40px;font-size:1.1rem;">
                                <i class="bi bi-shield-check"></i>
                            </span>
                            <div>
                                <div class="lh-1">Vaccinated</div>
                                <small class="text-muted">Full health logs</small>
                            </div>
                        </div>
                        <div class="pn-hero-float-chip chip-2">
                            <span class="pn-icon-bubble bg-yellow-soft text-yellow" style="width:40px;height:40px;font-size:1.1rem;">
                                <i class="bi bi-stars"></i>
                            </span>
                            <div>
                                <div class="lh-1">Gentle Care</div>
                                <small class="text-muted">Trusted vets</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- QUICK SEARCH & FILTER BAR -->
<section class="pb-4">
    <div class="container">
        <form action="<?= e(app_url('adopt.php')) ?>" method="get" class="pn-filter-bar">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="home_search" class="form-label"><i class="bi bi-search-heart text-pink me-1"></i>Search by Name or Breed</label>
                    <input type="text" id="home_search" name="q" class="form-control" placeholder="e.g. Mochi, Corgi, Ragdoll...">
                </div>
                <div class="col-6 col-md-2">
                    <label for="home_category" class="form-label">Category</label>
                    <select id="home_category" name="category" class="form-select">
                        <option value="">All Pets</option>
                        <option value="Dog">Dog</option>
                        <option value="Cat">Cat</option>
                        <option value="Rabbit">Rabbit</option>
                        <option value="Bird">Bird</option>
                        <option value="Small Pet">Small Pet</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="home_age" class="form-label">Age</label>
                    <select id="home_age" name="age_group" class="form-select">
                        <option value="">Any Age</option>
                        <option value="Baby">Baby</option>
                        <option value="Young">Young</option>
                        <option value="Adult">Adult</option>
                        <option value="Senior">Senior</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="home_gender" class="form-label">Gender</label>
                    <select id="home_gender" name="gender" class="form-select">
                        <option value="">Any</option>
                        <option value="Female">Female</option>
                        <option value="Male">Male</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-grid">
                    <button type="submit" class="btn pn-btn-mint">
                        <i class="bi bi-funnel-fill me-1"></i>Find Pet
                    </button>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- FEATURED PETS -->
<section class="pn-section" id="featured-pets">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="pn-section-eyebrow"><i class="bi bi-stars"></i> Featured Friends</span>
                <h2 class="pn-section-title mb-1">Meet Our Adorable Companions</h2>
                <p class="text-muted mb-0">Every furry, fluffy, and feathered friend is eager to share endless cuddles.</p>
            </div>
            <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-lavender">
                View All Pets <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if ($dbNotice !== null): ?>
            <div class="alert alert-warning pn-alert">
                <i class="bi bi-database-exclamation me-2"></i>
                <strong>Setup notice:</strong> <?= e($dbNotice) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($featuredPets)): ?>
            <div class="row g-4">
                <?php foreach ($featuredPets as $pet): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="pn-card pn-card-hover pn-pet-card">
                            <div class="pn-pet-img-wrap">
                                <img src="<?= e(pet_photo_url((string) $pet['photo_path'])) ?>"
                                     alt="<?= e((string) $pet['name']) ?> — <?= e((string) $pet['breed']) ?>"
                                     <?= pet_photo_fallback_attrs() ?>>
                                <span class="pn-badge <?= e(status_badge_class((string) $pet['adoption_status'])) ?> pn-pet-status-float">
                                    <?= e((string) $pet['adoption_status']) ?>
                                </span>
                                <span class="pn-pet-category-float">
                                    <?= e((string) $pet['category']) ?>
                                </span>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h3 class="h4 mb-0 fw-bold pn-heading-font"><?= e((string) $pet['name']) ?></h3>
                                        <small class="text-muted fw-semibold"><?= e((string) $pet['breed']) ?></small>
                                    </div>
                                    <span class="pn-badge pn-badge-cream">
                                        <?= e((string) $pet['gender']) ?>
                                    </span>
                                </div>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e(truncate_text((string) $pet['description'], 95)) ?></p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="pn-badge pn-badge-lavender">
                                        <i class="bi bi-hourglass-split"></i> <?= e(format_pet_age((int) $pet['age_months'])) ?>
                                    </span>
                                    <span class="pn-badge <?= e(status_badge_class((string) $pet['vaccination_status'])) ?>">
                                        <i class="bi bi-shield-plus"></i> <?= e((string) $pet['vaccination_status']) ?>
                                    </span>
                                </div>
                                <a href="<?= e(app_url('pet-details.php?id=' . (int) $pet['id'])) ?>" class="btn pn-btn-primary w-100">
                                    Meet <?= e((string) $pet['name']) ?> <i class="bi bi-heart-fill ms-1"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($dbNotice === null): ?>
            <div class="pn-empty-state">
                <i class="bi bi-hearts fs-1 text-pink mb-2 d-block"></i>
                <h4 class="fw-bold">No featured pets yet</h4>
                <p class="text-muted mb-3">Check back soon or visit our adoption page to see all companions.</p>
                <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary">Browse All Pets</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- HOW ADOPTION WORKS -->
<section class="pn-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="pn-section-eyebrow bg-mint-soft text-mint"><i class="bi bi-signpost-split"></i> Simple & Joyful</span>
            <h2 class="pn-section-title">How Adoption Works</h2>
            <p class="text-muted mx-auto" style="max-width:580px;">Four gentle steps from browsing adorable profiles to welcoming your newest family member home.</p>
        </div>

        <div class="row g-4">
            <?php
            $steps = [
                ['num' => '1', 'icon' => 'bi-search-heart', 'bg' => 'bg-pink-soft text-pink', 'title' => 'Browse & Fall in Love', 'desc' => 'Filter companions by category, age, gender, and size to find your ideal match.'],
                ['num' => '2', 'icon' => 'bi-file-earmark-heart', 'bg' => 'bg-lavender-soft text-lavender', 'title' => 'Submit Application', 'desc' => 'Share a little about your home, lifestyle, and love for pets in minutes.'],
                ['num' => '3', 'icon' => 'bi-chat-heart', 'bg' => 'bg-yellow-soft text-yellow', 'title' => 'Friendly Review', 'desc' => 'Our caring team reviews your application and keeps your status updated live.'],
                ['num' => '4', 'icon' => 'bi-house-heart-fill', 'bg' => 'bg-mint-soft text-mint', 'title' => 'Welcome Home', 'desc' => 'Bring your best friend home with complete vaccination and health records!'],
            ];
            foreach ($steps as $s): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="pn-card pn-card-hover p-4 h-100 text-center">
                        <div class="d-flex justify-content-center mb-3 position-relative">
                            <span class="pn-icon-bubble <?= e($s['bg']) ?>" style="width:68px;height:68px;font-size:1.75rem;">
                                <i class="bi <?= e($s['icon']) ?>"></i>
                            </span>
                            <span class="pn-step-num position-absolute" style="top:-6px;right:calc(50% - 46px);"><?= e($s['num']) ?></span>
                        </div>
                        <h3 class="h5 fw-bold pn-heading-font mb-2"><?= e($s['title']) ?></h3>
                        <p class="text-muted small mb-0"><?= e($s['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- WHY CHOOSE PETNEST -->
<section class="pn-section">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <span class="pn-section-eyebrow bg-pink-soft text-pink"><i class="bi bi-award-fill"></i> Why Choose PetNest</span>
                <h2 class="pn-section-title">Caring Hearts, Healthy Paws, Trusted Guidance</h2>
                <p class="text-muted mb-4">
                    PetNest blends joyful adoption with complete veterinary care tracking so every family feels confident from day one and for every wag, purr, and hop ahead.
                </p>
                <a href="<?= e(app_url('about.php')) ?>" class="btn pn-btn-lavender">
                    Learn Our Story <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="pn-card p-4 h-100">
                            <span class="pn-icon-bubble bg-mint-soft text-mint mb-3"><i class="bi bi-clipboard2-pulse-fill"></i></span>
                            <h3 class="h5 fw-bold mb-1">Full Medical Transparency</h3>
                            <p class="text-muted small mb-0">Clear vaccination dates, checkup summaries, and vet follow-up notes for every pet.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="pn-card p-4 h-100">
                            <span class="pn-icon-bubble bg-pink-soft text-pink mb-3"><i class="bi bi-heart-pulse-fill"></i></span>
                            <h3 class="h5 fw-bold mb-1">Easy Vet Appointments</h3>
                            <p class="text-muted small mb-0">Book wellness checks, grooming, dental care, and boosters right from your dashboard.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="pn-card p-4 h-100">
                            <span class="pn-icon-bubble bg-lavender-soft text-lavender mb-3"><i class="bi bi-shield-lock-fill"></i></span>
                            <h3 class="h5 fw-bold mb-1">Responsible Matching</h3>
                            <p class="text-muted small mb-0">Thoughtful application review prevents duplicate claims and ensures safe forever homes.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="pn-card p-4 h-100">
                            <span class="pn-icon-bubble bg-yellow-soft text-yellow"><i class="bi bi-emoji-smile-fill"></i></span>
                            <h3 class="h5 fw-bold mb-1 mt-3">Ongoing Pet Care Support</h3>
                            <p class="text-muted small mb-0">Helpful nutrition tips, vaccine schedules, and cozy guidance for new pet parents.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PET CARE TIPS -->
<section class="pn-section">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="pn-section-eyebrow bg-yellow-soft text-yellow"><i class="bi bi-lightbulb-fill"></i> Pet Care Tips</span>
                <h2 class="pn-section-title mb-1">Keep Tails Wagging Every Day</h2>
                <p class="text-muted mb-0">Simple, vet-friendly essentials for happy and healthy companions.</p>
            </div>
            <a href="<?= e(app_url('pet-care.php')) ?>" class="btn pn-btn-yellow">
                Read All Tips <i class="bi bi-journal-heart ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="pn-card pn-card-hover p-4 h-100">
                    <span class="pn-badge pn-badge-mint mb-3"><i class="bi bi-shield-plus"></i> Vaccines</span>
                    <h3 class="h5 fw-bold mb-2">Stay On Top of Boosters</h3>
                    <p class="text-muted small mb-0">Core vaccinations protect puppies, kittens, and bunnies against preventable illnesses. Track every due date easily inside your PetNest dashboard.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pn-card pn-card-hover p-4 h-100">
                    <span class="pn-badge pn-badge-pink mb-3"><i class="bi bi-cup-hot"></i> Nutrition</span>
                    <h3 class="h5 fw-bold mb-2">Balanced Meals & Fresh Water</h3>
                    <p class="text-muted small mb-0">Feed age-appropriate food at regular times, keep clean water accessible all day, and introduce new diets gradually over 5–7 days.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pn-card pn-card-hover p-4 h-100">
                    <span class="pn-badge pn-badge-lavender mb-3"><i class="bi bi-sparkles"></i> Comfort</span>
                    <h3 class="h5 fw-bold mb-2">Gentle First-Week Bonding</h3>
                    <p class="text-muted small mb-0">Give newly adopted pets a cozy quiet corner, calm routines, soft toys, and plenty of praise as they settle into their new home.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TESTIMONIALS -->
<section class="pn-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="pn-section-eyebrow bg-pink-soft text-pink"><i class="bi bi-chat-square-heart-fill"></i> Happy Stories</span>
            <h2 class="pn-section-title">Loved by Pet Parents</h2>
            <p class="text-muted">Real reflections from families who adopted and cared for their pets with PetNest.</p>
        </div>

        <?php if (!empty($approvedReviews)): ?>
            <div class="row g-4">
                <?php foreach ($approvedReviews as $rev): ?>
                    <div class="col-md-4">
                        <div class="pn-card p-4 h-100 d-flex flex-column">
                            <div class="mb-2"><?= render_stars((int) $rev['rating']) ?></div>
                            <h3 class="h5 fw-bold pn-heading-font mb-2"><?= e((string) $rev['title']) ?></h3>
                            <p class="text-muted small flex-grow-1 mb-3">“<?= e((string) $rev['comment']) ?>”</p>
                            <div class="d-flex align-items-center justify-content-between pt-3 border-top border-light-subtle">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="pn-avatar-sm"><?= e(strtoupper(substr((string) $rev['full_name'], 0, 1))) ?></span>
                                    <div>
                                        <div class="fw-bold small lh-1"><?= e((string) $rev['full_name']) ?></div>
                                        <small class="text-muted"><?= e((string) $rev['review_type']) ?></small>
                                    </div>
                                </div>
                                <?php if (!empty($rev['pet_name'])): ?>
                                    <span class="pn-badge pn-badge-mint"><?= e((string) $rev['pet_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pn-empty-state">
                <p class="text-muted mb-0">Community reviews will appear here once approved by the PetNest team.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ADOPTION CALL TO ACTION -->
<section class="pn-section">
    <div class="container">
        <div class="pn-cta-banner pn-paw-pattern text-center">
            <div class="position-relative">
                <span class="pn-badge pn-badge-cream mb-3"><i class="bi bi-heart-fill text-pink"></i> Ready to Meet Your Match?</span>
                <h2 class="pn-section-title mb-3">Every Pet Deserves a Cozy Forever Home</h2>
                <p class="text-muted mx-auto mb-4" style="max-width:600px;">
                    Create your free PetNest account to apply for adoption, track your application live, book vet appointments, and cherish every milestone together.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary btn-lg">
                        <i class="bi bi-heart-fill me-2"></i>Browse Available Pets
                    </a>
                    <a href="<?= e(app_url(is_logged_in() ? 'user/appointments.php' : 'register.php')) ?>" class="btn pn-btn-outline btn-lg">
                        <i class="bi <?= is_logged_in() ? 'bi-calendar2-heart' : 'bi-person-plus' ?> me-2"></i>
                        <?= is_logged_in() ? 'Book Vet Visit' : 'Create Free Account' ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
