SET NAMES utf8mb4;

INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `roles`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin@example.com', '$argon2id$v=19$m=65536,t=4,p=1$ZmFrZXNhbHRmb3JzZWVk$0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcd', 'System Administrator', JSON_ARRAY('ROLE_ADMIN','ROLE_USER'), 1, NOW(), NOW()),
(2, 'user@example.com',  '$argon2id$v=19$m=65536,t=4,p=1$ZmFrZXNhbHRmb3JzZWVk$0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcd', 'Default User',         JSON_ARRAY('ROLE_USER'),               1, NOW(), NOW());

INSERT INTO `categories` (`name`, `slug`, `color`, `created_at`) VALUES
('Backend',       'backend',       '#0ea5e9', NOW()),
('Frontend',      'frontend',      '#22c55e', NOW()),
('Documentation', 'documentation', '#a855f7', NOW()),
('Bugfix',        'bugfix',        '#ef4444', NOW()),
('Research',      'research',      '#f59e0b', NOW());

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `due_date`, `created_by_id`, `assigned_to_id`, `created_at`, `updated_at`) VALUES
('Configure JWT key rotation',    'Define rotation policy for the RS256 signing keys and document the procedure.',     'in_progress', 'high',     '2026-05-10', 1, 1, NOW(), NOW()),
('Fix overdue badge color',       'The overdue indicator on the kanban card uses the warning color instead of error.', 'pending',     'medium',   '2026-05-02', 1, 2, NOW(), NOW()),
('Write API integration tests',   'Cover task CRUD and refresh token rotation under PHPUnit.',                          'pending',     'high',     '2026-05-15', 1, 1, NOW(), NOW()),
('Update onboarding doc',         'Add the OpenSSL fallback path for Windows users running XAMPP.',                     'completed',   'low',      '2026-04-20', 1, 2, NOW(), NOW()),
('Investigate slow report query', 'Profile the daily report aggregation, attach EXPLAIN output.',                       'in_progress', 'critical', '2026-04-30', 1, 1, NOW(), NOW()),
('Translate UI strings',          'Spanish strings for the reports module are missing.',                                'pending',     'low',      '2026-05-25', 1, 2, NOW(), NOW());

INSERT INTO `task_category` (`task_id`, `category_id`) VALUES
(1, 1), (2, 2), (3, 1), (3, 4), (4, 3), (5, 1), (5, 5), (6, 2), (6, 3);
