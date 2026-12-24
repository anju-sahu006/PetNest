-- ============================================================================
-- PetNest - Non-Destructive Pet Image Patch
-- Run this in InfinityFree phpMyAdmin ONLY if you already imported the database.
-- It updates Sunny (Shih Tzu) and Misty (Scottish Fold) to their own dedicated
-- breed-matched local photographs without modifying or deleting any other rows.
-- ============================================================================

UPDATE `pets`
SET `photo_path` = 'images/pets/shih-tzu-sunny.jpg'
WHERE `name` = 'Sunny' AND `breed` = 'Shih Tzu';

UPDATE `pets`
SET `photo_path` = 'images/pets/scottish-fold-misty.jpg'
WHERE `name` = 'Misty' AND `breed` = 'Scottish Fold';
