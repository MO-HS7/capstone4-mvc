-- Sheba Admin Database Seeds
-- Insert sample data for testing

-- Insert users
INSERT INTO users (name, email, password, role, status) VALUES
('System Administrator', 'admin@sheba.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active'),
('Content Editor', 'editor@sheba.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor', 'active'),
('Content Viewer', 'viewer@sheba.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'viewer', 'active');

-- Insert sample projects
INSERT INTO projects (title, description, status, priority, start_date, end_date, budget, progress, assigned_to, created_by) VALUES
('Website Redesign', 'Complete redesign of the company website with modern UI/UX', 'in_progress', 'high', '2024-01-15', '2024-03-15', 15000.00, 65, 2, 1),
('Mobile App Development', 'Development of mobile application for iOS and Android', 'planning', 'medium', '2024-02-01', '2024-06-01', 25000.00, 10, 2, 1),
('Database Migration', 'Migration of legacy database to new cloud infrastructure', 'completed', 'urgent', '2023-11-01', '2023-12-15', 8000.00, 100, 1, 1),
('Content Management System', 'Implementation of new CMS for content management', 'on_hold', 'low', '2024-03-01', '2024-05-01', 12000.00, 25, 2, 1);

-- Insert sample publications
INSERT INTO publications (title, description, type, status, published_at, author_id, download_count) VALUES
('Annual Report 2023', 'Comprehensive annual report covering all activities and achievements', 'report', 'published', '2024-01-10 10:00:00', 1, 45),
('Project Guidelines', 'Guidelines and best practices for project management', 'document', 'published', '2024-01-15 14:30:00', 2, 23),
('Company Brochure', 'Marketing brochure showcasing company services', 'document', 'published', '2024-01-20 09:15:00', 2, 67),
('Technical Documentation', 'Technical documentation for system administrators', 'document', 'draft', NULL, 1, 0);

-- Insert sample messages
INSERT INTO messages (subject, content, sender_name, sender_email, sender_phone, priority, status, assigned_to) VALUES
('Website Inquiry', 'I am interested in your web development services. Could you please provide more information about your packages and pricing?', 'Ahmed Hassan', 'ahmed.hassan@email.com', '+966501234567', 'medium', 'unread', 2),
('Technical Support', 'We are experiencing issues with the login system. Users are unable to access their accounts since yesterday.', 'Sarah Al-Mahmoud', 'sarah.mahmoud@company.com', '+966507654321', 'high', 'read', 1),
('Partnership Proposal', 'We would like to discuss a potential partnership opportunity. Our company specializes in digital marketing and we believe there could be synergies.', 'Mohammed Al-Rashid', 'mohammed.rashid@marketing.com', '+966509876543', 'medium', 'replied', 1),
('Bug Report', 'Found a bug in the dashboard where the statistics are not updating correctly. The numbers seem to be cached from yesterday.', 'Fatima Al-Zahra', 'fatima.zahra@tester.com', '+966502468135', 'low', 'unread', 2);

-- Insert system settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Sheba Admin Dashboard', 'string', 'Name of the application'),
('site_description', 'Administrative dashboard for Sheba organization', 'string', 'Description of the application'),
('max_upload_size', '10485760', 'number', 'Maximum file upload size in bytes (10MB)'),
('maintenance_mode', 'false', 'boolean', 'Enable/disable maintenance mode'),
('email_notifications', 'true', 'boolean', 'Enable/disable email notifications'),
('default_language', 'en', 'string', 'Default language for the application'),
('items_per_page', '10', 'number', 'Default number of items per page in listings');

-- Insert sample activity logs
INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) VALUES
(1, 'login', 'user', 1, 'User logged in successfully', '192.168.1.100'),
(1, 'create', 'project', 1, 'Created new project: Website Redesign', '192.168.1.100'),
(2, 'login', 'user', 2, 'User logged in successfully', '192.168.1.101'),
(2, 'update', 'project', 1, 'Updated project progress to 65%', '192.168.1.101'),
(1, 'create', 'publication', 1, 'Published new document: Annual Report 2023', '192.168.1.100'),
(2, 'reply', 'message', 3, 'Replied to partnership proposal message', '192.168.1.101');

