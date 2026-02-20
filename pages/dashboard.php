<?php
/**
 * Admin Dashboard
 * School Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Require login
requireLogin();

// Get current user
$user = getCurrentUser();

// Get dashboard statistics
$stats = [
    'total_students' => 0,
    'total_teachers' => 0,
    'attendance_today' => 0,
    'outstanding_fees' => 0
];

// Total students
$result = $db->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'");
if ($row = $result->fetch_assoc()) {
    $stats['total_students'] = $row['count'];
}

// Total teachers
$result = $db->query("SELECT COUNT(*) as count FROM teachers WHERE status = 'active'");
if ($row = $result->fetch_assoc()) {
    $stats['total_teachers'] = $row['count'];
}

// Attendance today
$today = date('Y-m-d');
$result = $db->query("SELECT 
    COUNT(CASE WHEN status = 'present' THEN 1 END) as present,
    COUNT(*) as total
    FROM attendance WHERE date = '$today'");
if ($row = $result->fetch_assoc()) {
    if ($row['total'] > 0) {
        $stats['attendance_today'] = round(($row['present'] / $row['total']) * 100);
    }
}

// Outstanding fees - Total payments calculation
$stats['outstanding_fees'] = 0;
$paidResult = $db->query("SELECT COALESCE(SUM(amount_paid), 0) as total FROM fee_payments");
if ($paidResult && $row = $paidResult->fetch_assoc()) {
    // Show total collected (as we don't have expected fees data yet)
    $stats['outstanding_fees'] = $row['total'];
}

// Recent activity
$recentActivity = [];
$activityQuery = "SELECT al.*, u.full_name 
                  FROM activity_log al 
                  LEFT JOIN users u ON al.user_id = u.id 
                  ORDER BY al.created_at DESC 
                  LIMIT 5";
$activityResult = $db->query($activityQuery);
if ($activityResult) {
    while ($row = $activityResult->fetch_assoc()) {
        $recentActivity[] = $row;
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Admin Dashboard - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&family=Noto+Sans:wght@100..900&display=swap" rel="stylesheet"/>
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
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        body { font-family: 'Lexend', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark text-[#111418] dark:text-white transition-colors duration-200">
    <div class="flex h-screen overflow-hidden">
        <!-- Side Navigation -->
        <aside class="w-72 bg-white dark:bg-[#1a242f] border-r border-[#dbe0e6] dark:border-[#2d3a4b] flex flex-col justify-between p-4">
            <div class="flex flex-col gap-8">
                <!-- Branding -->
                <div class="flex gap-3 items-center px-2">
                    <div class="bg-primary rounded-lg size-10 flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-2xl">school</span>
                    </div>
                    <div class="flex flex-col">
                        <h1 class="text-[#111418] dark:text-white text-base font-bold leading-normal">Basic School Admin</h1>
                        <p class="text-[#617589] dark:text-gray-400 text-xs font-normal">Ghana Education Portal</p>
                    </div>
                </div>
                <!-- Nav Links -->
                <nav class="flex flex-col gap-1">
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg bg-primary/10 text-primary" href="/ghschool/pages/dashboard.php">
                        <span class="material-symbols-outlined">dashboard</span>
                        <p class="text-sm font-semibold">Dashboard</p>
                    </a>
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg text-[#111418] dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" href="/ghschool/pages/students.php">
                        <span class="material-symbols-outlined">group</span>
                        <p class="text-sm font-medium">Students</p>
                    </a>
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg text-[#111418] dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" href="/ghschool/pages/teachers.php">
                        <span class="material-symbols-outlined">badge</span>
                        <p class="text-sm font-medium">Teachers</p>
                    </a>
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg text-[#111418] dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" href="/ghschool/pages/classes.php">
                        <span class="material-symbols-outlined">class</span>
                        <p class="text-sm font-medium">Classes</p>
                    </a>
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg text-[#111418] dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" href="/ghschool/pages/fees.php">
                        <span class="material-symbols-outlined">payments</span>
                        <p class="text-sm font-medium">Fees</p>
                    </a>
                    <a class="flex items-center gap-3 px-3 py-3 rounded-lg text-[#111418] dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" href="/ghschool/pages/reports.php">
                        <span class="material-symbols-outlined">bar_chart</span>
                        <p class="text-sm font-medium">Reports</p>
                    </a>
                </nav>
            </div>
            <!-- Footer Action -->
            <div class="space-y-2">
                <a href="/ghschool/api/auth/logout.php" class="w-full flex items-center justify-center gap-2 rounded-lg h-11 bg-red-500 text-white text-sm font-bold shadow-sm hover:bg-red-600 transition-all">
                    <span class="material-symbols-outlined text-lg">logout</span>
                    <span class="truncate">Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col overflow-y-auto">
            <!-- Top Navigation Bar -->
            <header class="flex items-center justify-between bg-white dark:bg-[#1a242f] border-b border-[#f0f2f4] dark:border-[#2d3a4b] px-8 py-3 sticky top-0 z-10">
                <div class="flex items-center gap-6">
                    <h2 class="text-[#111418] dark:text-white text-lg font-bold">Admin Dashboard</h2>
                    <div class="hidden md:flex items-center bg-[#f0f2f4] dark:bg-gray-800 rounded-lg px-3 h-10 w-64">
                        <span class="material-symbols-outlined text-[#617589] text-xl">search</span>
                        <input class="bg-transparent border-none focus:ring-0 text-sm w-full placeholder:text-[#617589] dark:placeholder:text-gray-500" placeholder="Search anything..." type="text"/>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <button class="p-2 rounded-lg bg-[#f0f2f4] dark:bg-gray-800 text-[#111418] dark:text-gray-300">
                        <span class="material-symbols-outlined">notifications</span>
                    </button>
                    <button class="p-2 rounded-lg bg-[#f0f2f4] dark:bg-gray-800 text-[#111418] dark:text-gray-300">
                        <span class="material-symbols-outlined">settings</span>
                    </button>
                    <div class="flex items-center gap-2">
                        <div class="h-10 w-10 rounded-full border-2 border-primary overflow-hidden bg-primary/10 flex items-center justify-center">
                            <span class="material-symbols-outlined text-primary">person</span>
                        </div>
                        <div class="hidden md:block">
                            <p class="text-sm font-semibold"><?php echo htmlspecialchars($user['full_name']); ?></p>
                            <p class="text-xs text-[#617589] capitalize"><?php echo htmlspecialchars($user['role']); ?></p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="p-8 flex flex-col gap-8 max-w-[1200px] mx-auto w-full">
                <!-- Page Heading -->
                <div class="flex flex-col gap-1">
                    <h1 class="text-[#111418] dark:text-white text-3xl font-black tracking-tight">Dashboard Overview</h1>
                    <p class="text-[#617589] dark:text-gray-400 text-base">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>. Here's a summary of today's activities.</p>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm flex flex-col gap-2">
                        <div class="flex justify-between items-start">
                            <p class="text-[#617589] dark:text-gray-400 text-sm font-medium">Total Students</p>
                            <span class="material-symbols-outlined text-primary">groups</span>
                        </div>
                        <p class="text-[#111418] dark:text-white text-3xl font-bold"><?php echo number_format($stats['total_students']); ?></p>
                        <p class="text-[#617589] text-sm font-semibold">Active students</p>
                    </div>
                    <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm flex flex-col gap-2">
                        <div class="flex justify-between items-start">
                            <p class="text-[#617589] dark:text-gray-400 text-sm font-medium">Total Staff</p>
                            <span class="material-symbols-outlined text-primary">school</span>
                        </div>
                        <p class="text-[#111418] dark:text-white text-3xl font-bold"><?php echo number_format($stats['total_teachers']); ?></p>
                        <p class="text-[#617589] text-sm font-semibold">Active teachers</p>
                    </div>
                    <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm flex flex-col gap-2">
                        <div class="flex justify-between items-start">
                            <p class="text-[#617589] dark:text-gray-400 text-sm font-medium">Attendance Today</p>
                            <span class="material-symbols-outlined text-primary">how_to_reg</span>
                        </div>
                        <p class="text-[#111418] dark:text-white text-3xl font-bold"><?php echo $stats['attendance_today']; ?>%</p>
                        <p class="text-[#617589] text-sm font-semibold">Present rate</p>
                    </div>
                    <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm flex flex-col gap-2">
                        <div class="flex justify-between items-start">
                            <p class="text-[#617589] dark:text-gray-400 text-sm font-medium">Fees Collected</p>
                            <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                        </div>
                        <p class="text-[#111418] dark:text-white text-3xl font-bold"><?php echo formatCurrency($stats['outstanding_fees']); ?></p>
                        <p class="text-[#617589] text-sm font-semibold">Total payments</p>
                    </div>
                </div>

                <!-- Quick Actions Section -->
                <div class="flex flex-col gap-4">
                    <h2 class="text-[#111418] dark:text-white text-xl font-bold px-1">Quick Actions</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <a href="/ghschool/pages/student-add.php" class="flex items-center gap-4 p-5 bg-white dark:bg-[#1a242f] border border-[#dbe0e6] dark:border-[#2d3a4b] rounded-xl hover:border-primary/50 transition-all group">
                            <div class="size-12 rounded-lg bg-primary/10 text-primary flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined">person_add</span>
                            </div>
                            <div class="text-left">
                                <p class="text-[#111418] dark:text-white font-bold">Add New Student</p>
                                <p class="text-[#617589] dark:text-gray-400 text-xs">Enroll a new learner into the system</p>
                            </div>
                        </a>
                        <a href="/ghschool/pages/fees.php?action=record" class="flex items-center gap-4 p-5 bg-white dark:bg-[#1a242f] border border-[#dbe0e6] dark:border-[#2d3a4b] rounded-xl hover:border-primary/50 transition-all group">
                            <div class="size-12 rounded-lg bg-primary/10 text-primary flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined">point_of_sale</span>
                            </div>
                            <div class="text-left">
                                <p class="text-[#111418] dark:text-white font-bold">Record Payment</p>
                                <p class="text-[#617589] dark:text-gray-400 text-xs">Register fee payments and receipts</p>
                            </div>
                        </a>
                        <a href="/ghschool/pages/reports.php" class="flex items-center gap-4 p-5 bg-white dark:bg-[#1a242f] border border-[#dbe0e6] dark:border-[#2d3a4b] rounded-xl hover:border-primary/50 transition-all group">
                            <div class="size-12 rounded-lg bg-primary/10 text-primary flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined">assignment</span>
                            </div>
                            <div class="text-left">
                                <p class="text-[#111418] dark:text-white font-bold">Generate Report Card</p>
                                <p class="text-[#617589] dark:text-gray-400 text-xs">Create academic performance reports</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Recent Activity Feed -->
                <div class="flex flex-col gap-4">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-[#111418] dark:text-white text-xl font-bold">Recent Activity</h2>
                        <button class="text-primary text-sm font-semibold hover:underline">View All</button>
                    </div>
                    <div class="bg-white dark:bg-[#1a242f] border border-[#dbe0e6] dark:border-[#2d3a4b] rounded-xl divide-y divide-[#f0f2f4] dark:divide-[#2d3a4b]">
                        <?php if (empty($recentActivity)): ?>
                        <div class="p-4 text-center text-[#617589]">
                            <p>No recent activity</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($recentActivity as $activity): ?>
                            <div class="p-4 flex items-center gap-4">
                                <div class="size-2 bg-blue-500 rounded-full"></div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-[#111418] dark:text-white"><?php echo htmlspecialchars($activity['action']); ?></p>
                                    <p class="text-xs text-[#617589] dark:text-gray-400">
                                        <?php echo htmlspecialchars($activity['description'] ?? ''); ?> 
                                        &bull; <?php echo formatDate($activity['created_at'], 'd M Y, H:i'); ?>
                                    </p>
                                </div>
                                <span class="material-symbols-outlined text-[#617589]">chevron_right</span>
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
