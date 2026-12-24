<?php
/**
 * PetNest - Contact Page
 */

declare(strict_types=1);

$pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/header.php';

$errors = [];
$submitted = false;

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please try submitting again.';
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $topic = trim((string) ($_POST['topic'] ?? 'General Question'));
    $message = trim((string) ($_POST['message'] ?? ''));

    if (strlen($name) < 2) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($message) < 10) {
        $errors[] = 'Please write a message of at least 10 characters.';
    }

    if (empty($errors)) {
        // Note: InfinityFree free hosting blocks outbound mail() reliably.
        // We validate and record submission acknowledgement without faking SMTP delivery.
        error_log(sprintf('[PetNest Contact] From: %s <%s> | Topic: %s', $name, $email, $topic));
        $submitted = true;
    }
}
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="text-center mb-5">
            <span class="pn-section-eyebrow bg-pink-soft text-pink"><i class="bi bi-envelope-heart-fill"></i> Say Hello</span>
            <h1 class="pn-section-title">We Would Love to Hear From You</h1>
            <p class="text-muted mx-auto" style="max-width:580px;">Questions about adoption, scheduling a vet appointment, or volunteering with PetNest? Drop us a warm note!</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="pn-card p-4 p-lg-5 h-100">
                    <h2 class="h4 fw-bold pn-heading-font mb-4">Visit PetNest Haven</h2>
                    <div class="d-flex flex-column gap-4">
                        <div class="d-flex gap-3">
                            <span class="pn-icon-bubble bg-pink-soft text-pink"><i class="bi bi-geo-alt-fill"></i></span>
                            <div>
                                <div class="fw-bold">Shelter & Clinic</div>
                                <small class="text-muted">24 Blossom Paw Avenue, Green Park</small>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="pn-icon-bubble bg-mint-soft text-mint"><i class="bi bi-telephone-fill"></i></span>
                            <div>
                                <div class="fw-bold">Phone</div>
                                <small class="text-muted">+91 98765 00123</small>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="pn-icon-bubble bg-lavender-soft text-lavender"><i class="bi bi-envelope-fill"></i></span>
                            <div>
                                <div class="fw-bold">Email</div>
                                <small class="text-muted">hello@petnest.example</small>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="pn-icon-bubble bg-yellow-soft text-yellow"><i class="bi bi-clock-fill"></i></span>
                            <div>
                                <div class="fw-bold">Opening Hours</div>
                                <small class="text-muted">Mon–Sat: 9:00 AM – 7:00 PM<br>Sunday: By Appointment Only</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="pn-card p-4 p-lg-5">
                    <h2 class="h4 fw-bold pn-heading-font mb-3">Send a Message</h2>

                    <?php if ($submitted): ?>
                        <div class="alert alert-success pn-alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <strong>Thank you for reaching out!</strong> Your message passed validation and has been logged locally for this demo installation. For immediate adoption or vet bookings, please use your PetNest account dashboard or call us directly.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger pn-alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(app_url('contact.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Your Name *</label>
                                <input type="text" id="name" name="name" class="form-control" value="<?= e((string) ($_POST['name'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?= e((string) ($_POST['email'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="topic" class="form-label">Topic</label>
                                <select id="topic" name="topic" class="form-select">
                                    <?php foreach (['Adoption Question', 'Veterinary Appointment', 'Pet Health Record Help', 'Volunteering', 'General Question'] as $opt): ?>
                                        <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="message" class="form-label">Message *</label>
                                <textarea id="message" name="message" rows="5" class="form-control" placeholder="How can our caring team help?" required><?= e((string) ($_POST['message'] ?? '')) ?></textarea>
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn pn-btn-primary btn-lg">
                                    <i class="bi bi-send-heart-fill me-2"></i>Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
