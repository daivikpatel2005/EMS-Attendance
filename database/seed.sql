-- EMS Seeding Script

-- Insert Departments
INSERT INTO `departments` (`id`, `name`, `description`) VALUES
(1, 'S_Admin', 'System Administration Department'),
(2, 'admin', 'General Administration Department'),
(3, 'Management', 'Management Team'),
(4, 'Development', 'Software Development Team'),
(5, 'Design', 'UI/UX and Graphic Design Team');

-- Insert Employees
INSERT INTO `employees` (`id`, `employee_id`, `full_name`, `email`, `phone`, `department_id`, `designation`, `join_date`, `status`) VALUES
(1, 'EMS-001', 'Super Admin', 'superadmin@123', '1234567890', 1, 'Chief Executive Officer', '2026-01-01', 'Active'),
(2, 'EMS-002', 'Admin User', 'admin@techwave.io', '0987654321', 2, 'HR Manager', '2026-01-01', 'Active'),
(3, 'EMS-003', 'Manager User', 'manager1@123', '1122334455', 3, 'Project Manager', '2026-01-01', 'Active'),
(4, 'EMS-004', 'Developer One', 'dev1@123', '5566778899', 4, 'Senior Developer', '2026-01-01', 'Active'),
(5, 'EMS-005', 'Designer One', 'designers1@123', '9988776655', 5, 'UI/UX Designer', '2026-01-01', 'Active');

-- Insert Users (Password: user@123)
-- Hash: $2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC
INSERT INTO `users` (`id`, `employee_table_id`, `email`, `password`, `role_id`, `is_active`) VALUES
(1, 1, 'superadmin@123', '$2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC', 1, 1),
(2, 2, 'admin@techwave.io', '$2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC', 2, 1),
(3, 3, 'manager1@123', '$2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC', 3, 1),
(4, 4, 'dev1@123', '$2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC', 4, 1),
(5, 5, 'designers1@123', '$2y$10$sbUUiCmBQUPruiSl3LfLWe2qNWQRTEGF0f/d6MNoXpuZksZprJ.IC', 4, 1);

-- Update department heads
UPDATE departments SET manager_id = 3 WHERE id IN (4, 5);
