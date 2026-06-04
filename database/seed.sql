-- Database seed data for Internal Company Communication System
USE `company_comm_db`;

-- Disable foreign key checks during seeding
SET FOREIGN_KEY_CHECKS = 0;

-- Clear existing data
TRUNCATE TABLE `poll_votes`;
TRUNCATE TABLE `poll_options`;
TRUNCATE TABLE `polls`;
TRUNCATE TABLE `meeting_participants`;
TRUNCATE TABLE `meetings`;
TRUNCATE TABLE `task_assignments`;
TRUNCATE TABLE `tasks`;
TRUNCATE TABLE `announcement_views`;
TRUNCATE TABLE `announcements`;
TRUNCATE TABLE `attachments`;
TRUNCATE TABLE `message_stars`;
TRUNCATE TABLE `message_reactions`;
TRUNCATE TABLE `message_reads`;
TRUNCATE TABLE `messages`;
TRUNCATE TABLE `conversation_members`;
TRUNCATE TABLE `conversations`;
TRUNCATE TABLE `teams`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `departments`;
TRUNCATE TABLE `roles`;
TRUNCATE TABLE `system_settings`;

-- 1. Seed Roles
INSERT INTO `roles` (`id`, `name`, `permissions`) VALUES
(1, 'Admin', '{"manage_employees": true, "manage_departments": true, "manage_groups": true, "system_settings": true, "audit_logs": true, "announcements_company": true}'),
(2, 'Manager', '{"create_dept_groups": true, "assign_tasks": true, "schedule_meetings": true, "announcements_dept": true, "view_dept_reports": true}'),
(3, 'Employee', '{"send_messages": true, "receive_messages": true, "create_groups": true, "upload_files": true}');

-- 2. Seed Departments
INSERT INTO `departments` (`id`, `name`, `manager_id`) VALUES
(1, 'Human Resources', NULL),
(2, 'Information Technology', NULL),
(3, 'Finance', NULL),
(4, 'Operations', NULL),
(5, 'Sales', NULL),
(6, 'Marketing', NULL);

-- 3. Seed Users
-- Passwords are all hashed for 'Password123' using bcrypt: $2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG
INSERT INTO `users` (`id`, `employee_id`, `name`, `email`, `password`, `role_id`, `department_id`, `designation`, `phone`, `status`) VALUES
(1, 'EMP001', 'Alice Admin', 'admin@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 1, 2, 'System Administrator', '+15550101', 'online'),
(2, 'EMP002', 'Bob Manager', 'manager@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 2, 2, 'IT Manager', '+15550102', 'online'),
(3, 'EMP003', 'Charlie Developer', 'developer@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 3, 2, 'Senior Software Engineer', '+15550103', 'away'),
(4, 'EMP004', 'David HR', 'hr@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 3, 1, 'HR Specialist', '+15550104', 'busy'),
(5, 'EMP005', 'Emma Sales', 'sales@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 3, 5, 'Sales Executive', '+15550105', 'offline'),
(6, 'EMP006', 'Fiona Marketing', 'marketing@company.com', '$2y$10$e0MYzXy6F27wG7V9qM7r5.C2mQ2eX8b6w9rD2G5qW0S8v7y1Xy9oG', 3, 6, 'Marketing Manager', '+15550106', 'online');

-- Update Department Managers
UPDATE `departments` SET `manager_id` = 2 WHERE `id` = 2; -- Bob is IT Manager
UPDATE `departments` SET `manager_id` = 4 WHERE `id` = 1; -- David is HR Manager/Specialist
UPDATE `departments` SET `manager_id` = 6 WHERE `id` = 6; -- Fiona is Marketing Manager

-- 4. Seed Conversations (Automatic Department Groups)
INSERT INTO `conversations` (`id`, `name`, `is_group`, `created_by`, `department_id`, `description`) VALUES
(1, 'Human Resources', 1, 1, 1, 'Official discussion channel for the Human Resources department.'),
(2, 'Information Technology', 1, 1, 2, 'Official discussion channel for the IT department.'),
(3, 'Finance', 1, 1, 3, 'Official discussion channel for the Finance department.'),
(4, 'Operations', 1, 1, 4, 'Official discussion channel for the Operations department.'),
(5, 'Sales', 1, 1, 5, 'Official discussion channel for the Sales department.'),
(6, 'Marketing', 1, 1, 6, 'Official discussion channel for the Marketing department.');

-- 5. Seed Conversation Members (Auto-join departments)
-- HR Dept (ID: 1): David HR (ID: 4)
INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `is_admin`) VALUES (1, 4, 1);
-- IT Dept (ID: 2): Alice Admin (1), Bob Manager (2), Charlie Dev (3)
INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `is_admin`) VALUES 
(2, 1, 0),
(2, 2, 1),
(2, 3, 0);
-- Sales Dept (ID: 5): Emma Sales (5)
INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `is_admin`) VALUES (5, 5, 1);
-- Marketing Dept (ID: 6): Fiona Marketing (6)
INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `is_admin`) VALUES (6, 6, 1);

-- 6. Seed System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('max_failed_logins', '5'),
('lockout_duration', '900'), -- 15 minutes
('session_timeout', '1800'), -- 30 minutes
('company_name', 'Company Connect Inc.'),
('allowed_file_types', 'pdf,doc,docx,xls,xlsx,ppt,jpg,png,gif,mp4'),
('max_file_size', '20971520'); -- 20MB in bytes

-- 7. Seed Initial Pinned Announcement
INSERT INTO `announcements` (`id`, `title`, `content`, `created_by`, `type`, `is_pinned`, `expires_at`) VALUES
(1, 'Welcome to Company Connect!', '<p>Welcome to our new internal communication portal. Use this system to chat with colleagues, join department groups, coordinate tasks, schedule meetings, and share project documents securely.</p><p>For any technical questions, reach out to the IT department group.</p>', 1, 'company_wide', 1, '2026-12-31 23:59:59');

SET FOREIGN_KEY_CHECKS = 1;
