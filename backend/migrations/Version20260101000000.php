<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema: users, categories, tasks, task_category, refresh_tokens, password_reset_requests, daily_reports.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                email VARCHAR(180) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                full_name VARCHAR(120) NOT NULL,
                roles JSON NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_users_email (email),
                INDEX idx_users_active (is_active),
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE categories (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                name VARCHAR(80) NOT NULL,
                slug VARCHAR(96) NOT NULL,
                color VARCHAR(9) NOT NULL DEFAULT '#6366f1',
                created_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_categories_slug (slug),
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE tasks (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                title VARCHAR(180) NOT NULL,
                description TEXT NULL,
                status ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
                priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
                due_date DATE NULL,
                completed_at DATETIME NULL,
                created_by_id BIGINT UNSIGNED NOT NULL,
                assigned_to_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_tasks_status (status),
                INDEX idx_tasks_priority (priority),
                INDEX idx_tasks_due_date (due_date),
                INDEX idx_tasks_assigned_to_id (assigned_to_id),
                INDEX idx_tasks_created_at (created_at),
                INDEX idx_tasks_status_due_priority (status, due_date, priority),
                FULLTEXT INDEX ft_tasks_title_description (title, description),
                CONSTRAINT fk_tasks_created_by FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE RESTRICT,
                CONSTRAINT fk_tasks_assigned_to FOREIGN KEY (assigned_to_id) REFERENCES users (id) ON DELETE SET NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE task_category (
                task_id BIGINT UNSIGNED NOT NULL,
                category_id BIGINT UNSIGNED NOT NULL,
                INDEX idx_tc_category (category_id),
                CONSTRAINT fk_tc_task FOREIGN KEY (task_id) REFERENCES tasks (id) ON DELETE CASCADE,
                CONSTRAINT fk_tc_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE,
                PRIMARY KEY (task_id, category_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE refresh_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                revoked_at DATETIME NULL,
                user_agent VARCHAR(255) NULL,
                ip VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_rt_token_hash (token_hash),
                INDEX idx_rt_user_id (user_id),
                INDEX idx_rt_expires_at (expires_at),
                CONSTRAINT fk_rt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE password_reset_requests (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                consumed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_prr_token_hash (token_hash),
                INDEX idx_prr_user_id (user_id),
                CONSTRAINT fk_prr_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE daily_reports (
                id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
                report_date DATE NOT NULL,
                total_tasks INT NOT NULL,
                completed_tasks INT NOT NULL,
                pending_tasks INT NOT NULL,
                overdue_tasks INT NOT NULL,
                payload JSON NOT NULL,
                generated_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_dr_report_date (report_date),
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS daily_reports');
        $this->addSql('DROP TABLE IF EXISTS password_reset_requests');
        $this->addSql('DROP TABLE IF EXISTS refresh_tokens');
        $this->addSql('DROP TABLE IF EXISTS task_category');
        $this->addSql('DROP TABLE IF EXISTS tasks');
        $this->addSql('DROP TABLE IF EXISTS categories');
        $this->addSql('DROP TABLE IF EXISTS users');
    }
}
