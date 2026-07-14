<?php
$DB_HOST = 'localhost';
$DB_NAME = 'university_system';
$DB_USER = 'root';
$DB_PASS = '';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$schemaReady = true;
$schemaMessage = '';

function us_table_exists(mysqli $conn, string $table): bool {
    $tableEscaped = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$tableEscaped}'");
    return $result && $result->num_rows > 0;
}

function us_column_exists(mysqli $conn, string $table, string $column): bool {
    $tableEscaped = $conn->real_escape_string($table);
    $columnEscaped = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$tableEscaped}` LIKE '{$columnEscaped}'");
    return $result && $result->num_rows > 0;
}

function us_required_tables_present(mysqli $conn, array $tables): bool {
    foreach ($tables as $table) {
        if (!us_table_exists($conn, $table)) {
            return false;
        }
    }
    return true;
}

function us_ensure_schema(mysqli $conn): array {
    $required = ['roles', 'users', 'courses', 'sections', 'enrollments'];
    if (!us_required_tables_present($conn, $required)) {
        return [
            false,
            'Core database tables are missing. Import database.sql into the university_system database in phpMyAdmin, then reload the page.'
        ];
    }

    if (!us_column_exists($conn, 'courses', 'course_fee')) {
        $conn->query("ALTER TABLE courses ADD COLUMN course_fee DECIMAL(10,2) NOT NULL DEFAULT 1200.00 AFTER department");
    }
    if (!us_column_exists($conn, 'courses', 'instructor_compensation')) {
        $conn->query("ALTER TABLE courses ADD COLUMN instructor_compensation DECIMAL(10,2) NOT NULL DEFAULT 2000.00 AFTER course_fee");
    }

    $conn->query("UPDATE courses SET course_fee = CASE course_code WHEN 'CS101' THEN 1400 WHEN 'MATH201' THEN 1250 WHEN 'ENG150' THEN 900 ELSE course_fee END WHERE course_fee = 1200.00 OR course_fee = 0");
    $conn->query("UPDATE courses SET instructor_compensation = CASE course_code WHEN 'CS101' THEN 2400 WHEN 'MATH201' THEN 2200 WHEN 'ENG150' THEN 1800 ELSE instructor_compensation END WHERE instructor_compensation = 2000.00 OR instructor_compensation = 0");

    if (!us_table_exists($conn, 'payments')) {
        $conn->query("CREATE TABLE payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_user_id INT NOT NULL,
            amount_paid DECIMAL(10,2) NOT NULL,
            payment_method VARCHAR(50) DEFAULT NULL,
            payment_date DATE NOT NULL,
            status ENUM('paid','partial','pending') NOT NULL DEFAULT 'paid',
            note VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    if (!us_table_exists($conn, 'instructor_parking')) {
        $conn->query("CREATE TABLE instructor_parking (
            id INT AUTO_INCREMENT PRIMARY KEY,
            instructor_user_id INT NOT NULL UNIQUE,
            parking_zone VARCHAR(20) NOT NULL,
            parking_spot VARCHAR(20) NOT NULL,
            note VARCHAR(120) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (instructor_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    if (!us_table_exists($conn, 'attestation_types')) {
        $conn->query("CREATE TABLE attestation_types (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL UNIQUE,
            label VARCHAR(150) NOT NULL,
            description TEXT NULL,
            processing_days INT NOT NULL DEFAULT 3,
            fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    if (!us_table_exists($conn, 'attestations')) {
        $conn->query("CREATE TABLE attestations (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    if (us_table_exists($conn, 'attestation_types')) {
        if (!us_column_exists($conn, 'attestation_types', 'is_active')) {
            $conn->query("ALTER TABLE attestation_types ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER fee");
        }

        $typeCountResult = $conn->query("SELECT COUNT(*) AS total FROM attestation_types");
        $typeTotal = $typeCountResult ? (int)($typeCountResult->fetch_assoc()['total'] ?? 0) : 0;
        if ($typeTotal === 0) {
            $conn->query("INSERT INTO attestation_types (name, label, description, processing_days, fee, is_active) VALUES
                ('enrollment_certificate', 'Enrollment Certificate', 'Confirms that the student is officially registered in the current semester.', 2, 10.00, 1),
                ('transcript_attestation', 'Transcript Attestation', 'Official attested academic transcript for embassies, employers, or transfers.', 5, 25.00, 1),
                ('tuition_payment_certificate', 'Tuition Payment Certificate', 'Confirms paid tuition and current financial standing.', 3, 15.00, 1),
                ('graduation_certificate', 'Graduation Attestation', 'For graduated students who need an attested completion confirmation.', 5, 30.00, 1),
                ('attendance_certificate', 'Attendance Attestation', 'Confirms attendance and registration load for the student.', 3, 12.00, 1),
                ('expected_graduation_certificate', 'Expected Graduation Certificate', 'States the student''s expected graduation term based on records.', 4, 18.00, 1)");
        }
    }

    $paymentCount = $conn->query("SELECT COUNT(*) AS total FROM payments");
    $paymentTotal = $paymentCount ? (int)($paymentCount->fetch_assoc()['total'] ?? 0) : 0;
    if ($paymentTotal === 0) {
        $conn->query("INSERT INTO payments (student_user_id, amount_paid, payment_method, payment_date, status, note) VALUES
            (4, 900.00, 'Card', '2026-03-05', 'partial', 'Initial tuition installment'),
            (5, 500.00, 'Cash', '2026-03-07', 'partial', 'Partial tuition payment')");
    }

    $parkingCount = $conn->query("SELECT COUNT(*) AS total FROM instructor_parking");
    $parkingTotal = $parkingCount ? (int)($parkingCount->fetch_assoc()['total'] ?? 0) : 0;
    if ($parkingTotal === 0) {
        $conn->query("INSERT INTO instructor_parking (instructor_user_id, parking_zone, parking_spot, note) VALUES
            (3, 'A', 'A1', 'Main faculty parking')");
    }

    if (us_table_exists($conn, 'attestations')) {
        $attestationCount = $conn->query("SELECT COUNT(*) AS total FROM attestations");
        $attestationTotal = $attestationCount ? (int)($attestationCount->fetch_assoc()['total'] ?? 0) : 0;
        if ($attestationTotal === 0 && us_table_exists($conn, 'attestation_types')) {
            $conn->query("INSERT INTO attestations
                (student_user_id, attestation_type_id, purpose, language, delivery_method, copies, is_urgent, request_note, registrar_note, status, fee_amount, estimated_days, reference_code, processed_by, issued_at)
                SELECT 4, id, 'For embassy appointment', 'English', 'Digital Copy', 1, 0, 'Need a stamped certificate for visa processing.', NULL, 'pending', fee, processing_days, NULL, NULL, NULL
                FROM attestation_types WHERE name='enrollment_certificate' LIMIT 1");
            $conn->query("INSERT INTO attestations
                (student_user_id, attestation_type_id, purpose, language, delivery_method, copies, is_urgent, request_note, registrar_note, status, fee_amount, estimated_days, reference_code, processed_by, issued_at)
                SELECT 4, id, 'For scholarship sponsor records', 'Bilingual', 'Digital + Printed', 2, 1, 'Sponsor requested both English and Arabic copies.', 'Prepared and issued by registrar office.', 'issued', fee, processing_days, 'ATT-20260301-DEMO1', 2, '2026-03-02 11:00:00'
                FROM attestation_types WHERE name='transcript_attestation' LIMIT 1");
        }
    }

    return [true, ''];
}

[$schemaReady, $schemaMessage] = us_ensure_schema($conn);
?>
