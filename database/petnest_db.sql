-- ============================================================================
-- PetNest - A Little Place for a Lot of Love
-- Database Schema & Demonstration Data
-- Compatible with MySQL 8.0+ and MariaDB 10.4+ (InfinityFree shared hosting)
-- ============================================================================
-- IMPORTANT FOR INFINITYFREE USERS:
-- InfinityFree does NOT allow CREATE DATABASE inside phpMyAdmin.
-- 1. Create your database in the InfinityFree Control Panel (MySQL Databases).
-- 2. Select that database on the left side of phpMyAdmin.
-- 3. Comment out (add -- ) or remove the CREATE DATABASE and USE lines below
--    before clicking "Import".
-- ============================================================================



SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================================================
-- 1. users
-- ============================================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `bio` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. pets
-- ============================================================================
CREATE TABLE IF NOT EXISTS `pets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `category` ENUM('Dog', 'Cat', 'Rabbit', 'Bird', 'Small Pet') NOT NULL,
  `breed` VARCHAR(120) NOT NULL,
  `age_months` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `age_group` ENUM('Baby', 'Young', 'Adult', 'Senior') NOT NULL DEFAULT 'Young',
  `gender` ENUM('Male', 'Female') NOT NULL,
  `size` ENUM('Small', 'Medium', 'Large') NOT NULL DEFAULT 'Medium',
  `color` VARCHAR(80) DEFAULT NULL,
  `weight_kg` DECIMAL(5,2) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `personality` VARCHAR(255) DEFAULT NULL,
  `photo_path` VARCHAR(255) NOT NULL DEFAULT 'images/pets/default-pet.svg',
  `vaccination_status` ENUM('Fully Vaccinated', 'Partially Vaccinated', 'Pending') NOT NULL DEFAULT 'Pending',
  `health_info` TEXT DEFAULT NULL,
  `neutered_spayed` TINYINT(1) NOT NULL DEFAULT 0,
  `microchipped` TINYINT(1) NOT NULL DEFAULT 0,
  `adoption_status` ENUM('Available', 'Pending', 'Adopted') NOT NULL DEFAULT 'Available',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `added_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pets_category` (`category`),
  KEY `idx_pets_age_group` (`age_group`),
  KEY `idx_pets_gender` (`gender`),
  KEY `idx_pets_size` (`size`),
  KEY `idx_pets_adoption_status` (`adoption_status`),
  KEY `idx_pets_featured` (`is_featured`),
  KEY `fk_pets_added_by` (`added_by`),
  CONSTRAINT `fk_pets_added_by` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. adoption_applications
-- ============================================================================
CREATE TABLE IF NOT EXISTS `adoption_applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `pet_id` INT UNSIGNED NOT NULL,
  `applicant_phone` VARCHAR(30) NOT NULL,
  `applicant_address` VARCHAR(255) NOT NULL,
  `housing_type` ENUM('House with Yard', 'House without Yard', 'Apartment', 'Townhouse', 'Other') NOT NULL DEFAULT 'Apartment',
  `has_other_pets` TINYINT(1) NOT NULL DEFAULT 0,
  `other_pets_details` VARCHAR(255) DEFAULT NULL,
  `household_members` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `experience_level` ENUM('First-Time Owner', 'Some Experience', 'Experienced') NOT NULL DEFAULT 'First-Time Owner',
  `reason_for_adoption` TEXT NOT NULL,
  `status` ENUM('Pending', 'Under Review', 'Approved', 'Rejected', 'Withdrawn') NOT NULL DEFAULT 'Pending',
  `admin_notes` TEXT DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_adoption_user` (`user_id`),
  KEY `idx_adoption_pet` (`pet_id`),
  KEY `idx_adoption_status` (`status`),
  KEY `idx_adoption_user_pet_status` (`user_id`, `pet_id`, `status`),
  KEY `fk_adoption_reviewed_by` (`reviewed_by`),
  CONSTRAINT `fk_adoption_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_adoption_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_adoption_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. appointments
-- ============================================================================
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `pet_id` INT UNSIGNED DEFAULT NULL,
  `pet_name` VARCHAR(100) NOT NULL,
  `pet_type` VARCHAR(60) NOT NULL DEFAULT 'Dog',
  `service_type` ENUM('General Checkup', 'Vaccination', 'Dental Care', 'Grooming & Hygiene', 'Nutrition Consultation', 'Spay/Neuter Consultation', 'Emergency Follow-up', 'Deworming') NOT NULL,
  `vet_name` VARCHAR(120) DEFAULT 'Dr. Maya Patel',
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('Scheduled', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
  `admin_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appt_user` (`user_id`),
  KEY `idx_appt_pet` (`pet_id`),
  KEY `idx_appt_date` (`appointment_date`),
  KEY `idx_appt_status` (`status`),
  CONSTRAINT `fk_appt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. vaccinations
-- ============================================================================
CREATE TABLE IF NOT EXISTS `vaccinations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pet_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `vaccine_name` VARCHAR(120) NOT NULL,
  `dose_number` VARCHAR(40) DEFAULT 'Dose 1',
  `date_administered` DATE NOT NULL,
  `next_due_date` DATE DEFAULT NULL,
  `veterinarian` VARCHAR(120) NOT NULL DEFAULT 'Dr. Maya Patel',
  `batch_number` VARCHAR(80) DEFAULT NULL,
  `status` ENUM('Completed', 'Due Soon', 'Overdue', 'Scheduled') NOT NULL DEFAULT 'Completed',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vacc_pet` (`pet_id`),
  KEY `idx_vacc_user` (`user_id`),
  KEY `idx_vacc_next_due` (`next_due_date`),
  KEY `idx_vacc_status` (`status`),
  CONSTRAINT `fk_vacc_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vacc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. medical_records
-- ============================================================================
CREATE TABLE IF NOT EXISTS `medical_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pet_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `visit_date` DATE NOT NULL,
  `record_type` ENUM('Checkup', 'Treatment', 'Surgery', 'Lab Test', 'Prescription', 'Allergy', 'Dental') NOT NULL DEFAULT 'Checkup',
  `diagnosis` VARCHAR(255) NOT NULL,
  `treatment` TEXT NOT NULL,
  `medication` VARCHAR(255) DEFAULT NULL,
  `weight_kg` DECIMAL(5,2) DEFAULT NULL,
  `veterinarian` VARCHAR(120) NOT NULL DEFAULT 'Dr. Maya Patel',
  `follow_up_date` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_med_pet` (`pet_id`),
  KEY `idx_med_user` (`user_id`),
  KEY `idx_med_visit_date` (`visit_date`),
  KEY `idx_med_type` (`record_type`),
  CONSTRAINT `fk_med_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_med_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. reviews
-- ============================================================================
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `pet_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `comment` TEXT NOT NULL,
  `review_type` ENUM('Adoption Experience', 'Healthcare Service', 'General Feedback') NOT NULL DEFAULT 'Adoption Experience',
  `status` ENUM('Pending', 'Approved', 'Hidden') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rev_user` (`user_id`),
  KEY `idx_rev_pet` (`pet_id`),
  KEY `idx_rev_status` (`status`),
  KEY `idx_rev_rating` (`rating`),
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rev_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_rev_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DEMONSTRATION DATA
-- ============================================================================
-- SECURITY NOTE:
-- No real passwords or hosting credentials are stored in this SQL file.
-- Demo user rows below use an intentionally disabled placeholder password hash.
-- To sign in or create an administrator account:
--   1. Register a real account on register.php.
--   2. In phpMyAdmin, run:
--      UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `address`, `city`, `role`, `bio`, `status`) VALUES
(1, 'Aarav Sharma', 'aarav.demo@example.invalid', '$2y$10$DISABLED.PLACEHOLDER.HASH.REGISTER.VIA.WEBSITE.000000', '+91 98765 43210', '14 Blossom Lane', 'Jaipur', 'user', 'Happy dog dad who loves weekend park walks and animal rescue.', 'active'),
(2, 'Priya Nair', 'priya.demo@example.invalid', '$2y$10$DISABLED.PLACEHOLDER.HASH.REGISTER.VIA.WEBSITE.000000', '+91 98201 11223', '88 Lavender Heights', 'Pune', 'user', 'Gentle cat foster volunteer and cozy book lover.', 'active'),
(3, 'Rohan Verma', 'rohan.demo@example.invalid', '$2y$10$DISABLED.PLACEHOLDER.HASH.REGISTER.VIA.WEBSITE.000000', '+91 98111 44556', '22 Mint Garden Road', 'Bengaluru', 'user', 'Adopted our bunny Clover from PetNest and never looked back.', 'active');

INSERT INTO `pets` (`id`, `name`, `category`, `breed`, `age_months`, `age_group`, `gender`, `size`, `color`, `weight_kg`, `description`, `personality`, `photo_path`, `vaccination_status`, `health_info`, `neutered_spayed`, `microchipped`, `adoption_status`, `is_featured`, `added_by`) VALUES
(1, 'Mochi', 'Dog', 'Golden Retriever', 5, 'Baby', 'Female', 'Medium', 'Golden Cream', 11.50, 'Mochi is a sunshine-hearted puppy who greets everyone with a happy wiggle and soft paws. She loves squeaky plush toys, gentle belly rubs, and learning simple tricks for treats.', 'Playful, Gentle, Cuddly', 'images/pets/mochi.jpg', 'Partially Vaccinated', 'Healthy and active. First two puppy booster shots completed; final DHPP scheduled.', 0, 1, 'Available', 1, NULL),
(2, 'Luna', 'Cat', 'British Shorthair', 18, 'Young', 'Female', 'Small', 'Soft Lilac Grey', 4.10, 'Luna is a calm, plush-coated sweetheart who loves sunny windowsills, soft chin scratches, and curling up beside you during quiet evenings.', 'Affectionate, Calm, Tidy', 'images/pets/luna.jpg', 'Fully Vaccinated', 'Excellent health. Regular dental and wellness checks complete.', 1, 1, 'Available', 1, NULL),
(3, 'Biscuit', 'Dog', 'Pembroke Welsh Corgi', 24, 'Adult', 'Male', 'Medium', 'Apricot & White', 10.80, 'Biscuit is an energetic little loaf with big ears and an even bigger heart. He thrives on daily strolls, puzzle feeders, and family movie nights.', 'Cheerful, Smart, Loyal', 'images/pets/biscuit.jpg', 'Fully Vaccinated', 'Fit and healthy. Recommended moderate daily exercise to maintain ideal weight.', 1, 1, 'Available', 1, NULL),
(4, 'Clover', 'Rabbit', 'Holland Lop', 10, 'Young', 'Female', 'Small', 'Cream & Fawn', 1.65, 'Clover is an adorable floppy-eared bunny who enjoys crunchy romaine greens, soft fleece tunnels, and gentle head pats.', 'Sweet, Curious, Quiet', 'images/pets/clover.jpg', 'Fully Vaccinated', 'RHDV2 vaccinated. Healthy teeth and bright eyes.', 1, 0, 'Available', 1, NULL),
(5, 'Oliver', 'Cat', 'Orange Tabby', 4, 'Baby', 'Male', 'Small', 'Peach & Cream', 1.90, 'Oliver is a purring pocket of joy who chases feather wands, climbs cozy cat trees, and falls asleep right on your lap.', 'Curious, Brave, Lovable', 'images/pets/oliver.jpg', 'Partially Vaccinated', 'Dewormed and healthy. Second kitten booster due next month.', 0, 0, 'Available', 1, NULL),
(6, 'Pippin', 'Bird', 'Peach-Faced Lovebird', 14, 'Young', 'Male', 'Small', 'Pastel Green & Peach', 0.06, 'Pippin sings sweet morning melodies and loves millet sprays, colorful wooden swings, and chirping softly when you talk to him.', 'Musical, Social, Bright', 'images/pets/pippin.jpg', 'Pending', 'Avian wellness exam passed; clean feathers and healthy beak.', 0, 0, 'Available', 1, NULL),
(7, 'Daisy', 'Dog', 'Beagle', 36, 'Adult', 'Female', 'Medium', 'Tricolor', 12.20, 'Daisy is a friendly explorer who adores sniff walks, kids, and naps in soft blankets after playtime.', 'Friendly, Gentle, Nosey', 'images/pets/daisy.jpg', 'Fully Vaccinated', 'All core vaccines up to date. Ear cleaning recommended biweekly.', 1, 1, 'Available', 0, NULL),
(8, 'Willow', 'Cat', 'Ragdoll', 30, 'Adult', 'Female', 'Medium', 'Seal Bicolor', 4.80, 'Willow lives up to her breed name by melting into your arms like a fluffy cloud. She adores calm homes and gentle brushing.', 'Docile, Sweet, Graceful', 'images/pets/willow.jpg', 'Fully Vaccinated', 'Healthy coat and heart screening normal.', 1, 1, 'Pending', 0, NULL),
(9, 'Bruno', 'Dog', 'Labrador Retriever', 84, 'Senior', 'Male', 'Large', 'Chocolate Brown', 29.40, 'Bruno is a wise, tender soul looking for a cozy retirement home. He is house-trained, polite on a leash, and deeply grateful for warm hugs.', 'Calm, Wise, Devoted', 'images/pets/bruno.jpg', 'Fully Vaccinated', 'Mild joint stiffness managed well with glucosamine supplements and soft bedding.', 1, 1, 'Available', 0, NULL),
(10, 'Pebble', 'Small Pet', 'Syrian Hamster', 6, 'Young', 'Female', 'Small', 'Honey Cream', 0.14, 'Pebble is a gentle fluffball who delights in wheel sprints at dusk, digging cozy paper-bedding burrows, and nibbling apple slices.', 'Gentle, Busy, Adorable', 'images/pets/pebble.jpg', 'Pending', 'Healthy weight, bright eyes, and active temperament confirmed by exotic vet.', 0, 0, 'Available', 0, NULL),
(11, 'Sunny', 'Dog', 'Shih Tzu', 48, 'Adult', 'Male', 'Small', 'White & Soft Gold', 5.90, 'Sunny was happily adopted last week after charming his new family with his joyful trot and affectionate cuddles.', 'Happy, Gentle, Apartment-Friendly', 'images/pets/shih-tzu-sunny.jpg', 'Fully Vaccinated', 'Healthy and recently groomed before adoption.', 1, 1, 'Adopted', 0, NULL),
(12, 'Misty', 'Cat', 'Scottish Fold', 20, 'Young', 'Female', 'Small', 'Snow White', 3.70, 'Misty is a quiet daydreamer with expressive amber eyes who loves gentle chin rubs and cardboard castle naps.', 'Shy-at-first, Tender, Clean', 'images/pets/scottish-fold-misty.jpg', 'Fully Vaccinated', 'Healthy joints and ears; cleared by veterinarian.', 1, 1, 'Available', 0, NULL);

INSERT INTO `adoption_applications` (`id`, `user_id`, `pet_id`, `applicant_phone`, `applicant_address`, `housing_type`, `has_other_pets`, `other_pets_details`, `household_members`, `experience_level`, `reason_for_adoption`, `status`, `admin_notes`, `reviewed_at`) VALUES
(1, 1, 11, '+91 98765 43210', '14 Blossom Lane, Jaipur', 'House with Yard', 0, NULL, 3, 'Experienced', 'We want a gentle small dog to share our quiet home and daily evening walks.', 'Approved', 'Wonderful home environment and great references. Adoption finalized!', '2026-12-10 14:30:00'),
(2, 2, 8, '+91 98201 11223', '88 Lavender Heights, Pune', 'Apartment', 1, 'One calm 4-year-old tabby cat', 2, 'Experienced', 'Willow would be a loving, calm companion for our household and our gentle resident cat.', 'Under Review', 'Home check scheduled for this weekend.', NULL),
(3, 3, 4, '+91 98111 44556', '22 Mint Garden Road, Bengaluru', 'Apartment', 0, NULL, 2, 'Some Experience', 'I have a bunny-proofed balcony and indoor pen ready with fresh hay and toys.', 'Pending', NULL, NULL);

INSERT INTO `appointments` (`id`, `user_id`, `pet_id`, `pet_name`, `pet_type`, `service_type`, `vet_name`, `appointment_date`, `appointment_time`, `notes`, `status`, `admin_notes`) VALUES
(1, 1, 11, 'Sunny', 'Dog', 'General Checkup', 'Dr. Maya Patel', '2026-12-28', '10:30:00', 'Post-adoption wellness check and nutrition questions.', 'Confirmed', 'Room 2 reserved with Dr. Patel.'),
(2, 2, 8, 'Willow', 'Cat', 'Vaccination', 'Dr. Kabir Mehta', '2027-01-05', '15:00:00', 'Annual FVRCP booster reminder.', 'Scheduled', NULL),
(3, 3, 4, 'Clover', 'Rabbit', 'Nutrition Consultation', 'Dr. Ananya Rao', '2026-12-15', '11:00:00', 'Guidance on leafy greens rotation and hay quality.', 'Completed', 'Provided balanced rabbit diet chart.');

INSERT INTO `vaccinations` (`id`, `pet_id`, `user_id`, `vaccine_name`, `dose_number`, `date_administered`, `next_due_date`, `veterinarian`, `batch_number`, `status`, `notes`) VALUES
(1, 1, NULL, 'DHPP (Puppy Core)', 'Dose 2', '2026-11-28', '2026-12-28', 'Dr. Maya Patel', 'PN-DHPP-2601', 'Due Soon', 'Tolerated well, no soreness observed.'),
(2, 2, NULL, 'FVRCP', 'Annual Booster', '2026-08-14', '2027-08-14', 'Dr. Kabir Mehta', 'PN-FVR-8821', 'Completed', 'Clean bill of health.'),
(3, 3, NULL, 'Rabies', 'Annual Booster', '2026-09-20', '2027-09-20', 'Dr. Maya Patel', 'PN-RAB-4190', 'Completed', 'Valid vaccination certificate attached.'),
(4, 4, NULL, 'RHDV2', 'Annual Dose', '2026-10-02', '2027-10-02', 'Dr. Ananya Rao', 'PN-RHD-3312', 'Completed', 'Healthy weight and appetite post-vaccine.'),
(5, 11, 1, 'DHPP + Rabies', 'Annual Booster', '2026-11-12', '2027-11-12', 'Dr. Maya Patel', 'PN-COM-5504', 'Completed', 'Cleared prior to adoption.');

INSERT INTO `medical_records` (`id`, `pet_id`, `user_id`, `visit_date`, `record_type`, `diagnosis`, `treatment`, `medication`, `weight_kg`, `veterinarian`, `follow_up_date`, `notes`) VALUES
(1, 1, NULL, '2026-11-28', 'Checkup', 'Healthy puppy growth', 'Routine physical exam, heart/lung check, and deworming.', 'Oral puppy dewormer', 11.50, 'Dr. Maya Patel', '2026-12-28', 'Gaining weight nicely. Very playful temperament.'),
(2, 2, NULL, '2026-08-14', 'Dental', 'Mild plaque buildup on molars', 'Gentle ultrasonic dental polish and gum evaluation.', 'Dental water additive', 4.10, 'Dr. Kabir Mehta', '2027-02-14', 'Gums look pink and healthy.'),
(3, 9, NULL, '2026-11-05', 'Treatment', 'Mild age-related hip stiffness', 'Joint mobility plan, light walks, and supplement recommendation.', 'Glucosamine + Omega-3 chews', 29.40, 'Dr. Maya Patel', '2027-02-05', 'Responds warmly to massage and orthopedic bed.'),
(4, 11, 1, '2026-12-08', 'Checkup', 'Pre-adoption wellness clearance', 'Full exam, coat trim, ear cleaning, and microchip scan.', 'None required', 5.90, 'Dr. Maya Patel', '2027-06-08', 'Healthy and ready for his forever home!');

INSERT INTO `reviews` (`id`, `user_id`, `pet_id`, `rating`, `title`, `comment`, `review_type`, `status`) VALUES
(1, 1, 11, 5, 'The sweetest adoption experience!', 'PetNest made bringing Sunny home feel so warm and stress-free. Every health record and vaccine date was clearly documented, and the team checked in after our first week.', 'Adoption Experience', 'Approved'),
(2, 2, 2, 5, 'Caring vets and spotless cozy shelter', 'Dr. Patel and the PetNest team genuinely care about every animal. Our appointment started right on time and the care tips were super helpful.', 'Healthcare Service', 'Approved'),
(3, 3, 4, 5, 'So much love in one little place', 'From browsing pets online to tracking applications in the dashboard, everything feels thoughtful, friendly, and trustworthy. Highly recommend PetNest!', 'General Feedback', 'Approved');

COMMIT;
