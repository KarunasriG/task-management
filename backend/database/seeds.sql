-- Sample Data for Secure Multi-Role Task Management System
-- PASSWORD: password@123

-- 1. Insert Users
INSERT INTO users (first_name, last_name, email, password_hash) VALUES
('KarunaSri', 'Gaddam', 'admin@pixelvide.com', crypt('password@123', gen_salt('bf'))),
('Suresh', 'Naidu', 'suresh@pixelvide.com', crypt('password@123', gen_salt('bf'))),
('Ramesh', 'Reddy', 'ramesh@pixelvide.com', crypt('password@123', gen_salt('bf'))),
('Praveen', 'Kumar', 'praveen@pixelvide.com', crypt('password@123', gen_salt('bf'))),
('Sai', 'Kumar', 'sai@pixelvide.com', crypt('password@123', gen_salt('bf')));

-- 2. Assign Roles (IDs: 1=admin, 2=manager, 3=employee)
-- Admin (ID 1) has all roles
INSERT INTO user_roles (user_id, role_id) VALUES (1, 1), (1, 2), (1, 3);

-- Managers (IDs 2, 3, 4) have manager and employee roles
INSERT INTO user_roles (user_id, role_id) VALUES 
(2, 2), (2, 3),
(3, 2), (3, 3),
(4, 2), (4, 3);

-- Employee (ID 5) only has employee role
INSERT INTO user_roles (user_id, role_id) VALUES (5, 3);

-- 3. Sample Tasks
INSERT INTO tasks (title, description, priority, status, due_date, created_by, assigned_to) VALUES
('System Architecture Review', 'Review the new modular architecture for scalability.', 'High', 'Pending', CURRENT_DATE + INTERVAL '5 days', 1, 2),
('API Documentation', 'Document all authentication and task management endpoints.', 'Medium', 'In Progress', CURRENT_DATE + INTERVAL '3 days', 2, 5),
('Security Audit', 'Perform a security audit on the token-based authentication.', 'High', 'Completed', CURRENT_DATE - INTERVAL '1 day', 1, 3);
