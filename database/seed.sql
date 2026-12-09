USE mindwell;

-- Demo accounts use the local-only sample password @na12di34ne.
-- Change this sample password before any non-local deployment.
INSERT INTO users (username, email, password_hash, role) VALUES
('mindwell-admin', 'admin@mindwell.local', '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6', 'admin'),
('alex-counsellor', 'eminent@mindwell.com', '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6', 'counsellor'),
('nabintu-counsellor', 'nabintu@mindwell.com', '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6', 'counsellor'),
('agatesi-counsellor', 'agatesi@mindwell.com', '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6', 'counsellor'),
('sam-client', 'sam@gmail.com', '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6', 'client');

INSERT INTO counsellors (user_id, full_name, specialization, email) VALUES
((SELECT id FROM users WHERE email = 'eminent@mindwell.com'), 'Eminent Sindikubwabo', 'Anxiety and stress', 'eminent@mindwell.com'),
((SELECT id FROM users WHERE email = 'nabintu@mindwell.com'), 'Nabintu fortune', 'Relationships and life changes', 'nabintu@mindwell.com'),
((SELECT id FROM users WHERE email = 'agatesi@mindwell.com'), 'Agatesi Aimeline', 'Self-esteem and wellbeing', 'agatesi@mindwell.com');

INSERT INTO clients (user_id, full_name, phone, email) VALUES
((SELECT id FROM users WHERE email = 'sam@gmail.com'), 'Sam Rivera', '555-0101', 'sam@gmail.com'),
(NULL, 'Jordan Lee', '555-0102', 'jordan@gmail.com');

INSERT INTO sessions (counsellor_id, client_id, session_date, mode, status, notes) VALUES
((SELECT id FROM counsellors WHERE email = 'eminent@mindwell.com'),
 (SELECT id FROM clients WHERE email = 'sam@gmail.com'),
 DATE_ADD(NOW(), INTERVAL 3 DAY), 'video', 'confirmed', 'Initial check-in. Discussed goals and preferred coping strategies.'),
((SELECT id FROM counsellors WHERE email = 'nabintu@mindwell.com'),
 (SELECT id FROM clients WHERE email = 'jordan@gmail.com'),
 DATE_ADD(NOW(), INTERVAL 5 DAY), 'in_person', 'requested', '');
