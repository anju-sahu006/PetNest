<?php
/**
 * PetNest - About Us
 */

declare(strict_types=1);

$pageTitle = 'About PetNest';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="pn-hero-card pn-paw-pattern mb-5">
            <div class="row align-items-center g-4 position-relative">
                <div class="col-lg-7">
                    <span class="pn-badge pn-badge-lavender mb-3"><i class="bi bi-heart-fill text-pink"></i> Our Story</span>
                    <h1 class="pn-section-title mb-3">A Little Place Built for a Lot of Love</h1>
                    <p class="text-muted mb-3">
                        PetNest began with a gentle dream: making pet adoption warm, transparent, and wonderfully supportive — while giving pet parents one comforting home for veterinary appointments, vaccinations, and health histories.
                    </p>
                    <p class="text-muted mb-0">
                        Every animal in our care receives patience, nutritious meals, socialization, and thorough wellness checks before meeting their forever family.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="bg-white rounded-4 p-4 shadow-sm">
                                <i class="bi bi-heart-pulse-fill text-pink fs-2 mb-2 d-block"></i>
                                <div class="fw-bold">Vet-First Care</div>
                                <small class="text-muted">Every pet screened</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white rounded-4 p-4 shadow-sm">
                                <i class="bi bi-house-heart-fill text-mint fs-2 mb-2 d-block"></i>
                                <div class="fw-bold">Safe Homes</div>
                                <small class="text-muted">Thoughtful matching</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white rounded-4 p-4 shadow-sm">
                                <i class="bi bi-shield-check text-lavender fs-2 mb-2 d-block"></i>
                                <div class="fw-bold">Clear Records</div>
                                <small class="text-muted">Vaccines & notes</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white rounded-4 p-4 shadow-sm">
                                <i class="bi bi-people-fill text-yellow fs-2 mb-2 d-block"></i>
                                <div class="fw-bold">Warm Support</div>
                                <small class="text-muted">Always by your side</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mb-4">
            <span class="pn-section-eyebrow bg-pink-soft text-pink"><i class="bi bi-stars"></i> Our Caring Team</span>
            <h2 class="pn-section-title">People Who Love Paws</h2>
        </div>

        <div class="row g-4">
            <?php
            $team = [
                ['name' => 'Dr. Maya Patel', 'role' => 'Lead Veterinarian', 'bg' => 'bg-mint-soft text-mint', 'icon' => 'bi-clipboard2-pulse-fill', 'bio' => 'Specializes in gentle canine medicine, puppy wellness plans, and senior mobility care.'],
                ['name' => 'Dr. Kabir Mehta', 'role' => 'Feline & Dental Vet', 'bg' => 'bg-lavender-soft text-lavender', 'icon' => 'bi-heart-pulse-fill', 'bio' => 'Passionate about calm, low-stress cat checkups, dental hygiene, and preventive vaccines.'],
                ['name' => 'Dr. Ananya Rao', 'role' => 'Small Pet & Nutrition Specialist', 'bg' => 'bg-yellow-soft text-yellow', 'icon' => 'bi-flower1', 'bio' => 'Guides families caring for bunnies, lovebirds, and hamsters with joyful diet plans.'],
            ];
            foreach ($team as $member): ?>
                <div class="col-md-4">
                    <div class="pn-card pn-card-hover p-4 text-center h-100">
                        <span class="pn-icon-bubble <?= e($member['bg']) ?> mx-auto mb-3" style="width:72px;height:72px;font-size:1.9rem;">
                            <i class="bi <?= e($member['icon']) ?>"></i>
                        </span>
                        <h3 class="h5 fw-bold pn-heading-font mb-1"><?= e($member['name']) ?></h3>
                        <span class="pn-badge pn-badge-cream mb-3"><?= e($member['role']) ?></span>
                        <p class="text-muted small mb-0"><?= e($member['bio']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
