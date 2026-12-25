-- ====================================================================
-- THE MATRIX - Database Table Definitions
-- Target Database: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- Table Prefix: thematrix_
-- Execution: Run via db-proxy.php or MySQL CLI
-- ====================================================================

-- 1. Users Table (Tenant Admins & Account Owners with Magic Link Auth)
CREATE TABLE IF NOT EXISTS `thematrix_users` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `company` VARCHAR(255) DEFAULT NULL,
    `magic_link_hash` VARCHAR(255) DEFAULT NULL,
    `token_expires_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Projects Table (Containers for Matrix Sets)
CREATE TABLE IF NOT EXISTS `thematrix_projects` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `user_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `share_token` VARCHAR(64) NOT NULL UNIQUE,
    `allow_public_view` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_projects` (`user_id`),
    CONSTRAINT `fk_thematrix_project_user` FOREIGN KEY (`user_id`) REFERENCES `thematrix_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Cards Table (Items being scored and plotted)
CREATE TABLE IF NOT EXISTS `thematrix_cards` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `url` VARCHAR(1000) DEFAULT NULL,
    `image_url` VARCHAR(500) DEFAULT NULL,
    `color` VARCHAR(32) DEFAULT '#3b82f6',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_project_cards` (`project_id`),
    CONSTRAINT `fk_thematrix_card_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Dimensions Table (Custom scoring axes: Bipolar, Numeric, Likert)
CREATE TABLE IF NOT EXISTS `thematrix_dimensions` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `scale_type` ENUM('bipolar', 'numeric', 'likert') DEFAULT 'bipolar',
    `min_value` DECIMAL(6,2) DEFAULT -2.00,
    `max_value` DECIMAL(6,2) DEFAULT 2.00,
    `step` DECIMAL(6,2) DEFAULT 1.00,
    `min_label` VARCHAR(255) NOT NULL DEFAULT 'Low / Undifferentiated',
    `max_label` VARCHAR(255) NOT NULL DEFAULT 'High / Differentiated',
    `mid_label` VARCHAR(255) DEFAULT 'Moderate / Neutral',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_project_dimensions` (`project_id`),
    CONSTRAINT `fk_thematrix_dim_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Presets Table (Saved arrangements: X, Y, optional Z, and quadrant names)
CREATE TABLE IF NOT EXISTS `thematrix_presets` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `x_dimension_id` CHAR(36) NOT NULL,
    `y_dimension_id` CHAR(36) NOT NULL,
    `z_dimension_id` CHAR(36) DEFAULT NULL,
    `quad_tl_name` VARCHAR(255) NOT NULL DEFAULT 'Top Left',
    `quad_tr_name` VARCHAR(255) NOT NULL DEFAULT 'Top Right',
    `quad_bl_name` VARCHAR(255) NOT NULL DEFAULT 'Bottom Left',
    `quad_br_name` VARCHAR(255) NOT NULL DEFAULT 'Bottom Right',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_project_presets` (`project_id`),
    CONSTRAINT `fk_thematrix_preset_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_preset_x` FOREIGN KEY (`x_dimension_id`) REFERENCES `thematrix_dimensions`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_preset_y` FOREIGN KEY (`y_dimension_id`) REFERENCES `thematrix_dimensions`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_preset_z` FOREIGN KEY (`z_dimension_id`) REFERENCES `thematrix_dimensions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Surveys Table (Collaborative survey campaigns)
CREATE TABLE IF NOT EXISTS `thematrix_surveys` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `slug` VARCHAR(64) NOT NULL UNIQUE,
    `status` ENUM('active', 'closed') DEFAULT 'active',
    `include_certainty` TINYINT(1) DEFAULT 1,
    `allow_comments` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_project_surveys` (`project_id`),
    INDEX `idx_survey_slug` (`slug`),
    CONSTRAINT `fk_thematrix_survey_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Respondents Table (Participants submitting ratings)
CREATE TABLE IF NOT EXISTS `thematrix_respondents` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `survey_id` CHAR(36) DEFAULT NULL,
    `project_id` CHAR(36) NOT NULL,
    `respondent_name` VARCHAR(255) DEFAULT 'Anonymous',
    `respondent_email` VARCHAR(255) DEFAULT NULL,
    `respondent_role` VARCHAR(255) DEFAULT NULL,
    `is_admin_entry` TINYINT(1) DEFAULT 0,
    `ip_hash` VARCHAR(64) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_survey_respondents` (`survey_id`),
    INDEX `idx_project_respondents` (`project_id`),
    CONSTRAINT `fk_thematrix_resp_survey` FOREIGN KEY (`survey_id`) REFERENCES `thematrix_surveys`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_resp_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Scores Table (Card ratings across dimensions)
CREATE TABLE IF NOT EXISTS `thematrix_scores` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `respondent_id` CHAR(36) NOT NULL,
    `card_id` CHAR(36) NOT NULL,
    `dimension_id` CHAR(36) NOT NULL,
    `score_value` DECIMAL(6,2) NOT NULL,
    `normalized_score` DECIMAL(6,2) NOT NULL, -- Normalized to [-100, 100] for unified cross-scale plotting
    `certainty_weight` TINYINT DEFAULT 2,    -- 1 = Gut feel, 2 = Moderate, 3 = High confidence
    `comment` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_score_resp` (`respondent_id`),
    INDEX `idx_score_card` (`card_id`),
    INDEX `idx_score_dim` (`dimension_id`),
    UNIQUE KEY `uniq_resp_card_dim` (`respondent_id`, `card_id`, `dimension_id`),
    CONSTRAINT `fk_thematrix_score_resp` FOREIGN KEY (`respondent_id`) REFERENCES `thematrix_respondents`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_score_card` FOREIGN KEY (`card_id`) REFERENCES `thematrix_cards`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_thematrix_score_dim` FOREIGN KEY (`dimension_id`) REFERENCES `thematrix_dimensions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Collaborators Table (Project Viewers / Editors)
CREATE TABLE IF NOT EXISTS `thematrix_collaborators` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `user_id` CHAR(36) DEFAULT NULL,
    `email` VARCHAR(255) NOT NULL,
    `role` ENUM('editor', 'viewer') DEFAULT 'viewer',
    `invite_token` VARCHAR(64) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_collab_project` (`project_id`),
    CONSTRAINT `fk_thematrix_collab_project` FOREIGN KEY (`project_id`) REFERENCES `thematrix_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
