SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS attestations;
DROP TABLE IF EXISTS attestation_types;
DROP TABLE IF EXISTS instructor_parking;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS course_materials;
DROP TABLE IF EXISTS grades;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS semesters;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(80) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL
);

CREATE TABLE semesters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL
);

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    credits INT NOT NULL DEFAULT 3,
    department VARCHAR(100) NOT NULL,
    course_fee DECIMAL(10,2) NOT NULL DEFAULT 1200.00,
    instructor_compensation DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    section_code VARCHAR(20) NOT NULL,
    semester_id INT NOT NULL,
    instructor_user_id INT NULL,
    meeting_days VARCHAR(40) DEFAULT NULL,
    meeting_time VARCHAR(40) DEFAULT NULL,
    room VARCHAR(40) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (semester_id) REFERENCES semesters(id),
    FOREIGN KEY (instructor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_section (course_id, section_code, semester_id)
);

CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT NOT NULL,
    section_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_enrollment (student_user_id, section_id)
);

CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    student_user_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present','absent','late') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_attendance (section_id, student_user_id, attendance_date)
);

CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    student_user_id INT NOT NULL,
    grade_type VARCHAR(40) NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT NULL,
    payment_date DATE NOT NULL,
    status ENUM('paid','partial','pending') NOT NULL DEFAULT 'paid',
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE instructor_parking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_user_id INT NOT NULL UNIQUE,
    parking_zone VARCHAR(20) NOT NULL,
    parking_spot VARCHAR(20) NOT NULL,
    note VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    audience ENUM('all','students','instructors','registrars') NOT NULL DEFAULT 'all',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE course_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(255) NULL,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(160) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE attestation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    label VARCHAR(150) NOT NULL,
    description TEXT NULL,
    processing_days INT NOT NULL DEFAULT 3,
    fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE attestations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT NOT NULL,
    attestation_type_id INT NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    language ENUM('English','Arabic','Bilingual') NOT NULL DEFAULT 'English',
    delivery_method ENUM('Digital Copy','Printed Copy','Digital + Printed') NOT NULL DEFAULT 'Digital Copy',
    copies INT NOT NULL DEFAULT 1,
    is_urgent TINYINT(1) NOT NULL DEFAULT 0,
    request_note TEXT NULL,
    registrar_note TEXT NULL,
    status ENUM('pending','under_review','approved','rejected','issued') NOT NULL DEFAULT 'pending',
    fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estimated_days INT NOT NULL DEFAULT 3,
    reference_code VARCHAR(50) DEFAULT NULL,
    processed_by INT DEFAULT NULL,
    issued_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (attestation_type_id) REFERENCES attestation_types(id),
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO roles (id, name, label) VALUES
(1, 'system_administrator', 'System Administrator'),
(2, 'registrar', 'Registrar'),
(3, 'instructor', 'Instructor'),
(4, 'student', 'Student');

INSERT INTO users (id, full_name, email, password, role_id, status) VALUES
(1, 'System Admin', 'admin@uniflow.test', '$2y$12$AMU8nXvmiXJxH95oTzKT4.gMT2HJuych33COP6ebzsfBsY/zCOiAG', 1, 'active'),
(2, 'Maya Registrar', 'registrar@uniflow.test', '$2y$12$AMU8nXvmiXJxH95oTzKT4.gMT2HJuych33COP6ebzsfBsY/zCOiAG', 2, 'active'),
(3, 'Dr. Adam Instructor', 'instructor@uniflow.test', '$2y$12$AMU8nXvmiXJxH95oTzKT4.gMT2HJuych33COP6ebzsfBsY/zCOiAG', 3, 'active'),
(4, 'Lina Student', 'student@uniflow.test', '$2y$12$AMU8nXvmiXJxH95oTzKT4.gMT2HJuych33COP6ebzsfBsY/zCOiAG', 4, 'active'),
(5, 'Omar Student', 'omar.student@uniflow.test', '$2y$12$AMU8nXvmiXJxH95oTzKT4.gMT2HJuych33COP6ebzsfBsY/zCOiAG', 4, 'active');

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'UniFlow University Management'),
('support_email', 'support@uniflow.test'),
('maintenance_mode', 'off');

INSERT INTO semesters (id, name, start_date, end_date) VALUES
(1, 'Spring 2026', '2026-01-15', '2026-05-30'),
(2, 'Fall 2026', '2026-09-01', '2026-12-20');

INSERT INTO courses (id, course_code, title, credits, department, course_fee, instructor_compensation) VALUES
(1, 'CS101', 'Introduction to Programming', 3, 'Computer Science', 1400.00, 2400.00),
(2, 'MATH201', 'Discrete Mathematics', 3, 'Mathematics', 1250.00, 2200.00),
(3, 'ENG150', 'Academic Writing', 2, 'English', 900.00, 1800.00);

INSERT INTO sections (id, course_id, section_code, semester_id, instructor_user_id, meeting_days, meeting_time, room) VALUES
(1, 1, 'A', 1, 3, 'Mon/Wed', '10:00 - 11:15', 'Lab 201'),
(2, 2, 'B', 1, 3, 'Tue/Thu', '12:00 - 13:15', 'Room 310'),
(3, 3, 'A', 1, 3, 'Fri', '09:00 - 11:00', 'Room 110');

INSERT INTO enrollments (id, student_user_id, section_id) VALUES
(1, 4, 1),
(2, 4, 2),
(3, 5, 1),
(4, 5, 3);

INSERT INTO attendance (section_id, student_user_id, attendance_date, status) VALUES
(1, 4, '2026-03-01', 'present'),
(1, 5, '2026-03-01', 'late'),
(2, 4, '2026-03-02', 'present');

INSERT INTO grades (section_id, student_user_id, grade_type, score) VALUES
(1, 4, 'Assignment', 92.50),
(1, 4, 'Midterm', 88.00),
(1, 5, 'Assignment', 86.00),
(2, 4, 'Quiz', 89.00),
(2, 4, 'Midterm', 84.00),
(3, 5, 'Essay', 78.00);

INSERT INTO payments (student_user_id, amount_paid, payment_method, payment_date, status, note) VALUES
(4, 900.00, 'Card', '2026-03-05', 'partial', 'Initial tuition installment'),
(5, 500.00, 'Cash', '2026-03-07', 'partial', 'Partial tuition payment');

INSERT INTO instructor_parking (instructor_user_id, parking_zone, parking_spot, note) VALUES
(3, 'A', 'A1', 'Main faculty parking');

INSERT INTO announcements (title, message, audience, created_by) VALUES
('Welcome to UniFlow', 'The new semester portal is now live. Please review your dashboard regularly.', 'all', 1),
('CS101 Reminder', 'Please submit your first programming task before Friday.', 'students', 3);

INSERT INTO course_materials (section_id, title, description, file_path, uploaded_by) VALUES
(1, 'Week 1 Slides', 'Programming basics and course overview.', 'https://example.com/week1-slides.pdf', 3),
(2, 'Logic Notes', 'Introductory discrete mathematics notes.', 'https://example.com/logic-notes.pdf', 3);

INSERT INTO attestation_types (id, name, label, description, processing_days, fee, is_active) VALUES
(1, 'enrollment_certificate', 'Enrollment Certificate', 'Confirms that the student is officially registered in the current semester.', 2, 10.00, 1),
(2, 'transcript_attestation', 'Transcript Attestation', 'Official attested academic transcript for embassies, employers, or transfers.', 5, 25.00, 1),
(3, 'tuition_payment_certificate', 'Tuition Payment Certificate', 'Confirms paid tuition and current financial standing.', 3, 15.00, 1),
(4, 'graduation_certificate', 'Graduation Attestation', 'For graduated students who need an attested completion confirmation.', 5, 30.00, 1),
(5, 'attendance_certificate', 'Attendance Attestation', 'Confirms attendance and registration load for the student.', 3, 12.00, 1),
(6, 'expected_graduation_certificate', 'Expected Graduation Certificate', 'States the student''s expected graduation term based on records.', 4, 18.00, 1);

INSERT INTO attestations (student_user_id, attestation_type_id, purpose, language, delivery_method, copies, is_urgent, request_note, registrar_note, status, fee_amount, estimated_days, reference_code, processed_by, issued_at) VALUES
(4, 1, 'For embassy appointment', 'English', 'Digital Copy', 1, 0, 'Need a stamped certificate for visa processing.', NULL, 'pending', 10.00, 2, NULL, NULL, NULL),
(4, 2, 'For scholarship sponsor records', 'Bilingual', 'Digital + Printed', 2, 1, 'Sponsor requested both English and Arabic copies.', 'Prepared and issued by registrar office.', 'issued', 25.00, 5, 'ATT-20260301-DEMO1', 2, '2026-03-02 11:00:00');

INSERT INTO audit_logs (user_id, action, entity_type, entity_id) VALUES
(1, 'Initial system setup', 'system', NULL),
(2, 'Initial course and section data', 'system', NULL),
(3, 'Initial academic records', 'system', NULL),
(2, 'Attestation service setup', 'attestations', NULL);
