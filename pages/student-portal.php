<?php
/**
 * Student/Parent Portal
 * School Management System
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requirePortalLogin('/ghschool/pages/student-login.php');

$studentId = intval($_SESSION['student_id'] ?? 0);
$portalRole = $_SESSION['portal_role'] ?? 'student';

if ($studentId <= 0) {
    clearPortalSession();
    header('Location: /ghschool/pages/student-login.php');
    exit();
}

$admissionColumn = getStudentAdmissionNumberColumn($db);
$studentStmt = $db->prepare("SELECT s.*, s.{$admissionColumn} as admission_number, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ? LIMIT 1");
$studentStmt->bind_param('i', $studentId);
$studentStmt->execute();
$studentResult = $studentStmt->get_result();
$student = $studentResult->fetch_assoc();
$studentStmt->close();

if (!$student) {
    clearPortalSession();
    header('Location: /ghschool/pages/student-login.php');
    exit();
}

$guardianStmt = $db->prepare("SELECT * FROM guardians WHERE student_id = ? ORDER BY is_primary DESC, id ASC");
$guardianStmt->bind_param('i', $studentId);
$guardianStmt->execute();
$guardians = $guardianStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$guardianStmt->close();

$feeStmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM fee_payments WHERE student_id = ?");
$feeStmt->bind_param('i', $studentId);
$feeStmt->execute();
$feePaid = $feeStmt->get_result()->fetch_assoc();
$feeStmt->close();

$attendanceStmt = $db->prepare("SELECT COUNT(*) as total, 
    COUNT(CASE WHEN status = 'present' THEN 1 END) as present,
    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent,
    COUNT(CASE WHEN status = 'late' THEN 1 END) as late
    FROM attendance WHERE student_id = ?");
$attendanceStmt->bind_param('i', $studentId);
$attendanceStmt->execute();
$attendance = $attendanceStmt->get_result()->fetch_assoc();
$attendanceStmt->close();

$expectedFees = floatval($student['expected_fees'] ?? 0);
$totalPaid = floatval($feePaid['total_paid'] ?? 0);
$balance = max(0, $expectedFees - $totalPaid);

$primaryGuardian = $guardians[0] ?? null;
$studentFullName = trim($student['first_name'] . ' ' . ($student['other_names'] ? $student['other_names'] . ' ' : '') . $student['last_name']);
$logoutRedirect = $portalRole === 'parent' ? 'parent' : 'student';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Student Portal - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#137fec",
                        "background-light": "#f6f7f8",
                        "background-dark": "#101922",
                    },
                    fontFamily: {
                        "display": ["Lexend", "sans-serif"]
                    },
                },
            },
        }
    </script>
    <style>
        body {
            font-family: 'Lexend', sans-serif;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark text-[#111418] dark:text-white min-h-screen">
    <header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-[#dbe0e6] dark:border-[#2d3a4a] bg-white dark:bg-[#1a2633] px-10 py-4">
        <div class="flex items-center gap-4">
            <div class="size-8 text-primary">
                <svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13.8261 30.5736C16.7203 29.8826 20.2244 29.4783 24 29.4783C27.7756 29.4783 31.2797 29.8826 34.1739 30.5736C36.9144 31.2278 39.9967 32.7669 41.3563 33.8352L24.8486 7.36089C24.4571 6.73303 23.5429 6.73303 23.1514 7.36089L6.64374 33.8352C8.00331 32.7669 11.0856 31.2278 13.8261 30.5736Z" fill="currentColor"></path>
                    <path clip-rule="evenodd" d="M39.998 35.764C39.9944 35.7463 39.9875 35.7155 39.9748 35.6706C39.9436 35.5601 39.8949 35.4259 39.8346 35.2825C39.8168 35.2403 39.7989 35.1993 39.7813 35.1602C38.5103 34.2887 35.9788 33.0607 33.7095 32.5189C30.9875 31.8691 27.6413 31.4783 24 31.4783C20.3587 31.4783 17.0125 31.8691 14.2905 32.5189C12.0012 33.0654 9.44505 34.3104 8.18538 35.1832C8.17384 35.2075 8.16216 35.233 8.15052 35.2592C8.09919 35.3751 8.05721 35.4886 8.02977 35.589C8.00356 35.6848 8.00039 35.7333 8.00004 35.7388C8.00004 35.739 8 35.7393 8.00004 35.7388C8.00004 35.7641 8.0104 36.0767 8.68485 36.6314C9.34546 37.1746 10.4222 37.7531 11.9291 38.2772C14.9242 39.319 19.1919 40 24 40C28.8081 40 33.0758 39.319 36.0709 38.2772C37.5778 37.7531 38.6545 37.1746 39.3151 36.6314C39.9006 36.1499 39.9857 35.8511 39.998 35.764ZM4.95178 32.7688L21.4543 6.30267C22.6288 4.4191 25.3712 4.41909 26.5457 6.30267L43.0534 32.777C43.0709 32.8052 43.0878 32.8338 43.104 32.8629L41.3563 33.8352C43.104 32.8629 43.1038 32.8626 43.104 32.8629L43.1051 32.865L43.1065 32.8675L43.1101 32.8739L43.1199 32.8918C43.1276 32.906 43.1377 32.9246 43.1497 32.9473C43.1738 32.9925 43.2062 33.0545 43.244 33.1299C43.319 33.2792 43.4196 33.489 43.5217 33.7317C43.6901 34.1321 44 34.9311 44 35.7391C44 37.4427 43.003 38.7775 41.8558 39.7209C40.6947 40.6757 39.1354 41.4464 37.385 42.0552C33.8654 43.2794 29.133 44 24 44C18.867 44 14.1346 43.2794 10.615 42.0552C8.86463 41.4464 7.30529 40.6757 6.14419 39.7209C4.99695 38.7775 3.99999 37.4427 3.99999 35.7391C3.99999 34.8725 4.29264 34.0922 4.49321 33.6393C4.60375 33.3898 4.71348 33.1804 4.79687 33.0311C4.83898 32.9556 4.87547 32.8935 4.9035 32.8471C4.91754 32.8238 4.92954 32.8043 4.93916 32.7889L4.94662 32.777L4.95178 32.7688ZM35.9868 29.004L24 9.77997L12.0131 29.004C12.4661 28.8609 12.9179 28.7342 13.3617 28.6282C16.4281 27.8961 20.0901 27.4783 24 27.4783C27.9099 27.4783 31.5719 27.8961 34.6383 28.6282C35.082 28.7342 35.5339 28.8609 35.9868 29.004Z" fill="currentColor" fill-rule="evenodd"></path>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold leading-tight">Student Portal</h1>
                <p class="text-xs text-[#617589] dark:text-[#a0b0c0]">Welcome <?php echo htmlspecialchars($portalRole === 'parent' ? 'Parent' : 'Student'); ?></p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <?php if ($portalRole === 'parent'): ?>
                <div class="text-sm text-[#617589] dark:text-[#a0b0c0]">
                    Logged in as <?php echo htmlspecialchars($_SESSION['guardian_name'] ?? 'Parent'); ?>
                </div>
            <?php endif; ?>
            <a href="/ghschool/api/auth/logout.php?redirect=<?php echo $logoutRedirect; ?>" class="text-sm font-semibold text-primary hover:underline">Logout</a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-10 space-y-8">
        <section class="bg-white dark:bg-[#1a2633] border border-[#dbe0e6] dark:border-[#2d3a4a] rounded-xl p-6 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($studentFullName); ?></h2>
                    <p class="text-[#617589] dark:text-[#a0b0c0]">Admission #: <span class="font-semibold text-[#111418] dark:text-white"><?php echo htmlspecialchars($student['admission_number']); ?></span></p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="px-4 py-2 rounded-full bg-primary/10 text-primary font-semibold text-sm capitalize"><?php echo htmlspecialchars($student['status']); ?></div>
                    <div class="px-4 py-2 rounded-full bg-[#f0f2f4] dark:bg-[#101922] text-sm font-semibold"><?php echo htmlspecialchars($student['class_name'] ?? 'Unassigned'); ?></div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-[#1a2633] border border-[#dbe0e6] dark:border-[#2d3a4a] rounded-xl p-6 shadow-sm">
                <h3 class="text-lg font-bold mb-4">Student Details</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Date of Birth</span>
                        <span class="font-semibold"><?php echo htmlspecialchars(formatDate($student['dob'], 'd M Y')); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Gender</span>
                        <span class="font-semibold capitalize"><?php echo htmlspecialchars($student['gender']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Admission Date</span>
                        <span class="font-semibold"><?php echo htmlspecialchars(formatDate($student['admission_date'], 'd M Y')); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Address</span>
                        <span class="font-semibold text-right max-w-[180px]"><?php echo htmlspecialchars($student['address'] ?: 'Not provided'); ?></span>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-[#1a2633] border border-[#dbe0e6] dark:border-[#2d3a4a] rounded-xl p-6 shadow-sm">
                <h3 class="text-lg font-bold mb-4">Guardian Information</h3>
                <?php if ($primaryGuardian): ?>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Name</span>
                        <span class="font-semibold text-right max-w-[180px]"><?php echo htmlspecialchars($primaryGuardian['full_name']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Relationship</span>
                        <span class="font-semibold"><?php echo htmlspecialchars($primaryGuardian['relationship']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Phone</span>
                        <span class="font-semibold"><?php echo htmlspecialchars($primaryGuardian['phone']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Email</span>
                        <span class="font-semibold text-right max-w-[180px]"><?php echo htmlspecialchars($primaryGuardian['email'] ?: 'Not provided'); ?></span>
                    </div>
                </div>
                <?php else: ?>
                <p class="text-sm text-[#617589] dark:text-[#a0b0c0]">No guardian information available.</p>
                <?php endif; ?>
            </div>

            <div class="bg-white dark:bg-[#1a2633] border border-[#dbe0e6] dark:border-[#2d3a4a] rounded-xl p-6 shadow-sm">
                <h3 class="text-lg font-bold mb-4">Attendance Summary</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Total Days</span>
                        <span class="font-semibold"><?php echo intval($attendance['total'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Present</span>
                        <span class="font-semibold text-green-600"><?php echo intval($attendance['present'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Absent</span>
                        <span class="font-semibold text-red-600"><?php echo intval($attendance['absent'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617589] dark:text-[#a0b0c0]">Late</span>
                        <span class="font-semibold text-amber-600"><?php echo intval($attendance['late'] ?? 0); ?></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-white dark:bg-[#1a2633] border border-[#dbe0e6] dark:border-[#2d3a4a] rounded-xl p-6 shadow-sm">
            <h3 class="text-lg font-bold mb-4">Fee Status</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-primary/10 rounded-lg p-4">
                    <p class="text-xs text-[#617589] dark:text-[#a0b0c0] uppercase font-semibold">Expected Fees</p>
                    <p class="text-2xl font-bold text-primary"><?php echo htmlspecialchars(formatCurrency($expectedFees)); ?></p>
                </div>
                <div class="bg-green-50 dark:bg-[#102a1a] rounded-lg p-4">
                    <p class="text-xs text-[#617589] dark:text-[#a0b0c0] uppercase font-semibold">Total Paid</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo htmlspecialchars(formatCurrency($totalPaid)); ?></p>
                </div>
                <div class="bg-red-50 dark:bg-[#2a1010] rounded-lg p-4">
                    <p class="text-xs text-[#617589] dark:text-[#a0b0c0] uppercase font-semibold">Outstanding Balance</p>
                    <p class="text-2xl font-bold text-red-600"><?php echo htmlspecialchars(formatCurrency($balance)); ?></p>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
