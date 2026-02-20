<?php
/**
 * Student Profile View Page
 * School Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

$studentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($studentId <= 0) {
    header('Location: /ghschool/pages/students.php');
    exit();
}

// Get student details
$sql = "SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Location: /ghschool/pages/students.php');
    exit();
}

// Get guardians
$guardianStmt = $db->prepare("SELECT * FROM guardians WHERE student_id = ? ORDER BY is_primary DESC");
$guardianStmt->bind_param('i', $studentId);
$guardianStmt->execute();
$guardians = $guardianStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get fee summary
$feeStmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM fee_payments WHERE student_id = ?");
$feeStmt->bind_param('i', $studentId);
$feeStmt->execute();
$totalPaid = $feeStmt->get_result()->fetch_assoc()['total_paid'];

$totalFeesResult = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM fee_categories WHERE academic_year_id = (SELECT id FROM academic_years WHERE is_current = 1 LIMIT 1)");
$totalFees = $totalFeesResult ? ($totalFeesResult->fetch_assoc()['total'] ?? 0) : 0;
$balance = $totalFees - $totalPaid;

// Get attendance summary
$attendanceStmt = $db->prepare("SELECT COUNT(CASE WHEN status = 'present' THEN 1 END) as present, COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent, COUNT(*) as total FROM attendance WHERE student_id = ?");
$attendanceStmt->bind_param('i', $studentId);
$attendanceStmt->execute();
$attendance = $attendanceStmt->get_result()->fetch_assoc();
$attendanceRate = $attendance['total'] > 0 ? round(($attendance['present'] / $attendance['total']) * 100, 1) : 0;

// Calculate age
$age = floor((time() - strtotime($student['dob'])) / 31556926);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> - Student Profile</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: { extend: { colors: { "primary": "#137fec", "background-light": "#f6f7f8" }, fontFamily: { "display": ["Lexend", "sans-serif"] } } },
        }
    </script>
    <style>body { font-family: 'Lexend', sans-serif; } .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }</style>
</head>
<body class="bg-background-light font-display text-[#111418]">
<div class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class="flex items-center justify-between border-b border-[#dbe0e6] bg-white px-10 py-3 sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <a href="/ghschool/pages/students.php" class="flex items-center gap-2 text-[#617589] hover:text-primary transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                <span class="text-sm font-medium">Back to Students</span>
            </a>
        </div>
        <div class="flex items-center gap-4">
            <a href="/ghschool/pages/student-edit.php?id=<?php echo $studentId; ?>" class="flex items-center gap-2 px-4 py-2 rounded-lg border border-[#dbe0e6] hover:bg-gray-50 transition-colors text-sm font-bold">
                <span class="material-symbols-outlined text-lg">edit</span>
                Edit Profile
            </a>
        </div>
    </header>

    <main class="flex-1 flex flex-col items-center py-8">
        <div class="w-full max-w-[1000px] px-6">
            <!-- Profile Header -->
            <div class="bg-white rounded-xl border border-[#dbe0e6] p-8 mb-6">
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-24 h-24 rounded-full bg-primary/10 flex items-center justify-center text-primary text-3xl font-bold">
                        <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                    </div>
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-3 mb-2">
                            <h1 class="text-3xl font-black"><?php echo htmlspecialchars($student['first_name'] . ' ' . ($student['other_names'] ? $student['other_names'] . ' ' : '') . $student['last_name']); ?></h1>
                            <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $student['status'] === 'active' ? 'bg-green-100 text-green-700' : ($student['status'] === 'graduated' ? 'bg-blue-100 text-blue-700' : 'bg-red-100 text-red-700'); ?> capitalize">
                                <?php echo $student['status']; ?>
                            </span>
                        </div>
                        <p class="text-[#617589] mb-4">Admission #: <span class="font-bold text-[#111418]"><?php echo htmlspecialchars($student['admission_number']); ?></span></p>
                        <div class="flex flex-wrap gap-6 text-sm">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">school</span>
                                <span class="font-medium"><?php echo htmlspecialchars($student['class_name'] ?? 'Unassigned'); ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary"><?php echo $student['gender'] === 'male' ? 'male' : 'female'; ?></span>
                                <span class="font-medium capitalize"><?php echo $student['gender']; ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">cake</span>
                                <span class="font-medium"><?php echo $age; ?> years old</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">calendar_today</span>
                                <span class="font-medium">Enrolled <?php echo formatDate($student['admission_date']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-xl border border-[#dbe0e6] p-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-[#617589]">Attendance Rate</span>
                        <span class="material-symbols-outlined text-primary">how_to_reg</span>
                    </div>
                    <p class="text-3xl font-black"><?php echo $attendanceRate; ?>%</p>
                    <p class="text-sm text-[#617589]"><?php echo $attendance['present']; ?> of <?php echo $attendance['total']; ?> days</p>
                </div>
                <div class="bg-white rounded-xl border border-[#dbe0e6] p-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-[#617589]">Fees Paid</span>
                        <span class="material-symbols-outlined text-green-600">payments</span>
                    </div>
                    <p class="text-3xl font-black"><?php echo formatCurrency($totalPaid); ?></p>
                    <p class="text-sm text-[#617589]">of <?php echo formatCurrency($totalFees); ?> total</p>
                </div>
                <div class="bg-white rounded-xl border border-[#dbe0e6] p-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-[#617589]">Outstanding Balance</span>
                        <span class="material-symbols-outlined <?php echo $balance > 0 ? 'text-red-600' : 'text-green-600'; ?>">account_balance_wallet</span>
                    </div>
                    <p class="text-3xl font-black <?php echo $balance > 0 ? 'text-red-600' : 'text-green-600'; ?>"><?php echo formatCurrency($balance); ?></p>
                    <p class="text-sm text-[#617589]"><?php echo $balance > 0 ? 'Payment pending' : 'Fully paid'; ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Personal Information -->
                <div class="bg-white rounded-xl border border-[#dbe0e6] p-6">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">info</span>
                        Personal Information
                    </h2>
                    <div class="space-y-4">
                        <div class="flex justify-between py-2 border-b border-[#f0f2f4]">
                            <span class="text-[#617589]">Date of Birth</span>
                            <span class="font-medium"><?php echo formatDate($student['dob'], 'd F, Y'); ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-[#f0f2f4]">
                            <span class="text-[#617589]">Gender</span>
                            <span class="font-medium capitalize"><?php echo $student['gender']; ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-[#f0f2f4]">
                            <span class="text-[#617589]">Class</span>
                            <span class="font-medium"><?php echo htmlspecialchars($student['class_name'] ?? 'Unassigned'); ?></span>
                        </div>
                        <div class="flex justify-between py-2">
                            <span class="text-[#617589]">Address</span>
                            <span class="font-medium text-right max-w-[200px]"><?php echo htmlspecialchars($student['address'] ?: 'Not provided'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Guardian Information -->
                <div class="bg-white rounded-xl border border-[#dbe0e6] p-6">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">family_restroom</span>
                        Guardian Information
                    </h2>
                    <?php if (empty($guardians)): ?>
                    <p class="text-[#617589] text-center py-4">No guardian information available</p>
                    <?php else: ?>
                    <?php foreach ($guardians as $guardian): ?>
                    <div class="space-y-3 <?php echo !$guardian['is_primary'] ? 'mt-6 pt-6 border-t border-[#f0f2f4]' : ''; ?>">
                        <div class="flex items-center gap-2">
                            <span class="font-bold"><?php echo htmlspecialchars($guardian['full_name']); ?></span>
                            <?php if ($guardian['is_primary']): ?>
                            <span class="px-2 py-0.5 rounded text-xs bg-primary/10 text-primary font-bold">Primary</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-sm text-[#617589]"><?php echo htmlspecialchars($guardian['relationship']); ?></div>
                        <div class="flex items-center gap-2 text-sm">
                            <span class="material-symbols-outlined text-lg text-primary">phone</span>
                            <span class="font-medium"><?php echo htmlspecialchars($guardian['phone']); ?></span>
                            <?php if ($guardian['alt_phone']): ?>
                            <span class="text-[#617589]">/ <?php echo htmlspecialchars($guardian['alt_phone']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($guardian['email']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <span class="material-symbols-outlined text-lg text-primary">email</span>
                            <span><?php echo htmlspecialchars($guardian['email']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($guardian['occupation']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <span class="material-symbols-outlined text-lg text-primary">work</span>
                            <span><?php echo htmlspecialchars($guardian['occupation']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
