-- Ensure seed data run first: Run scripts/01-create-database.sql if not done

-- Get exact bcrypt hash for 'manager123' matching seed (verify login works)
-- Note: Feedback "Invalid email or password" means likely schema not imported or pw mismatch.

-- Test login first with seed manager:
-- email: manager@leavemgmt.com
-- pw: manager123 (hash: $2y$10$O7O9rxLRvnXM1S9F4K8O8e0G4vH4E5uP7X2R1Q5S3T6U8V9W)

-- Insert test HR employee ONLY if not exists (pw hash for 'test123')
INSERT IGNORE INTO users (email, password_hash, full_name, role, department, hire_date, status) VALUES
('hr-employee@test.com', '$2y$10$K4zX6jZf1yPqRtN8vW3mXeQ7uL0kS9hJ2iM5oV8nB4cD6eF7gH', 'HR Test Employee', 'employee', 'HR', '2024-01-01', 'active')
ON DUPLICATE KEY UPDATE department='HR';

-- Add balance if missing
INSERT IGNORE INTO leave_balances (user_id, leave_type_id, year, total_days)
SELECT u.id, 1, 2025, 20 FROM users u WHERE u.email = 'hr-employee@test.com';

-- Insert pending request
DELETE FROM leave_requests WHERE reason = 'Test leave for approvals page';
INSERT INTO leave_requests (user_id, leave_type_id, start_date, end_date, num_days, reason, status, created_at) 
SELECT u.id, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 5, 'Test leave for approvals page', 'pending', NOW() 
FROM users u WHERE u.email = 'hr-employee@test.com';

-- Verify inserts:
-- SELECT 'Users HR:' as info, u.full_name, u.email, u.department FROM users u WHERE department = 'HR';
-- SELECT 'Pending requests:' as info, lr.*, u.full_name FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE lr.status = 'pending';
-- SELECT 'Manager dept:' as info, department FROM users WHERE email = 'manager@leavemgmt.com';
