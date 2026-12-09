-- ============================================================================
-- HomoeoZen Complete MySQL / MariaDB Schema (XAMPP Compatible)
-- Preserves existing compatible tables and records via IF NOT EXISTS and
-- non-destructive upserts.
-- Demonstration entries are explicitly labeled [DEMO] and contain no
-- fabricated clinical claims or references.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `homoeozen`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `homoeozen`;

-- ----------------------------------------------------------------------------
-- 1. Users (Doctors & Admins)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `qualification` VARCHAR(190) NOT NULL,
  `registration_no` VARCHAR(100) NULL,
  `institution` VARCHAR(190) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('doctor', 'admin') NOT NULL DEFAULT 'doctor',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `approval_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Doctor Profiles (1:1 extension of users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `doctor_profiles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `specialization` VARCHAR(150) NULL,
  `bio` TEXT NULL,
  `clinic_name` VARCHAR(190) NULL,
  `clinic_address` VARCHAR(255) NULL,
  `experience_years` SMALLINT UNSIGNED NULL,
  `verified_by` INT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_doctor_profiles_user` (`user_id`),
  KEY `idx_doctor_profiles_verified_by` (`verified_by`),
  CONSTRAINT `fk_doctor_profiles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_doctor_profiles_verifier`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Medicine Categories
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(100) NOT NULL,
  `name_bn` VARCHAR(100) NOT NULL,
  `description_en` VARCHAR(255) NULL,
  `description_bn` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_medicine_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Medicines
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(100) NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `name_en` VARCHAR(150) NOT NULL,
  `name_bn` VARCHAR(150) NOT NULL,
  `source_material_en` VARCHAR(190) NOT NULL,
  `source_material_bn` VARCHAR(190) NOT NULL,
  `category` ENUM('plant', 'mineral', 'animal') NOT NULL DEFAULT 'plant',
  `icon` VARCHAR(16) NOT NULL DEFAULT '🌿',
  `summary_en` TEXT NOT NULL,
  `summary_bn` TEXT NOT NULL,
  `traditional_reference_en` TEXT NULL,
  `traditional_reference_bn` TEXT NULL,
  `preparation_info_en` TEXT NULL,
  `preparation_info_bn` TEXT NULL,
  `safety_notes_en` TEXT NULL,
  `safety_notes_bn` TEXT NULL,
  `source_citation` TEXT NULL,
  `verification_status` ENUM('demo', 'verified') NOT NULL DEFAULT 'demo',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_medicines_slug` (`slug`),
  KEY `idx_medicines_category` (`category`),
  KEY `idx_medicines_category_id` (`category_id`),
  KEY `idx_medicines_status` (`verification_status`),
  KEY `idx_medicines_name_en` (`name_en`),
  CONSTRAINT `fk_medicines_category`
    FOREIGN KEY (`category_id`) REFERENCES `medicine_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure upgrades from earlier schema versions have category_id and detail columns
ALTER TABLE `medicines`
  ADD COLUMN IF NOT EXISTS `category_id` INT UNSIGNED NULL AFTER `slug`,
  ADD COLUMN IF NOT EXISTS `description_en` TEXT NULL AFTER `summary_bn`,
  ADD COLUMN IF NOT EXISTS `description_bn` TEXT NULL AFTER `description_en`,
  ADD COLUMN IF NOT EXISTS `usage_info_en` TEXT NULL AFTER `preparation_info_bn`,
  ADD COLUMN IF NOT EXISTS `usage_info_bn` TEXT NULL AFTER `usage_info_en`,
  ADD COLUMN IF NOT EXISTS `duration_info_en` TEXT NULL AFTER `usage_info_bn`,
  ADD COLUMN IF NOT EXISTS `duration_info_bn` TEXT NULL AFTER `duration_info_en`,
  ADD COLUMN IF NOT EXISTS `precautions_en` TEXT NULL AFTER `duration_info_bn`,
  ADD COLUMN IF NOT EXISTS `precautions_bn` TEXT NULL AFTER `precautions_en`,
  ADD COLUMN IF NOT EXISTS `contraindications_en` TEXT NULL AFTER `precautions_bn`,
  ADD COLUMN IF NOT EXISTS `contraindications_bn` TEXT NULL AFTER `contraindications_en`;

-- ----------------------------------------------------------------------------
-- 5. Medicine Indications
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_indications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `medicine_id` INT UNSIGNED NOT NULL,
  `title_en` VARCHAR(150) NOT NULL,
  `title_bn` VARCHAR(150) NOT NULL,
  `description_en` TEXT NOT NULL,
  `description_bn` TEXT NOT NULL,
  `evidence_level` ENUM('demo', 'traditional', 'observational', 'clinical') NOT NULL DEFAULT 'demo',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_indications_medicine` (`medicine_id`),
  CONSTRAINT `fk_indications_medicine`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Diseases
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `diseases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(100) NOT NULL,
  `category_en` VARCHAR(100) NULL,
  `category_bn` VARCHAR(100) NULL,
  `name_en` VARCHAR(150) NOT NULL,
  `name_bn` VARCHAR(150) NOT NULL,
  `description_en` TEXT NULL,
  `description_bn` TEXT NULL,
  `warning_signs_en` TEXT NULL,
  `warning_signs_bn` TEXT NULL,
  `reference_source` VARCHAR(255) NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_diseases_slug` (`slug`),
  KEY `idx_diseases_name_en` (`name_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `diseases`
  ADD COLUMN IF NOT EXISTS `category_en` VARCHAR(100) NULL AFTER `slug`,
  ADD COLUMN IF NOT EXISTS `category_bn` VARCHAR(100) NULL AFTER `category_en`,
  ADD COLUMN IF NOT EXISTS `warning_signs_en` TEXT NULL AFTER `description_bn`,
  ADD COLUMN IF NOT EXISTS `warning_signs_bn` TEXT NULL AFTER `warning_signs_en`,
  ADD COLUMN IF NOT EXISTS `reference_source` VARCHAR(255) NULL AFTER `warning_signs_bn`;

-- ----------------------------------------------------------------------------
-- 7. Symptoms
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `symptoms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(150) NOT NULL,
  `name_bn` VARCHAR(150) NOT NULL,
  `description_en` TEXT NULL,
  `description_bn` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_symptoms_slug` (`slug`),
  KEY `idx_symptoms_name_en` (`name_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Disease-Symptom Relationships (M:N)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `disease_symptoms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `disease_id` INT UNSIGNED NOT NULL,
  `symptom_id` INT UNSIGNED NOT NULL,
  `relevance_note_en` VARCHAR(255) NULL,
  `relevance_note_bn` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_disease_symptom` (`disease_id`, `symptom_id`),
  KEY `idx_ds_symptom` (`symptom_id`),
  CONSTRAINT `fk_ds_disease`
    FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ds_symptom`
    FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Medicine-Disease Relationships (M:N)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_diseases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `medicine_id` INT UNSIGNED NOT NULL,
  `disease_id` INT UNSIGNED NOT NULL,
  `relationship_note_en` VARCHAR(255) NULL,
  `relationship_note_bn` VARCHAR(255) NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_medicine_disease` (`medicine_id`, `disease_id`),
  KEY `idx_md_disease` (`disease_id`),
  CONSTRAINT `fk_md_medicine`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_md_disease`
    FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Medicine Reference Sources
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_sources` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `medicine_id` INT UNSIGNED NOT NULL,
  `source_title` VARCHAR(255) NOT NULL,
  `author_or_org` VARCHAR(190) NULL,
  `publication_details` VARCHAR(255) NULL,
  `page_number` VARCHAR(60) NULL,
  `source_url` VARCHAR(500) NULL,
  `verification_status` ENUM('demo', 'verified') NOT NULL DEFAULT 'demo',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_sources_medicine` (`medicine_id`),
  CONSTRAINT `fk_sources_medicine`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Bookmarks (Compatible with existing doctor.php API)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `user_id` INT UNSIGNED NOT NULL,
  `medicine_slug` VARCHAR(100) NOT NULL,
  `medicine_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `medicine_slug`),
  KEY `idx_bookmarks_medicine_id` (`medicine_id`),
  CONSTRAINT `fk_bookmarks_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bookmarks_medicine`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `bookmarks`
  ADD COLUMN IF NOT EXISTS `medicine_id` INT UNSIGNED NULL AFTER `medicine_slug`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- ----------------------------------------------------------------------------
-- 12. Private Notes (Compatible with existing doctor.php API)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `private_notes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `medicine_slug` VARCHAR(100) NOT NULL,
  `medicine_id` INT UNSIGNED NULL,
  `note` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_medicine_note` (`user_id`, `medicine_slug`),
  KEY `idx_notes_medicine_id` (`medicine_id`),
  CONSTRAINT `fk_notes_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notes_medicine`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `private_notes`
  ADD COLUMN IF NOT EXISTS `medicine_id` INT UNSIGNED NULL AFTER `medicine_slug`;

-- ----------------------------------------------------------------------------
-- 13. Activity Logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action_type` VARCHAR(60) NOT NULL,
  `entity_type` VARCHAR(60) NULL,
  `entity_id` VARCHAR(100) NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_activity_user_created` (`user_id`, `created_at`),
  KEY `idx_activity_action` (`action_type`),
  CONSTRAINT `fk_activity_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Password Resets
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`),
  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DEMONSTRATION SEED DATA (Clearly labeled [DEMO] for interface testing only)
-- ============================================================================

INSERT INTO `medicine_categories` (`slug`, `name_en`, `name_bn`, `description_en`, `description_bn`) VALUES
('plant', 'Plant Based', 'উদ্ভিদভিত্তিক', 'Preparations associated with botanical sources.', 'উদ্ভিদ উৎস সম্পর্কিত প্রস্তুতি।'),
('mineral', 'Mineral Based', 'খনিজভিত্তিক', 'Preparations associated with mineral sources.', 'খনিজ উৎস সম্পর্কিত প্রস্তুতি।'),
('animal', 'Animal Based', 'প্রাণীভিত্তিক', 'Preparations associated with animal-derived sources.', 'প্রাণীজ উৎস সম্পর্কিত প্রস্তুতি।')
ON DUPLICATE KEY UPDATE
  `name_en` = VALUES(`name_en`),
  `name_bn` = VALUES(`name_bn`);

INSERT INTO `medicines` (
  `slug`, `category_id`, `name_en`, `name_bn`, `source_material_en`, `source_material_bn`,
  `category`, `icon`, `summary_en`, `summary_bn`, `verification_status`
) VALUES
(
  'arnica',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'plant' LIMIT 1),
  'Arnica Montana', 'আর্নিকা মন্টানা', 'Arnica montana', 'Arnica montana',
  'plant', '🌿',
  'Reference entry for a homeopathic preparation traditionally associated with Arnica montana.',
  'Arnica montana থেকে প্রস্তুত হোমিওপ্যাথিক উপাদান সম্পর্কিত ঐতিহ্যগত রেফারেন্স এন্ট্রি।',
  'demo'
),
(
  'nux-vomica',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'plant' LIMIT 1),
  'Nux Vomica', 'নাক্স ভমিকা', 'Strychnos nux-vomica', 'Strychnos nux-vomica',
  'plant', '🌱',
  'Reference entry for a preparation associated with the Strychnos nux-vomica plant.',
  'Strychnos nux-vomica উদ্ভিদের সঙ্গে সম্পর্কিত প্রস্তুতির রেফারেন্স এন্ট্রি।',
  'demo'
),
(
  'belladonna',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'plant' LIMIT 1),
  'Belladonna', 'বেলাডোনা', 'Atropa belladonna', 'Atropa belladonna',
  'plant', '🍃',
  'Reference entry for a preparation associated with Atropa belladonna.',
  'Atropa belladonna উদ্ভিদের সঙ্গে সম্পর্কিত প্রস্তুতির রেফারেন্স এন্ট্রি।',
  'demo'
),
(
  'calcarea-carbonica',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'mineral' LIMIT 1),
  'Calcarea Carbonica', 'ক্যালকেরিয়া কার্বনিকা', 'Calcium carbonate', 'ক্যালসিয়াম কার্বোনেট',
  'mineral', '💎',
  'Reference entry for a homeopathic preparation associated with calcium carbonate.',
  'ক্যালসিয়াম কার্বোনেট সম্পর্কিত হোমিওপ্যাথিক প্রস্তুতির রেফারেন্স এন্ট্রি।',
  'demo'
),
(
  'silicea',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'mineral' LIMIT 1),
  'Silicea', 'সিলিসিয়া', 'Silica', 'সিলিকা',
  'mineral', '🪨',
  'Reference entry for a preparation associated with silica.',
  'সিলিকার সঙ্গে সম্পর্কিত প্রস্তুতির রেফারেন্স এন্ট্রি।',
  'demo'
),
(
  'apis-mellifica',
  (SELECT `id` FROM `medicine_categories` WHERE `slug` = 'animal' LIMIT 1),
  'Apis Mellifica', 'এপিস মেলিফিকা', 'Honeybee', 'মৌমাছি',
  'animal', '🦪',
  'Reference entry for a preparation associated with the honeybee.',
  'মৌমাছির সঙ্গে সম্পর্কিত প্রস্তুতির রেফারেন্স এন্ট্রি।',
  'demo'
)
ON DUPLICATE KEY UPDATE
  `category_id` = VALUES(`category_id`),
  `name_en` = VALUES(`name_en`),
  `name_bn` = VALUES(`name_bn`);

-- [DEMO] Placeholder Diseases (for testing relational queries only)
INSERT INTO `diseases` (`slug`, `category_en`, `category_bn`, `name_en`, `name_bn`, `description_en`, `description_bn`, `warning_signs_en`, `warning_signs_bn`, `reference_source`, `is_demo`) VALUES
('demo-condition-a', '[DEMO] General Reference', '[ডেমো] সাধারণ রেফারেন্স', '[DEMO] Sample Condition A', '[ডেমো] নমুনা অবস্থা ক',
 '[DEMO] Placeholder condition record for database relationship testing only. Not clinical guidance.',
 '[ডেমো] ডেটাবেজ সম্পর্ক পরীক্ষার জন্য নমুনা অবস্থা রেকর্ড। এটি চিকিৎসা নির্দেশনা নয়।',
 '[DEMO] Seek conventional urgent medical assessment for severe, sudden, or worsening symptoms, high fever, breathing difficulty, or neurological changes.',
 '[ডেমো] তীব্র, আকস্মিক বা ক্রমাবনতিশীল লক্ষণ, উচ্চ জ্বর, শ্বাসকষ্ট বা স্নায়বিক পরিবর্তনের ক্ষেত্রে প্রচলিত জরুরি চিকিৎসা মূল্যায়ন নিন।',
 '[DEMO] Unverified placeholder — attach textbook or clinical reference source.', 1),
('demo-condition-b', '[DEMO] General Reference', '[ডেমো] সাধারণ রেফারেন্স', '[DEMO] Sample Condition B', '[ডেমো] নমুনা অবস্থা খ',
 '[DEMO] Placeholder condition record for database relationship testing only. Not clinical guidance.',
 '[ডেমো] ডেটাবেজ সম্পর্ক পরীক্ষার জন্য নমুনা অবস্থা খ রেকর্ড। এটি চিকিৎসা নির্দেশনা নয়।',
 '[DEMO] Seek conventional medical evaluation if red-flag symptoms are present.',
 '[ডেমো] বিপদজনক লক্ষণ উপস্থিত থাকলে প্রচলিত চিকিৎসা মূল্যায়ন নিন।',
 '[DEMO] Unverified placeholder — attach textbook or clinical reference source.', 1)
ON DUPLICATE KEY UPDATE
  `category_en` = VALUES(`category_en`),
  `category_bn` = VALUES(`category_bn`),
  `name_en` = VALUES(`name_en`),
  `warning_signs_en` = VALUES(`warning_signs_en`),
  `warning_signs_bn` = VALUES(`warning_signs_bn`),
  `reference_source` = VALUES(`reference_source`);

-- [DEMO] Placeholder Symptoms (for testing relational queries only)
INSERT INTO `symptoms` (`slug`, `name_en`, `name_bn`, `description_en`, `description_bn`) VALUES
('demo-symptom-1', '[DEMO] Sample Symptom 1', '[ডেমো] নমুনা লক্ষণ ১',
 '[DEMO] Placeholder symptom record for relationship testing.',
 '[ডেমো] সম্পর্ক পরীক্ষার জন্য নমুনা লক্ষণ রেকর্ড।'),
('demo-symptom-2', '[DEMO] Sample Symptom 2', '[ডেমো] নমুনা লক্ষণ ২',
 '[DEMO] Placeholder symptom record for relationship testing.',
 '[ডেমো] সম্পর্ক পরীক্ষার জন্য নমুনা লক্ষণ ২ রেকর্ড।')
ON DUPLICATE KEY UPDATE
  `name_en` = VALUES(`name_en`);

-- [DEMO] Disease-Symptom links
INSERT IGNORE INTO `disease_symptoms` (`disease_id`, `symptom_id`, `relevance_note_en`, `relevance_note_bn`)
SELECT d.`id`, s.`id`, '[DEMO] Sample relationship for testing', '[ডেমো] পরীক্ষার জন্য নমুনা সম্পর্ক'
FROM `diseases` d, `symptoms` s
WHERE d.`slug` = 'demo-condition-a' AND s.`slug` IN ('demo-symptom-1', 'demo-symptom-2');

-- [DEMO] Medicine-Disease links
INSERT IGNORE INTO `medicine_diseases` (`medicine_id`, `disease_id`, `relationship_note_en`, `relationship_note_bn`, `is_demo`)
SELECT m.`id`, d.`id`, '[DEMO] Placeholder link — not verified clinical association', '[ডেমো] নমুনা সংযোগ — যাচাইকৃত চিকিৎসা তথ্য নয়', 1
FROM `medicines` m, `diseases` d
WHERE m.`slug` = 'arnica' AND d.`slug` = 'demo-condition-a';

-- [DEMO] Medicine Indications (placeholder only)
INSERT INTO `medicine_indications` (`medicine_id`, `title_en`, `title_bn`, `description_en`, `description_bn`, `evidence_level`)
SELECT `id`,
       '[DEMO] Sample Indication Entry',
       '[ডেমো] নমুনা নির্দেশনা এন্ট্রি',
       '[DEMO] Replace with verified materia medica indication and traceable source before publication.',
       '[ডেমো] প্রকাশের আগে যাচাইকৃত Materia Medica ও উৎসসহ প্রতিস্থাপন করুন।',
       'demo'
FROM `medicines`
WHERE `slug` = 'arnica'
  AND NOT EXISTS (
    SELECT 1 FROM `medicine_indications` mi WHERE mi.`medicine_id` = `medicines`.`id`
  );

-- [DEMO] Medicine Reference Sources (placeholder only)
INSERT INTO `medicine_sources` (`medicine_id`, `source_title`, `author_or_org`, `publication_details`, `page_number`, `verification_status`)
SELECT `id`,
       '[DEMO] Unverified Placeholder Source',
       'Administrator Entry Required',
       'Attach verified pharmacopoeia or materia medica details',
       'N/A',
       'demo'
FROM `medicines`
WHERE `slug` = 'arnica'
  AND NOT EXISTS (
    SELECT 1 FROM `medicine_sources` ms WHERE ms.`medicine_id` = `medicines`.`id`
  );
