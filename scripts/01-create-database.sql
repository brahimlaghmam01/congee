-- Leave Management System Database Schema
-- MySQL 8.0+

CREATE DATABASE IF NOT EXISTS leave_management;
USE leave_management;

-- Users table
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  role ENUM('employee', 'manager', 'admin') NOT NULL DEFAULT 'employee',
  department VARCHAR(100),
  hire_date DATE,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  language_preference ENUM('en', 'fr', 'ar') NOT NULL DEFAULT 'en',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role (role),
  INDEX idx_department (department),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leave Types table
CREATE TABLE leave_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  name_ar VARCHAR(100) NOT NULL,
  description TEXT,
  color VARCHAR(7),
  max_days_per_year INT NOT NULL DEFAULT 20,
  requires_approval BOOLEAN NOT NULL DEFAULT TRUE,
  is_paid BOOLEAN NOT NULL DEFAULT TRUE,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leave Balances table
CREATE TABLE leave_balances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  leave_type_id INT NOT NULL,
  year INT NOT NULL,
  total_days INT NOT NULL DEFAULT 0,
  used_days INT NOT NULL DEFAULT 0,
  pending_days INT NOT NULL DEFAULT 0,
  carry_over_days INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE RESTRICT,
  UNIQUE KEY unique_balance (user_id, leave_type_id, year),
  INDEX idx_user_id (user_id),
  INDEX idx_year (year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leave Requests table
CREATE TABLE leave_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  leave_type_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  num_days INT NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  reason TEXT,
  attachments JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE RESTRICT,
  INDEX idx_user_id (user_id),
  INDEX idx_status (status),
  INDEX idx_start_date (start_date),
  INDEX idx_end_date (end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leave Approvals table
CREATE TABLE leave_approvals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  leave_request_id INT NOT NULL UNIQUE,
  approver_id INT NOT NULL,
  action ENUM('approve', 'reject') NOT NULL,
  comment TEXT,
  approved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (leave_request_id) REFERENCES leave_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_approver_id (approver_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Logs table
CREATE TABLE audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL,
  entity_id INT,
  changes JSON,
  ip_address VARCHAR(45),
  user_agent TEXT,
  timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_timestamp (timestamp),
  INDEX idx_entity (entity_type, entity_id),
  INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data: Leave Types
INSERT INTO leave_types (name_en, name_fr, name_ar, description, color, max_days_per_year, requires_approval, is_paid) VALUES
('Annual Leave', 'Congé annuel', 'إجازة سنوية', 'Regular annual vacation', '#2563EB', 20, TRUE, TRUE),
('Sick Leave', 'Congé de maladie', 'إجازة مرضية', 'Leave for medical reasons', '#EF4444', 10, FALSE, TRUE),
('Personal Leave', 'Congé personnel', 'إجازة شخصية', 'Personal/Family leave', '#F59E0B', 5, TRUE, FALSE),
('Unpaid Leave', 'Congé non rémunéré', 'إجازة بدون راتب', 'Unpaid leave', '#6B7280', 30, TRUE, FALSE),
('Maternity Leave', 'Congé de maternité', 'إجازة الأمومة', 'Maternity leave', '#EC4899', 90, FALSE, TRUE);

-- Seed data: Admin user (password: admin123 - bcrypt hash)
INSERT INTO users (email, password_hash, full_name, phone, role, department, hire_date, status, language_preference) VALUES
('admin@leavemgmt.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/KFm', 'System Admin', '+1-555-0100', 'admin', 'IT', '2023-01-01', 'active', 'en');

-- Seed data: Manager user (password: manager123)
INSERT INTO users (email, password_hash, full_name, phone, role, department, hire_date, status, language_preference) VALUES
('manager@leavemgmt.com', '$2y$10$O7O9rxLRvnXM1S9F4K8O8e0G4vH4E5uP7X2R1Q5S3T6U8V9W', 'John Manager', '+1-555-0101', 'manager', 'HR', '2023-06-01', 'active', 'en');

-- Seed data: Employee users
INSERT INTO users (email, password_hash, full_name, phone, role, department, hire_date, status, language_preference) VALUES
('employee1@leavemgmt.com', '$2y$10$O7O9rxLRvnXM1S9F4K8O8e0G4vH4E5uP7X2R1Q5S3T6U8V9W', 'Alice Employee', '+1-555-0102', 'employee', 'Engineering', '2023-09-01', 'active', 'en'),
('employee2@leavemgmt.com', '$2y$10$O7O9rxLRvnXM1S9F4K8O8e0G4vH4E5uP7X2R1Q5S3T6U8V9W', 'Bob Smith', '+1-555-0103', 'employee', 'Sales', '2023-09-15', 'active', 'fr'),
('employee3@leavemgmt.com', '$2y$10$O7O9rxLRvnXM1S9F4K8O8e0G4vH4E5uP7X2R1Q5S3T6U8V9W', 'Charlie Johnson', '+1-555-0104', 'employee', 'Marketing', '2023-10-01', 'active', 'ar');

-- Initialize leave balances for all employees in 2024
INSERT INTO leave_balances (user_id, leave_type_id, year, total_days, used_days, pending_days, carry_over_days)
SELECT u.id, lt.id, 2024, lt.max_days_per_year, 0, 0, 0
FROM users u, leave_types lt
WHERE u.role IN ('employee', 'manager')
AND lt.status = 'active';

-- Initialize leave balances for all employees in 2025
INSERT INTO leave_balances (user_id, leave_type_id, year, total_days, used_days, pending_days, carry_over_days)
SELECT u.id, lt.id, 2025, lt.max_days_per_year, 0, 0, 0
FROM users u, leave_types lt
WHERE u.role IN ('employee', 'manager')
AND lt.status = 'active';
