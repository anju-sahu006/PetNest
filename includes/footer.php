<?php
/**
 * PetNest - Shared Footer
 */

declare(strict_types=1);
?>
<footer class="pn-footer mt-5">
    <div class="pn-footer-wave" aria-hidden="true"></div>
    <div class="container pt-5 pb-4">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="pn-brand-icon" aria-hidden="true"><i class="bi bi-heart-fill"></i></span>
                    <div>
                        <h5 class="mb-0 fw-bold pn-heading-font">PetNest</h5>
                        <small class="text-muted">A Little Place for a Lot of Love</small>
                    </div>
                </div>
                <p class="text-muted mb-3">
                    Connecting loving families with rescued companions while keeping every paw happy, healthy, and vaccinated through gentle veterinary care.
                </p>
                <div class="d-flex gap-2">
                    <a href="<?= e(app_url('contact.php')) ?>" class="pn-social-btn" aria-label="Contact email"><i class="bi bi-envelope-heart"></i></a>
                    <a href="<?= e(app_url('adopt.php')) ?>" class="pn-social-btn" aria-label="Browse pets"><i class="bi bi-heart"></i></a>
                    <a href="<?= e(app_url('pet-care.php')) ?>" class="pn-social-btn" aria-label="Pet care guides"><i class="bi bi-journal-heart"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="pn-footer-title">Explore</h6>
                <ul class="list-unstyled pn-footer-links">
                    <li><a href="<?= e(app_url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(app_url('adopt.php')) ?>">Adopt a Pet</a></li>
                    <li><a href="<?= e(app_url('pet-care.php')) ?>">Pet Care Tips</a></li>
                    <li><a href="<?= e(app_url('about.php')) ?>">About Us</a></li>
                    <li><a href="<?= e(app_url('contact.php')) ?>">Contact</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="pn-footer-title">Pet Parent Hub</h6>
                <ul class="list-unstyled pn-footer-links">
                    <li><a href="<?= e(app_url('user/dashboard.php')) ?>">My Dashboard</a></li>
                    <li><a href="<?= e(app_url('user/my-adoptions.php')) ?>">Track Applications</a></li>
                    <li><a href="<?= e(app_url('user/appointments.php')) ?>">Book Vet Visit</a></li>
                    <li><a href="<?= e(app_url('user/healthcare.php')) ?>">Vaccination Records</a></li>
                    <li><a href="<?= e(app_url('user/reviews.php')) ?>">Share a Review</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="pn-footer-title">Visit & Contact</h6>
                <ul class="list-unstyled pn-footer-contact text-muted">
                    <li><i class="bi bi-geo-alt-fill text-pink me-2"></i>24 Blossom Paw Avenue, Green Park</li>
                    <li><i class="bi bi-telephone-fill text-mint me-2"></i>+91 98765 00123</li>
                    <li><i class="bi bi-envelope-fill text-lavender me-2"></i>hello@petnest.example</li>
                    <li><i class="bi bi-clock-fill text-yellow me-2"></i>Mon–Sat: 9:00 AM – 7:00 PM</li>
                </ul>
            </div>
        </div>

        <hr class="my-4 opacity-10">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
            <div>&copy; <?= date('Y') ?> <strong>PetNest</strong>. Crafted with <i class="bi bi-heart-fill text-pink"></i> for happy tails everywhere.</div>
            <div>A Little Place for a Lot of Love</div>
        </div>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset_url('js/script.js')) ?>"></script>
</body>
</html>
