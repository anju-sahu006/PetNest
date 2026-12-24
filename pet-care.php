<?php
/**
 * PetNest - Pet Care Tips & Healthcare Guides
 */

declare(strict_types=1);

$pageTitle = 'Pet Care Tips & Guides';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="text-center mb-5">
            <span class="pn-section-eyebrow bg-mint-soft text-mint"><i class="bi bi-journal-heart"></i> Pet Care Library</span>
            <h1 class="pn-section-title">Gentle Care for Happy, Healthy Paws</h1>
            <p class="text-muted mx-auto" style="max-width:620px;">Practical everyday wisdom from our veterinary team to help dogs, cats, bunnies, birds, and small companions thrive.</p>
        </div>

        <div class="row g-4 mb-5">
            <?php
            $guides = [
                ['badge' => 'pn-badge-pink', 'icon' => 'bi-cup-hot-fill', 'title' => 'Balanced Nutrition', 'tips' => ['Feed age-specific food twice daily for adults, 3–4 small meals for puppies and kittens.', 'Keep bowls washed daily with clean, fresh drinking water available 24/7.', 'Avoid chocolate, grapes, onions, garlic, xylitol, and cooked bones.']],
                ['badge' => 'pn-badge-mint', 'icon' => 'bi-shield-plus', 'title' => 'Vaccination & Prevention', 'tips' => ['Core vaccines protect against rabies, distemper, parvovirus, FVRCP, and RHDV2.', 'Maintain monthly flea, tick, and heartworm prevention recommended by your vet.', 'Log every dose and booster date inside your PetNest healthcare tab.']],
                ['badge' => 'pn-badge-lavender', 'icon' => 'bi-droplet-half', 'title' => 'Grooming & Hygiene', 'tips' => ['Brush coats weekly (daily for long-haired cats) to prevent painful mats.', 'Trim nails gently every 2–4 weeks and check ears for redness or odor.', 'Use only pet-safe shampoos — human shampoos can irritate sensitive skin.']],
                ['badge' => 'pn-badge-yellow', 'icon' => 'bi-heart-pulse-fill', 'title' => 'Exercise & Mental Joy', 'tips' => ['Dogs love daily sniff walks, fetch, and gentle positive-reinforcement tricks.', 'Cats thrive on climbing perches, window bird-watching, and short wand sessions.', 'Rabbits and hamsters benefit from chew toys, tunnels, and safe enrichment.']],
                ['badge' => 'pn-badge-pink', 'icon' => 'bi-house-heart-fill', 'title' => 'First 30 Days at Home', 'tips' => ['Give newly adopted friends a quiet room and predictable meal/bedtime routines.', 'Book a wellness checkup within the first 2 weeks to bond with your vet.', 'Celebrate small wins with warm praise and patience while trust blossoms.']],
                ['badge' => 'pn-badge-mint', 'icon' => 'bi-telephone-plus-fill', 'title' => 'When to Call the Vet', 'tips' => ['Sudden loss of appetite, persistent vomiting, or extreme lethargy.', 'Trouble breathing, squinting/swollen eyes, or limping that lasts over a day.', 'Accidental swallowing of toxic plants, medicines, or household cleaners.']],
            ];
            foreach ($guides as $g): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="pn-card pn-card-hover p-4 h-100">
                        <span class="pn-badge <?= e($g['badge']) ?> mb-3">
                            <i class="bi <?= e($g['icon']) ?>"></i> <?= e($g['title']) ?>
                        </span>
                        <ul class="text-muted small ps-3 mb-0 d-flex flex-column gap-2">
                            <?php foreach ($g['tips'] as $tip): ?>
                                <li><?= e($tip) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Sample Vaccination Reference Table -->
        <div class="pn-card p-4 p-lg-5 mb-5">
            <h2 class="h4 fw-bold pn-heading-font mb-2"><i class="bi bi-calendar2-check text-lavender me-2"></i>Typical Core Vaccination Schedule</h2>
            <p class="text-muted small mb-4">General educational guide — always confirm exact timing with your veterinarian.</p>
            <div class="table-responsive">
                <table class="table pn-table">
                    <thead>
                        <tr>
                            <th>Pet Type</th>
                            <th>Core Vaccine</th>
                            <th>Initial Series</th>
                            <th>Booster Frequency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-bold">Dog</td>
                            <td>DHPP (Distemper, Hepatitis, Parvo, Parainfluenza)</td>
                            <td>6–8, 10–12, and 14–16 weeks</td>
                            <td>Every 1–3 years (per vet)</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Dog</td>
                            <td>Rabies</td>
                            <td>12–16 weeks</td>
                            <td>Annual or per local guidance</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Cat</td>
                            <td>FVRCP</td>
                            <td>6–8, 10–12, and 14–16 weeks</td>
                            <td>Every 1–3 years</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Cat</td>
                            <td>Rabies</td>
                            <td>12–16 weeks</td>
                            <td>Annual or per local guidance</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Rabbit</td>
                            <td>RHDV2</td>
                            <td>From 4–10 weeks depending on vaccine</td>
                            <td>Annual booster</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pn-cta-banner text-center">
            <h2 class="h3 fw-bold pn-heading-font mb-2">Need a Vet Checkup or Booster?</h2>
            <p class="text-muted mb-3">Schedule a gentle visit with our veterinary team and track all records in one cute place.</p>
            <a href="<?= e(app_url(is_logged_in() ? 'user/appointments.php' : 'register.php')) ?>" class="btn pn-btn-mint btn-lg">
                <i class="bi bi-calendar2-heart-fill me-2"></i>Book a Vet Appointment
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
