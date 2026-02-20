<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

checkAuth();

if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Reports & Analytics';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo $pageTitle; ?> - EduManage Ghana</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <script id="tailwind-config">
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
        body {
            font-family: 'Lexend', sans-serif;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark text-[#111418] dark:text-white">
<div class="relative flex min-h-screen w-full flex-col overflow-x-hidden">
    <!-- Navigation Bar -->
    <header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-background-dark px-10 py-3 sticky top-0 z-50">
        <div class="flex items-center gap-8">
            <div class="flex items-center gap-4 text-primary">
                <div class="size-8">
                    <svg fill="none" viewbox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <path d="M13.8261 17.4264C16.7203 18.1174 20.2244 18.5217 24 18.5217C27.7756 18.5217 31.2797 18.1174 34.1739 17.4264C36.9144 16.7722 39.9967 15.2331 41.3563 14.1648L24.8486 40.6391C24.4571 41.267 23.5429 41.267 23.1514 40.6391L6.64374 14.1648C8.00331 15.2331 11.0856 16.7722 13.8261 17.4264Z" fill="currentColor"></path>
                        <path clip-rule="evenodd" d="M39.998 12.236C39.9944 12.2537 39.9875 12.2845 39.9748 12.3294C39.9436 12.4399 39.8949 12.5741 39.8346 12.7175C39.8168 12.7597 39.7989 12.8007 39.7813 12.8398C38.5103 13.7113 35.9788 14.9393 33.7095 15.4811C30.9875 16.131 27.6413 16.5217 24 16.5217C20.3587 16.5217 17.0125 16.131 14.2905 15.4811C12.0012 14.9346 9.44505 13.6897 8.18538 12.8168C8.17384 12.7925 8.16216 12.767 8.15052 12.7408C8.09919 12.6249 8.05721 12.5114 8.02977 12.411C8.00356 12.3152 8.00039 12.2667 8.00004 12.2612C8.00004 12.261 8 12.2607 8.00004 12.2612C8.00004 12.2359 8.0104 11.9233 8.68485 11.3686C9.34546 10.8254 10.4222 10.2469 11.9291 9.72276C14.9242 8.68098 19.1919 8 24 8C28.8081 8 33.0758 8.68098 36.0709 9.72276C37.5778 10.2469 38.6545 10.8254 39.3151 11.3686C39.9006 11.8501 39.9857 12.1489 39.998 12.236ZM4.95178 15.2312L21.4543 41.6973C22.6288 43.5809 25.3712 43.5809 26.5457 41.6973L43.0534 15.223C43.0709 15.1948 43.0878 15.1662 43.104 15.1371L41.3563 14.1648C43.104 15.1371 43.1038 15.1374 43.104 15.1371L43.1051 15.135L43.1065 15.1325L43.1101 15.1261L43.1199 15.1082C43.1276 15.094 43.1377 15.0754 43.1497 15.0527C43.1738 15.0075 43.2062 14.9455 43.244 14.8701C43.319 14.7208 43.4196 14.511 43.5217 14.2683C43.6901 13.8679 44 13.0689 44 12.2609C44 10.5573 43.003 9.22254 41.8558 8.2791C40.6947 7.32427 39.1354 6.55361 37.385 5.94477C33.8654 4.72057 29.133 4 24 4C18.867 4 14.1346 4.72057 10.615 5.94478C8.86463 6.55361 7.30529 7.32428 6.14419 8.27911C4.99695 9.22255 3.99999 10.5573 3.99999 12.2609C3.99999 13.1275 4.29264 13.9078 4.49321 14.3607C4.60375 14.6102 4.71348 14.8196 4.79687 14.9689C4.83898 15.0444 4.87547 15.1065 4.9035 15.1529C4.91754 15.1762 4.92954 15.1957 4.93916 15.2111L4.94662 15.223L4.95178 15.2312ZM35.9868 18.996L24 38.22L12.0131 18.996C12.4661 19.1391 12.9179 19.2658 13.3617 19.3718C16.4281 20.1039 20.0901 20.5217 24 20.5217C27.9099 20.5217 31.5719 20.1039 34.6383 19.3718C35.082 19.2658 35.5339 19.1391 35.9868 18.996Z" fill="currentColor" fill-rule="evenodd"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-bold leading-tight tracking-tight">EduManage Ghana</h2>
            </div>
            <div class="flex items-center gap-6">
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="dashboard.php">Dashboard</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="students.php">Students</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="classes.php">Classes</a>
                <a class="text-sm font-medium leading-normal text-primary underline underline-offset-4" href="reports.php">Reports</a>
            </div>
        </div>
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#617589] cursor-pointer">notifications</span>
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="../api/auth/logout.php" class="text-sm text-[#617589] hover:text-primary">Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <main class="flex flex-1 flex-col items-center py-8">
        <div class="w-full max-w-[1100px] px-6">
            <!-- Page Heading -->
            <div class="flex flex-wrap justify-between items-end gap-4 mb-8">
                <div class="flex flex-col gap-2">
                    <h1 class="text-4xl font-black leading-tight tracking-[-0.033em]">Reports & Analytics</h1>
                    <p class="text-[#617589] text-lg font-medium">Academic Year <span class="text-primary" id="current-year">2026</span></p>
                </div>
                <div class="flex gap-3">
                    <select id="academic-year" class="rounded-lg h-12 px-4 bg-[#f0f2f4] dark:bg-[#1e293b] text-sm font-bold border-none">
                        <option value="2026">2026</option>
                        <option value="2025">2025</option>
                        <option value="2024">2024</option>
                    </select>
                    <select id="term-filter" class="rounded-lg h-12 px-4 bg-[#f0f2f4] dark:bg-[#1e293b] text-sm font-bold border-none">
                        <option value="">All Terms</option>
                        <option value="1">Term 1</option>
                        <option value="2">Term 2</option>
                        <option value="3">Term 3</option>
                    </select>
                </div>
            </div>

            <!-- KPI Stats Section -->
            <div class="flex flex-wrap gap-6 mb-8" id="kpi-stats">
                <div class="flex min-w-[200px] flex-1 flex-col gap-2 rounded-xl bg-white dark:bg-background-dark p-6 border border-[#dbe0e6] dark:border-[#2d3748] shadow-sm">
                    <div class="flex justify-between items-start">
                        <p class="text-[#617589] text-sm font-medium">Active Students</p>
                        <span class="material-symbols-outlined text-primary">groups</span>
                    </div>
                    <p class="text-3xl font-bold leading-tight" id="active-students">-</p>
                    <p class="text-sm text-[#617589]">Total enrolled</p>
                </div>
                <div class="flex min-w-[200px] flex-1 flex-col gap-2 rounded-xl bg-white dark:bg-background-dark p-6 border border-[#dbe0e6] dark:border-[#2d3748] shadow-sm">
                    <div class="flex justify-between items-start">
                        <p class="text-[#617589] text-sm font-medium">Active Teachers</p>
                        <span class="material-symbols-outlined text-primary">school</span>
                    </div>
                    <p class="text-3xl font-bold leading-tight" id="active-teachers">-</p>
                    <p class="text-sm text-[#617589]">Teaching staff</p>
                </div>
                <div class="flex min-w-[200px] flex-1 flex-col gap-2 rounded-xl bg-white dark:bg-background-dark p-6 border border-[#dbe0e6] dark:border-[#2d3748] shadow-sm">
                    <div class="flex justify-between items-start">
                        <p class="text-[#617589] text-sm font-medium">Attendance Rate</p>
                        <span class="material-symbols-outlined text-primary">how_to_reg</span>
                    </div>
                    <p class="text-3xl font-bold leading-tight" id="attendance-rate">-</p>
                    <p class="text-sm text-[#617589]">This year</p>
                </div>
            </div>

            <!-- Report Categories -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">Available Reports</h2>
                
                <!-- Financial Reports -->
                <div class="mb-6">
                    <h3 class="text-lg font-bold mb-3 text-primary">Financial Reports</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-primary text-3xl">account_balance_wallet</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Financial Summary</h4>
                                    <p class="text-sm text-[#617589] mb-3">Overview of fee collection and payment trends</p>
                                    <button onclick="generateFinancialReport('summary')" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-red-600 text-3xl">person_alert</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Fee Defaulters Report</h4>
                                    <p class="text-sm text-[#617589] mb-3">List of students with outstanding balances</p>
                                    <button onclick="generateDefaultersReport()" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Reports -->
                <div class="mb-6">
                    <h3 class="text-lg font-bold mb-3 text-primary">Academic Reports</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-green-600 text-3xl">analytics</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Academic Summary</h4>
                                    <p class="text-sm text-[#617589] mb-3">Subject performance and grade distribution</p>
                                    <button onclick="generateAcademicSummary()" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-blue-600 text-3xl">person</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Student Performance</h4>
                                    <p class="text-sm text-[#617589] mb-3">Individual student report card</p>
                                    <button onclick="showStudentSelector()" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-purple-600 text-3xl">event_available</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Attendance Reports</h4>
                                    <p class="text-sm text-[#617589] mb-3">Daily and class attendance summary</p>
                                    <button onclick="generateAttendanceReport()" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                        <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-4 bg-white dark:bg-background-dark hover:shadow-lg transition-shadow">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-orange-600 text-3xl">school</span>
                                <div class="flex-1">
                                    <h4 class="font-bold mb-1">Teacher Workload</h4>
                                    <p class="text-sm text-[#617589] mb-3">Teacher assignments and assessment statistics</p>
                                    <button onclick="generateTeacherWorkload()" class="text-sm font-bold text-primary hover:underline">Generate Report →</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Comprehensive Report -->
                <div class="border-2 border-primary rounded-xl p-6 bg-gradient-to-r from-primary/5 to-transparent">
                    <div class="flex items-start gap-4">
                        <span class="material-symbols-outlined text-primary text-4xl">summarize</span>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold mb-2">Comprehensive School Report</h3>
                            <p class="text-[#617589] mb-4">Complete overview of all school operations including academics, finances, and attendance</p>
                            <button onclick="generateComprehensiveReport()" class="flex items-center gap-2 rounded-lg h-12 px-6 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 hover:brightness-110">
                                <span class="material-symbols-outlined text-lg">download</span>
                                Generate Comprehensive Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Output Area -->
            <div id="report-output" class="hidden mb-8">
                <div class="border border-[#dbe0e6] dark:border-[#2d3748] rounded-xl p-6 bg-white dark:bg-background-dark">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold" id="report-title">Report Output</h3>
                        <button onclick="closeReport()" class="text-[#617589] hover:text-primary">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <div id="report-content" class="text-sm">
                        <!-- Report content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    // Load dashboard statistics
    async function loadDashboardStats() {
        try {
            const response = await fetch('../api/dashboard/analytics.php');
            if (!response.ok) throw new Error('Failed to load stats');
            
            const data = await response.json();
            
            document.getElementById('active-students').textContent = data.statistics.active_students || '0';
            document.getElementById('active-teachers').textContent = data.statistics.active_teachers || '0';
            
            // Calculate attendance rate from attendance_trend
            if (data.attendance_trend && data.attendance_trend.length > 0) {
                // Use the most recent attendance rate
                const latestAttendance = data.attendance_trend[0];
                document.getElementById('attendance-rate').textContent = latestAttendance.attendance_rate + '%';
            } else {
                document.getElementById('attendance-rate').textContent = '0%';
            }
        } catch (error) {
            console.error('Error loading stats:', error);
            document.getElementById('active-students').textContent = '0';
            document.getElementById('active-teachers').textContent = '0';
            document.getElementById('attendance-rate').textContent = '0%';
        }
    }

    // Generate Financial Report
    async function generateFinancialReport(type) {
        const year = document.getElementById('academic-year').value;
        const term = document.getElementById('term-filter').value;
        
        try {
            const params = new URLSearchParams({
                type: type,
                start_date: `${year}-01-01`,
                end_date: `${year}-12-31`
            });
            
            const response = await fetch(`../api/reports/financial-summary.php?${params}`);
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Financial Summary Report', formatFinancialReport(data));
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    // Generate Defaulters Report
    async function generateDefaultersReport() {
        try {
            const response = await fetch('../api/fees/defaulters-report.php');
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Fee Defaulters Report', formatDefaultersReport(data));
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    // Generate Academic Summary
    async function generateAcademicSummary() {
        const year = document.getElementById('academic-year').value;
        const term = document.getElementById('term-filter').value;
        
        try {
            const params = new URLSearchParams({
                academic_year: year
            });
            if (term) params.append('term', term);
            
            const response = await fetch(`../api/reports/academic-summary.php?${params}`);
            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Failed to generate report');
            }
            
            const data = await response.json();
            
            // Check if there's any data
            if (data.statistics && data.statistics.total_students_assessed === 0) {
                displayReport('Academic Summary Report', '<div class="p-6 text-center"><p class="text-lg text-gray-600">No assessment data available for the selected academic year.</p><p class="text-sm text-gray-500 mt-2">Please enter assessment records first.</p></div>');
            } else {
                displayReport('Academic Summary Report', formatAcademicReport(data));
            }
        } catch (error) {
            console.error('Academic summary error:', error);
            alert('Error generating report: ' + error.message);
        }
    }

    // Generate Comprehensive Report
    async function generateComprehensiveReport() {
        const year = document.getElementById('academic-year').value;
        
        try {
            const params = new URLSearchParams({ academic_year: year });
            const response = await fetch(`../api/reports/comprehensive-report.php?${params}`);
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Comprehensive School Report', formatComprehensiveReport(data));
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    // Format reports
    function formatFinancialReport(data) {
        let html = '<div class="space-y-4">';
        html += '<div class="grid grid-cols-3 gap-4 mb-6">';
        html += `<div class="p-4 bg-blue-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Total Collected</p><p class="text-2xl font-bold">GHS ${data.overview?.total_collected || 0}</p></div>`;
        html += `<div class="p-4 bg-green-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Transactions</p><p class="text-2xl font-bold">${data.overview?.total_transactions || 0}</p></div>`;
        html += `<div class="p-4 bg-purple-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Average</p><p class="text-2xl font-bold">GHS ${data.overview?.average_per_transaction || 0}</p></div>`;
        html += '</div>';
        
        if (data.by_fee_type && data.by_fee_type.length > 0) {
            html += '<h4 class="font-bold mb-2">By Fee Type</h4>';
            html += '<table class="w-full text-sm"><thead><tr class="border-b"><th class="text-left py-2">Fee Type</th><th class="text-right py-2">Transactions</th><th class="text-right py-2">Total Amount</th></tr></thead><tbody>';
            data.by_fee_type.forEach(item => {
                html += `<tr class="border-b"><td class="py-2">${item.fee_type}</td><td class="text-right">${item.transaction_count}</td><td class="text-right">GHS ${item.total_amount}</td></tr>`;
            });
            html += '</tbody></table>';
        }
        
        html += '</div>';
        return html;
    }

    function formatDefaultersReport(data) {
        let html = '<div class="space-y-4">';
        html += `<p class="text-lg mb-4">Total Defaulters: <strong>${data.total_defaulters || 0}</strong></p>`;
        
        if (data.defaulters && data.defaulters.length > 0) {
            html += '<table class="w-full text-sm"><thead><tr class="border-b"><th class="text-left py-2">Student</th><th class="text-left py-2">Class</th><th class="text-right py-2">Balance</th></tr></thead><tbody>';
            data.defaulters.forEach(student => {
                html += `<tr class="border-b"><td class="py-2">${student.name}</td><td>${student.class_name}</td><td class="text-right text-red-600 font-bold">GHS ${student.balance}</td></tr>`;
            });
            html += '</tbody></table>';
        }
        
        html += '</div>';
        return html;
    }

    function formatAcademicReport(data) {
        let html = '<div class="space-y-4">';
        
        if (data.statistics) {
            html += '<div class="grid grid-cols-3 gap-4 mb-6">';
            html += `<div class="p-4 bg-blue-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Students Assessed</p><p class="text-2xl font-bold">${data.statistics.total_students_assessed || 0}</p></div>`;
            html += `<div class="p-4 bg-green-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Overall Average</p><p class="text-2xl font-bold">${parseFloat(data.statistics.overall_average || 0).toFixed(1)}%</p></div>`;
            html += `<div class="p-4 bg-purple-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Assessments</p><p class="text-2xl font-bold">${data.statistics.total_assessments || 0}</p></div>`;
            html += '</div>';
        }
        
        if (data.subject_performance && data.subject_performance.length > 0) {
            html += '<h4 class="font-bold mb-2">Subject Performance</h4>';
            html += '<table class="w-full text-sm"><thead><tr class="border-b"><th class="text-left py-2">Subject</th><th class="text-right py-2">Students</th><th class="text-right py-2">Average %</th></tr></thead><tbody>';
            data.subject_performance.forEach(subject => {
                html += `<tr class="border-b"><td class="py-2">${subject.subject_name}</td><td class="text-right">${subject.students_assessed}</td><td class="text-right">${parseFloat(subject.avg_percentage || 0).toFixed(1)}%</td></tr>`;
            });
            html += '</tbody></table>';
        }
        
        html += '</div>';
        return html;
    }

    function formatComprehensiveReport(data) {
        let html = '<div class="space-y-6">';
        
        // Statistics
        if (data.statistics) {
            html += '<div><h4 class="font-bold mb-3">School Statistics</h4>';
            html += '<div class="grid grid-cols-4 gap-4">';
            html += `<div class="p-4 bg-blue-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Students</p><p class="text-xl font-bold">${data.statistics.total_students || 0}</p></div>`;
            html += `<div class="p-4 bg-green-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Teachers</p><p class="text-xl font-bold">${data.statistics.total_teachers || 0}</p></div>`;
            html += `<div class="p-4 bg-purple-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Classes</p><p class="text-xl font-bold">${data.statistics.total_classes || 0}</p></div>`;
            html += `<div class="p-4 bg-orange-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Subjects</p><p class="text-xl font-bold">${data.statistics.total_subjects || 0}</p></div>`;
            html += '</div></div>';
        }
        
        // Attendance
        if (data.attendance) {
            html += '<div><h4 class="font-bold mb-3">Attendance Summary</h4>';
            html += `<p>Attendance Rate: <strong>${data.attendance.attendance_rate || 0}%</strong> (${data.attendance.present_count || 0} present out of ${data.attendance.total_records || 0})</p>`;
            html += '</div>';
        }
        
        // Financial
        if (data.financial) {
            html += '<div><h4 class="font-bold mb-3">Financial Summary</h4>';
            html += `<p>Total Collected: <strong>GHS ${data.financial.total_collected || 0}</strong> from ${data.financial.total_transactions || 0} transactions</p>`;
            html += '</div>';
        }
        
        html += '</div>';
        return html;
    }

    function displayReport(title, content) {
        document.getElementById('report-title').textContent = title;
        document.getElementById('report-content').innerHTML = content;
        document.getElementById('report-output').classList.remove('hidden');
        document.getElementById('report-output').scrollIntoView({ behavior: 'smooth' });
    }

    function closeReport() {
        document.getElementById('report-output').classList.add('hidden');
    }

    function showStudentSelector() {
        const studentId = prompt('Enter Student ID:');
        if (studentId) {
            generateStudentReport(studentId);
        }
    }

    async function generateStudentReport(studentId) {
        const year = document.getElementById('academic-year').value;
        const term = document.getElementById('term-filter').value;
        
        try {
            const params = new URLSearchParams({
                student_id: studentId,
                academic_year: year
            });
            if (term) params.append('term', term);
            
            const response = await fetch(`../api/reports/student-performance-report.php?${params}`);
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Student Performance Report', formatStudentReport(data));
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    function formatStudentReport(data) {
        let html = '<div class="space-y-4">';
        
        if (data.student) {
            html += `<h4 class="text-xl font-bold">${data.student.name}</h4>`;
            html += `<p class="text-gray-600">Class: ${data.student.class_name} | ID: ${data.student.student_id}</p>`;
        }
        
        if (data.overall_performance) {
            html += '<div class="grid grid-cols-3 gap-4 my-4">';
            html += `<div class="p-4 bg-blue-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Overall %</p><p class="text-2xl font-bold">${data.overall_performance.percentage}%</p></div>`;
            html += `<div class="p-4 bg-green-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Class Rank</p><p class="text-2xl font-bold">${data.overall_performance.class_rank}/${data.overall_performance.total_in_class}</p></div>`;
            html += `<div class="p-4 bg-purple-50 rounded-lg"><p class="text-xs font-bold text-gray-600">Subjects</p><p class="text-2xl font-bold">${data.overall_performance.subjects_assessed}</p></div>`;
            html += '</div>';
        }
        
        if (data.assessments && data.assessments.length > 0) {
            html += '<h4 class="font-bold mb-2">Subject Scores</h4>';
            html += '<table class="w-full text-sm"><thead><tr class="border-b"><th class="text-left py-2">Subject</th><th class="text-center py-2">Type</th><th class="text-right py-2">Score</th><th class="text-right py-2">Percentage</th></tr></thead><tbody>';
            data.assessments.forEach(assessment => {
                const assessmentType = assessment.assessment_type || 'N/A';
                const score = assessment.score || assessment.total_score || 0;
                const maxScore = assessment.max_score || 100;
                const percentage = assessment.percentage || ((score / maxScore) * 100).toFixed(1);
                html += `<tr class="border-b"><td class="py-2">${assessment.subject_name}</td><td class="text-center">${assessmentType}</td><td class="text-right">${score}/${maxScore}</td><td class="text-right">${percentage}%</td></tr>`;
            });
            html += '</tbody></table>';
        }
        
        html += '</div>';
        return html;
    }

    async function generateAttendanceReport() {
        try {
            const response = await fetch('../api/attendance/report-daily.php');
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Attendance Report', '<p>Attendance report data loaded. See console for details.</p>');
            console.log('Attendance Report:', data);
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    async function generateTeacherWorkload() {
        try {
            const response = await fetch('../api/reports/teacher-workload-report.php');
            if (!response.ok) throw new Error('Failed to generate report');
            
            const data = await response.json();
            displayReport('Teacher Workload Report', formatTeacherWorkloadReport(data));
        } catch (error) {
            alert('Error generating report: ' + error.message);
        }
    }

    function formatTeacherWorkloadReport(data) {
        let html = '<div class="space-y-4">';
        
        if (data.teachers && data.teachers.length > 0) {
            html += '<table class="w-full text-sm"><thead><tr class="border-b"><th class="text-left py-2">Teacher</th><th class="text-right py-2">Classes</th><th class="text-right py-2">Subjects</th><th class="text-right py-2">Students</th></tr></thead><tbody>';
            data.teachers.forEach(teacher => {
                html += `<tr class="border-b"><td class="py-2">${teacher.name}</td><td class="text-right">${teacher.classes_count}</td><td class="text-right">${teacher.subjects_count}</td><td class="text-right">${teacher.students_count}</td></tr>`;
            });
            html += '</tbody></table>';
        }
        
        html += '</div>';
        return html;
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
        loadDashboardStats();
        
        document.getElementById('academic-year').addEventListener('change', loadDashboardStats);
    });
</script>
</body>
</html>
