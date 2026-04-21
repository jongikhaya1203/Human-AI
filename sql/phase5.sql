-- Phase 5 additions: Literature Review + Long-form Writer.
-- Run AFTER sql/schema.sql is in place.
-- mysql -u root humanai < sql/phase5.sql

USE `humanai`;

-- Add new module rows (idempotent via ON DUPLICATE KEY UPDATE).
INSERT INTO `modules` (`code`, `name`, `description`) VALUES
    ('literature_review', 'Literature Review', 'Topic-driven literature review with up to 30 auto-extracted citations and LLM-synthesized prose.'),
    ('longform_write',    'Long-form Writer', 'Draft long manuscripts section-by-section from a heading outline; persists to MySQL.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

CREATE TABLE IF NOT EXISTS `literature_reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `topic` VARCHAR(500) NOT NULL,
    `scope` TEXT NULL,
    `target_citation_count` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `model` VARCHAR(120) NULL,
    `content_md` LONGTEXT NULL,
    `citations_json` LONGTEXT NULL COMMENT 'JSON array of {title,authors,year,doi,source_api}',
    `status` ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
    `error` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_lr_user` (`user_id`),
    CONSTRAINT `fk_lr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `manuscripts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `target_word_count` INT UNSIGNED NOT NULL DEFAULT 5000,
    `tone` VARCHAR(60) NULL,
    `outline_json` LONGTEXT NULL COMMENT 'JSON: [{level,heading,note}]',
    `status` ENUM('draft','generating','done','failed') NOT NULL DEFAULT 'draft',
    `model` VARCHAR(120) NULL,
    `citations_per_paragraph` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_ms_user` (`user_id`),
    CONSTRAINT `fk_ms_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `manuscript_sections` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `manuscript_id` INT UNSIGNED NOT NULL,
    `position` INT UNSIGNED NOT NULL,
    `heading` VARCHAR(500) NOT NULL,
    `level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `note` TEXT NULL,
    `content_md` LONGTEXT NULL,
    `word_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
    `error` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_sec_ms` (`manuscript_id`),
    KEY `idx_sec_order` (`manuscript_id`, `position`),
    CONSTRAINT `fk_sec_ms` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;
