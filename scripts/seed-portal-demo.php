<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$demo = [
    'admission_number' => 'STU2026DEMO001',
    'first_name' => 'Ama',
    'last_name' => 'Mensah',
    'other_names' => 'Akosua',
    'dob' => '2013-05-14',
    'gender' => 'female',
    'address' => 'Accra, Ghana',
    'admission_date' => '2025-09-01',
    'expected_fees' => 650.00,
    'guardian_name' => 'Kofi Mensah',
    'guardian_phone' => '0241234567',
    'guardian_alt_phone' => '0209876543',
    'guardian_email' => 'kofi.mensah@example.com',
    'guardian_address' => 'Accra, Ghana',
    'guardian_relationship' => 'Parent',
    'guardian_occupation' => 'Trader'
];

$admissionColumn = getStudentAdmissionNumberColumn($db);
$admissionDateColumn = getStudentAdmissionDateColumn($db);

// Resolve class (prefer "Basic 1")
$classId = null;
$classStmt = $db->prepare("SELECT id FROM classes WHERE name = ? LIMIT 1");
$preferredClass = 'Basic 1';
if ($classStmt) {
    $classStmt->bind_param('s', $preferredClass);
    $classStmt->execute();
    $classResult = $classStmt->get_result();
    if ($classResult && $classResult->num_rows > 0) {
        $classId = (int)$classResult->fetch_assoc()['id'];
    }
    $classStmt->close();
}

if ($classId === null) {
    $fallback = $db->query("SELECT id FROM classes ORDER BY id ASC LIMIT 1");
    if ($fallback && $fallback->num_rows > 0) {
        $classId = (int)$fallback->fetch_assoc()['id'];
    } else {
        $insertClass = $db->prepare("INSERT INTO classes (name, description, capacity, status) VALUES ('Basic 1', 'Default class', 40, 'active')");
        if ($insertClass && $insertClass->execute()) {
            $classId = (int)$db->insert_id;
        }
        if ($insertClass) {
            $insertClass->close();
        }
    }
}

if ($classId === null) {
    http_response_code(500);
    echo "Unable to resolve class for demo student.";
    exit;
}

// Check if student already exists
$studentId = null;
$studentStmt = $db->prepare("SELECT id FROM students WHERE {$admissionColumn} = ? LIMIT 1");
if ($studentStmt) {
    $studentStmt->bind_param('s', $demo['admission_number']);
    $studentStmt->execute();
    $studentResult = $studentStmt->get_result();
    if ($studentResult && $studentResult->num_rows > 0) {
        $studentId = (int)$studentResult->fetch_assoc()['id'];
    }
    $studentStmt->close();
}

if ($studentId === null) {
    $studentData = [
        $admissionColumn => $demo['admission_number'],
        'first_name' => $demo['first_name'],
        'last_name' => $demo['last_name'],
        'other_names' => $demo['other_names'],
        'dob' => $demo['dob'],
        'gender' => $demo['gender'],
        'address' => $demo['address'],
        'class_id' => $classId,
        $admissionDateColumn => $demo['admission_date'],
        'status' => 'active'
    ];

    if (columnExists($db, 'students', 'name')) {
        $studentData['name'] = trim($demo['first_name'] . ' ' . $demo['last_name']);
    }

    if (columnExists($db, 'students', 'expected_fees')) {
        $studentData['expected_fees'] = $demo['expected_fees'];
    }

    $columns = array_keys($studentData);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $sql = "INSERT INTO students (" . implode(', ', $columns) . ") VALUES (" . $placeholders . ")";

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo "Failed to prepare student insert statement.";
        exit;
    }

    $types = '';
    $values = [];
    foreach ($columns as $column) {
        $value = $studentData[$column];
        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
        $values[] = $value;
    }

    $stmt->bind_param($types, ...$values);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo "Failed to insert demo student: " . $stmt->error;
        exit;
    }
    $studentId = (int)$stmt->insert_id;
    $stmt->close();
}

// Seed guardian for parent login
$guardianId = null;
$guardianCheck = $db->prepare("SELECT id FROM guardians WHERE student_id = ? AND (phone = ? OR alt_phone = ?) LIMIT 1");
if ($guardianCheck) {
    $guardianCheck->bind_param('iss', $studentId, $demo['guardian_phone'], $demo['guardian_phone']);
    $guardianCheck->execute();
    $guardianResult = $guardianCheck->get_result();
    if ($guardianResult && $guardianResult->num_rows > 0) {
        $guardianId = (int)$guardianResult->fetch_assoc()['id'];
    }
    $guardianCheck->close();
}

if ($guardianId === null) {
    $guardianData = [
        'student_id' => $studentId,
        'full_name' => $demo['guardian_name'],
        'relationship' => $demo['guardian_relationship'],
        'phone' => $demo['guardian_phone']
    ];

    if (columnExists($db, 'guardians', 'alt_phone')) {
        $guardianData['alt_phone'] = $demo['guardian_alt_phone'];
    }
    if (columnExists($db, 'guardians', 'email')) {
        $guardianData['email'] = $demo['guardian_email'];
    }
    if (columnExists($db, 'guardians', 'address')) {
        $guardianData['address'] = $demo['guardian_address'];
    }
    if (columnExists($db, 'guardians', 'occupation')) {
        $guardianData['occupation'] = $demo['guardian_occupation'];
    }
    if (columnExists($db, 'guardians', 'is_primary')) {
        $guardianData['is_primary'] = 1;
    }

    $columns = array_keys($guardianData);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $sql = "INSERT INTO guardians (" . implode(', ', $columns) . ") VALUES (" . $placeholders . ")";

    $stmt = $db->prepare($sql);
    if ($stmt) {
        $types = '';
        $values = [];
        foreach ($columns as $column) {
            $value = $guardianData[$column];
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
            $values[] = $value;
        }

        $stmt->bind_param($types, ...$values);
        if ($stmt->execute()) {
            $guardianId = (int)$stmt->insert_id;
        }
        $stmt->close();
    }
}

header('Content-Type: text/plain; charset=utf-8');
echo "Demo portal records are ready.\n\n";
echo "Student login\n";
echo "Admission Number: {$demo['admission_number']}\n";
echo "Date of Birth: {$demo['dob']}\n\n";
echo "Parent login\n";
echo "Admission Number: {$demo['admission_number']}\n";
echo "Parent Phone: {$demo['guardian_phone']}\n";
