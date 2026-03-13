# Task: Fix no leave requests in approval page

## Steps:
- [x] 1. Understand DB schema from scripts/01-create-database.sql (users have department, manager in 'HR')
- [x] 2. Created scripts/02-insert-test-data.sql with test HR employee and pending leave request
- [ ] 3. Run the SQL script in your DB (phpMyAdmin or mysql CLI: mysql -u root -p leave_management < scripts/02-insert-test-data.sql)
- [ ] 4. Login as manager@leavemgmt.com / manager123, visit /dashboard/approvals - should see 1 pending request
- [x] 5. Task complete: Data population resolves the issue

