-- Human AI schema. Import with: mysql -u root humanai < sql/schema.sql
-- Or via phpMyAdmin: create database `humanai`, then Import this file.

CREATE DATABASE IF NOT EXISTS `humanai`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `humanai`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `project_plans`;
DROP TABLE IF EXISTS `proposals`;
DROP TABLE IF EXISTS `plagiarism_reports`;
DROP TABLE IF EXISTS `humanize_jobs`;
DROP TABLE IF EXISTS `citations`;
DROP TABLE IF EXISTS `documents`;
DROP TABLE IF EXISTS `licenses`;
DROP TABLE IF EXISTS `modules`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `tenants`;

CREATE TABLE `tenants` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NULL,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `modules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(60) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `licenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `tenant_id` INT UNSIGNED NULL,
    `module_id` INT UNSIGNED NOT NULL,
    `status` ENUM('active','suspended','expired') NOT NULL DEFAULT 'active',
    `starts_at` DATETIME NULL,
    `expires_at` DATETIME NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_licenses_user` (`user_id`),
    KEY `idx_licenses_tenant` (`tenant_id`),
    KEY `idx_licenses_module` (`module_id`),
    CONSTRAINT `fk_lic_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lic_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lic_module` FOREIGN KEY (`module_id`) REFERENCES `modules`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `documents` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `original_filename` VARCHAR(255) NULL,
    `storage_path` VARCHAR(500) NULL,
    `mime_type` VARCHAR(120) NULL,
    `parsed_structure` LONGTEXT NULL COMMENT 'JSON: headings, paragraphs, style',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_doc_user` (`user_id`),
    CONSTRAINT `fk_doc_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `citations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `document_id` INT UNSIGNED NULL,
    `doi` VARCHAR(190) NULL,
    `title` VARCHAR(500) NOT NULL,
    `authors` VARCHAR(1000) NULL,
    `year` SMALLINT NULL,
    `venue` VARCHAR(255) NULL,
    `source_api` VARCHAR(60) NULL COMMENT 'crossref|openalex|semantic_scholar',
    `raw_json` LONGTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_cit_doc` (`document_id`),
    KEY `idx_cit_doi` (`doi`),
    CONSTRAINT `fk_cit_doc` FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `humanize_jobs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `document_id` INT UNSIGNED NULL,
    `mode` ENUM('humanize','dehumanize') NOT NULL DEFAULT 'humanize',
    `source_text` LONGTEXT NOT NULL,
    `result_text` LONGTEXT NULL,
    `tone` VARCHAR(60) NULL,
    `model` VARCHAR(120) NULL,
    `citations_per_paragraph` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
    `error` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_hj_user` (`user_id`),
    CONSTRAINT `fk_hj_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_hj_doc` FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `plagiarism_reports` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `document_id` INT UNSIGNED NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `provider` VARCHAR(60) NOT NULL,
    `external_id` VARCHAR(190) NULL,
    `similarity_score` DECIMAL(5,2) NULL,
    `report_url` VARCHAR(500) NULL,
    `raw_json` LONGTEXT NULL,
    `status` ENUM('submitted','processing','complete','failed') NOT NULL DEFAULT 'submitted',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_pr_doc` (`document_id`),
    KEY `idx_pr_user` (`user_id`),
    CONSTRAINT `fk_pr_doc` FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `proposals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `problem_statement` TEXT NULL,
    `objectives` TEXT NULL,
    `methodology` TEXT NULL,
    `scope` TEXT NULL,
    `timeline` TEXT NULL,
    `budget` DECIMAL(12,2) NULL,
    `content_md` LONGTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_prop_user` (`user_id`),
    CONSTRAINT `fk_prop_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `project_plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `proposal_id` INT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `phases_json` LONGTEXT NULL COMMENT 'JSON: [{name,start,end,deliverables}]',
    `tasks_json` LONGTEXT NULL COMMENT 'JSON: WBS',
    `cost_items_json` LONGTEXT NULL COMMENT 'JSON: [{item,qty,unit_cost,total}]',
    `total_cost` DECIMAL(12,2) NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `status` ENUM('draft','active','done','cancelled') NOT NULL DEFAULT 'draft',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_pp_user` (`user_id`),
    CONSTRAINT `fk_pp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pp_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposals`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(80) NOT NULL,
    `entity` VARCHAR(80) NULL,
    `entity_id` VARCHAR(80) NULL,
    `data` LONGTEXT NULL,
    `ip` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed modules (the 7 feature modules)
INSERT INTO `modules` (`code`, `name`, `description`) VALUES
    ('humanize',     'Humanize',      'Rewrite AI-generated text into natural, human-sounding prose.'),
    ('dehumanize',   'Dehumanize',    'Reformat/rewrite human text into AI-formal style while preserving the template structure.'),
    ('citations',    'Citations',     'Cross-reference scholar citations via CrossRef / OpenAlex / Semantic Scholar.'),
    ('template',     'Template',      'Upload a Word template/questionnaire and extract headings & structure.'),
    ('plagiarism',   'Plagiarism',    'Submit documents to plagiarism providers (Copyleaks / Turnitin TCA).'),
    ('proposal',     'Proposal',      'Draft research proposals with structured sections.'),
    ('project_plan', 'Project Plan',  'Project plan, execution plan, and proposed costing.');

-- Seed a default tenant. The admin user is created via:  php bin/install.php
INSERT INTO `tenants` (`name`) VALUES ('Default');
