USE mindwell;

UPDATE users
SET password_hash = '$2y$10$uMGnYMzI2YN5ApUQMaaIO.HB9Z7Y3awFofz6CmQvUInMT6XwdrVh6'
WHERE email IN (
    'admin@mindwell.local',
    'alex@mindwell.local',
    'jamie@mindwell.local',
    'taylor@mindwell.local',
    'sam@mindwell.local'
);
