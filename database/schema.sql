SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `daily_reports`;
DROP TABLE IF EXISTS `password_reset_requests`;
DROP TABLE IF EXISTS `refresh_tokens`;
DROP TABLE IF EXISTS `task_category`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`         VARCHAR(180) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name`     VARCHAR(120) NOT NULL,
    `roles`         JSON NOT NULL,
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL,
    `updated_at`    DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_email` (`email`),
    KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(80) NOT NULL,
    `slug`       VARCHAR(96) NOT NULL,
    `color`      VARCHAR(9) NOT NULL DEFAULT '#6366f1',
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tasks` (
    `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`            VARCHAR(180) NOT NULL,
    `description`      TEXT NULL,
    `status`           ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    `priority`         ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    `due_date`         DATE NULL,
    `completed_at`     DATETIME NULL,
    `created_by_id`    BIGINT UNSIGNED NOT NULL,
    `assigned_to_id`   BIGINT UNSIGNED NULL,
    `created_at`       DATETIME NOT NULL,
    `updated_at`       DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tasks_status` (`status`),
    KEY `idx_tasks_priority` (`priority`),
    KEY `idx_tasks_due_date` (`due_date`),
    KEY `idx_tasks_assigned_to_id` (`assigned_to_id`),
    KEY `idx_tasks_created_at` (`created_at`),
    KEY `idx_tasks_status_due_priority` (`status`, `due_date`, `priority`),
    FULLTEXT KEY `ft_tasks_title_description` (`title`, `description`),
    CONSTRAINT `fk_tasks_created_by`  FOREIGN KEY (`created_by_id`)  REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_tasks_assigned_to` FOREIGN KEY (`assigned_to_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_category` (
    `task_id`     BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`task_id`, `category_id`),
    KEY `idx_tc_category` (`category_id`),
    CONSTRAINT `fk_tc_task`     FOREIGN KEY (`task_id`)     REFERENCES `tasks` (`id`)      ON DELETE CASCADE,
    CONSTRAINT `fk_tc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `refresh_tokens` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `revoked_at` DATETIME NULL,
    `user_agent` VARCHAR(255) NULL,
    `ip`         VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_rt_token_hash` (`token_hash`),
    KEY `idx_rt_user_id` (`user_id`),
    KEY `idx_rt_expires_at` (`expires_at`),
    CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_requests` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `consumed_at`DATETIME NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_prr_token_hash` (`token_hash`),
    KEY `idx_prr_user_id` (`user_id`),
    CONSTRAINT `fk_prr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `daily_reports` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `report_date`     DATE NOT NULL,
    `total_tasks`     INT NOT NULL,
    `completed_tasks` INT NOT NULL,
    `pending_tasks`   INT NOT NULL,
    `overdue_tasks`   INT NOT NULL,
    `payload`         JSON NOT NULL,
    `generated_at`    DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_dr_report_date` (`report_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
