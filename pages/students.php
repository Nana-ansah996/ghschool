<?php
/**
 * Student Management Directory
 * School Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// Get classes for filter dropdown
$classesResult = $db->query("SELECT id, name FROM classes ORDER BY id");
$classes = [];
while ($row = $classesResult->fetch_assoc()) {
    $classes[] = $row;
}

// Get stats
$totalStudents = $db->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$activeStudents = $db->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'];
$attendanceAlerts = $db->query("SELECT COUNT(DISTINCT student_id) as count FROM attendance WHERE status = 'absent' AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Student Directory - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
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
                    }
                },
            },
        }
    </script>
    <style>
        body { font-family: 'Lexend', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark font-display text-[#111418] dark:text-white transition-colors duration-200">
<div class="relative flex h-auto min-h-screen w-full flex-col">
    <!-- Top Navigation -->
    <header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-background-dark px-10 py-3 sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <div class="size-8 text-primary">
                <span class="material-symbols-outlined text-3xl">school</span>
            </div>
            <h2 class="text-[#111418] dark:text-white text-lg font-bold leading-tight tracking-[-0.015em]">Bright Path Academy</h2>
        </div>
        <div class="flex flex-1 justify-end gap-8">
            <nav class="flex items-center gap-9">
                <a class="text-[#111418] dark:text-gray-200 text-sm font-medium hover:text-primary transition-colors" href="/ghschool/pages/dashboard.php">Dashboard</a>
                <a class="text-primary text-sm font-bold border-b-2 border-primary pb-1" href="/ghschool/pages/students.php">Students</a>
                <a class="text-[#111418] dark:text-gray-200 text-sm font-medium hover:text-primary transition-colors" href="/ghschool/pages/teachers.php">Teachers</a>
                <a class="text-[#111418] dark:text-gray-200 text-sm font-medium hover:text-primary transition-colors" href="/ghschool/pages/classes.php">Classes</a>
            </nav>
            <div class="flex gap-2">
                <button class="flex size-10 cursor-pointer items-center justify-center rounded-lg bg-[#f0f2f4] dark:bg-gray-800 text-[#111418] dark:text-white hover:bg-gray-200 transition-colors">
                    <span class="material-symbols-outlined">notifications</span>
                </button>
                <a href="/ghschool/api/auth/logout.php" class="flex size-10 cursor-pointer items-center justify-center rounded-lg bg-[#f0f2f4] dark:bg-gray-800 text-[#111418] dark:text-white hover:bg-red-100 hover:text-red-600 transition-colors">
                    <span class="material-symbols-outlined">logout</span>
                </a>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 rounded-full border-2 border-primary bg-primary/10 flex items-center justify-center">
                    <span class="material-symbols-outlined text-primary">person</span>
                </div>
                <span class="text-sm font-medium"><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-1 flex flex-col items-center py-8">
        <div class="w-full max-w-[1200px] px-6 flex flex-col gap-6">
            <!-- Page Heading Section -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h1 class="text-[#111418] dark:text-white text-4xl font-black leading-tight tracking-[-0.033em]">Student Directory</h1>
                    <p class="text-[#617589] dark:text-gray-400 text-base font-normal">Manage and view all students currently enrolled in the school.</p>
                </div>
                <a href="/ghschool/pages/student-add.php" class="flex items-center gap-2 px-6 py-3 bg-primary text-white rounded-lg font-bold hover:bg-blue-600 transition-colors shadow-md">
                    <span class="material-symbols-outlined">person_add</span>
                    <span>Register New Student</span>
                </a>
            </div>

            <!-- Filters Section -->
            <div class="bg-white dark:bg-background-dark p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700 shadow-sm flex flex-wrap items-end gap-6">
                <div class="flex-1 min-w-[300px]">
                    <label class="flex flex-col gap-2">
                        <span class="text-[#111418] dark:text-white text-sm font-semibold">Search Students</span>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                            <input id="search-input" class="form-input w-full pl-11 pr-4 h-12 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary transition-all placeholder:text-[#617589]" placeholder="Search by name or admission number..."/>
                        </div>
                    </label>
                </div>
                <div class="min-w-[200px]">
                    <label class="flex flex-col gap-2">
                        <span class="text-[#111418] dark:text-white text-sm font-semibold">Filter by Class</span>
                        <select id="class-filter" class="form-select w-full h-12 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary transition-all">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="min-w-[200px]">
                    <label class="flex flex-col gap-2">
                        <span class="text-[#111418] dark:text-white text-sm font-semibold">Status</span>
                        <select id="status-filter" class="form-select w-full h-12 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary transition-all">
                            <option value="active">Active</option>
                            <option value="all">All Statuses</option>
                            <option value="graduated">Graduated</option>
                            <option value="withdrawn">Withdrawn</option>
                        </select>
                    </label>
                </div>
            </div>

            <!-- Student Table Section -->
            <div class="bg-white dark:bg-background-dark rounded-xl border border-[#dbe0e6] dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#f8f9fa] dark:bg-gray-800/50 border-b border-[#dbe0e6] dark:border-gray-700">
                                <th class="px-6 py-4 text-sm font-bold text-[#111418] dark:text-gray-200">Admission #</th>
                                <th class="px-6 py-4 text-sm font-bold text-[#111418] dark:text-gray-200">Student Name</th>
                                <th class="px-6 py-4 text-sm font-bold text-[#111418] dark:text-gray-200">Class</th>
                                <th class="px-6 py-4 text-sm font-bold text-[#111418] dark:text-gray-200">Gender</th>
                                <th class="px-6 py-4 text-sm font-bold text-[#111418] dark:text-gray-200 text-center">Status</th>
                                <th class="px-6 py-4 text-sm font-bold text-[#617589] dark:text-gray-400 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="students-table-body" class="divide-y divide-[#dbe0e6] dark:divide-gray-700">
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="material-symbols-outlined text-4xl">hourglass_empty</span>
                                        <span>Loading students...</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination -->
                <div id="pagination" class="flex items-center justify-between px-6 py-4 bg-[#f8f9fa] dark:bg-gray-800/50 border-t border-[#dbe0e6] dark:border-gray-700">
                    <span class="text-sm text-[#617589] dark:text-gray-400 font-medium">
                        Showing <span id="showing-range" class="text-[#111418] dark:text-white font-bold">0</span> of <span id="total-count" class="text-[#111418] dark:text-white font-bold">0</span> students
                    </span>
                    <div id="pagination-links" class="flex items-center gap-1"></div>
                </div>
            </div>

            <!-- Footer Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
                <div class="bg-white dark:bg-background-dark p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700 flex items-center gap-4 shadow-sm">
                    <div class="size-12 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-primary">
                        <span class="material-symbols-outlined text-3xl">groups</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-[#617589] dark:text-gray-400 uppercase tracking-wider">Total Students</p>
                        <p class="text-2xl font-black text-[#111418] dark:text-white"><?php echo number_format($totalStudents); ?></p>
                    </div>
                </div>
                <div class="bg-white dark:bg-background-dark p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700 flex items-center gap-4 shadow-sm">
                    <div class="size-12 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center text-green-600">
                        <span class="material-symbols-outlined text-3xl">check_circle</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-[#617589] dark:text-gray-400 uppercase tracking-wider">Active Enrollment</p>
                        <p class="text-2xl font-black text-[#111418] dark:text-white"><?php echo number_format($activeStudents); ?></p>
                    </div>
                </div>
                <div class="bg-white dark:bg-background-dark p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700 flex items-center gap-4 shadow-sm">
                    <div class="size-12 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center text-amber-600">
                        <span class="material-symbols-outlined text-3xl">warning</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-[#617589] dark:text-gray-400 uppercase tracking-wider">Attendance Alerts</p>
                        <p class="text-2xl font-black text-[#111418] dark:text-white"><?php echo number_format($attendanceAlerts); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
let currentPage = 1;
let currentSearch = '';
let currentClass = '';
let currentStatus = 'active';

function getInitials(firstName, lastName) {
    return (firstName.charAt(0) + lastName.charAt(0)).toUpperCase();
}

function getStatusBadge(status) {
    const badges = {
        'active': 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
        'graduated': 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
        'withdrawn': 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'
    };
    return badges[status] || badges['active'];
}

function getAvatarColor(name) {
    const colors = ['bg-primary/10 text-primary', 'bg-pink-100 text-pink-600', 'bg-orange-100 text-orange-600', 'bg-purple-100 text-purple-600', 'bg-blue-100 text-blue-600', 'bg-green-100 text-green-600'];
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
}

async function loadStudents() {
    const tbody = document.getElementById('students-table-body');
    tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">
        <div class="flex flex-col items-center gap-2">
            <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Loading students...</span>
        </div>
    </td></tr>`;

    const params = new URLSearchParams({
        page: currentPage,
        limit: 10,
        status: currentStatus
    });
    
    if (currentSearch) params.append('search', currentSearch);
    if (currentClass) params.append('class_id', currentClass);

    try {
        const response = await fetch('/ghschool/api/students/list.php?' + params.toString());
        const data = await response.json();

        if (data.success && data.data.students.length > 0) {
            tbody.innerHTML = data.data.students.map(student => `
                <tr class="hover:bg-blue-50/30 dark:hover:bg-blue-900/10 transition-colors group">
                    <td class="px-6 py-5 text-sm font-medium text-[#617589] dark:text-gray-400">${student.admission_number}</td>
                    <td class="px-6 py-5 text-sm font-bold text-[#111418] dark:text-white flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full ${getAvatarColor(student.full_name)} flex items-center justify-center font-bold text-xs">
                            ${getInitials(student.first_name, student.last_name)}
                        </div>
                        ${student.full_name}
                    </td>
                    <td class="px-6 py-5">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#f0f2f4] dark:bg-gray-700 text-[#111418] dark:text-white uppercase tracking-wider">
                            ${student.class_name || 'Unassigned'}
                        </span>
                    </td>
                    <td class="px-6 py-5 text-sm font-medium text-[#111418] dark:text-gray-300 capitalize">${student.gender}</td>
                    <td class="px-6 py-5 text-center">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold ${getStatusBadge(student.status)} capitalize">${student.status}</span>
                    </td>
                    <td class="px-6 py-5 text-right">
                        <div class="flex justify-end gap-2">
                            <a href="/ghschool/pages/student-view.php?id=${student.id}" class="flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary/10 text-primary hover:bg-primary hover:text-white transition-all text-xs font-bold">
                                <span class="material-symbols-outlined text-sm">visibility</span> View
                            </a>
                            <a href="/ghschool/pages/student-edit.php?id=${student.id}" class="flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600 transition-all text-xs font-bold">
                                <span class="material-symbols-outlined text-sm">edit</span> Edit
                            </a>
                        </div>
                    </td>
                </tr>
            `).join('');

            // Update pagination info
            const { pagination } = data.data;
            const start = (pagination.page - 1) * pagination.limit + 1;
            const end = Math.min(pagination.page * pagination.limit, pagination.total);
            document.getElementById('showing-range').textContent = `${start}-${end}`;
            document.getElementById('total-count').textContent = pagination.total;

            // Build pagination links
            buildPagination(pagination);
        } else {
            tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">
                <div class="flex flex-col items-center gap-2">
                    <span class="material-symbols-outlined text-4xl">person_off</span>
                    <span>No students found</span>
                </div>
            </td></tr>`;
            document.getElementById('showing-range').textContent = '0';
            document.getElementById('total-count').textContent = '0';
            document.getElementById('pagination-links').innerHTML = '';
        }
    } catch (error) {
        tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-red-500">Error loading students</td></tr>`;
    }
}

function buildPagination(pagination) {
    const container = document.getElementById('pagination-links');
    let html = '';

    // Previous button
    html += `<button onclick="goToPage(${pagination.page - 1})" ${pagination.page === 1 ? 'disabled' : ''} class="flex size-9 items-center justify-center rounded-lg hover:bg-[#e0e3e7] dark:hover:bg-gray-700 text-[#111418] dark:text-white transition-colors disabled:opacity-50">
        <span class="material-symbols-outlined">chevron_left</span>
    </button>`;

    // Page numbers
    for (let i = 1; i <= Math.min(pagination.pages, 5); i++) {
        if (i === pagination.page) {
            html += `<button class="text-sm font-bold flex size-9 items-center justify-center text-white rounded-lg bg-primary shadow-sm">${i}</button>`;
        } else {
            html += `<button onclick="goToPage(${i})" class="text-sm font-medium flex size-9 items-center justify-center text-[#111418] dark:text-white rounded-lg hover:bg-[#f0f2f4] dark:hover:bg-gray-700 transition-colors">${i}</button>`;
        }
    }

    if (pagination.pages > 5) {
        html += `<span class="text-gray-400 px-2">...</span>`;
        html += `<button onclick="goToPage(${pagination.pages})" class="text-sm font-medium flex size-9 items-center justify-center text-[#111418] dark:text-white rounded-lg hover:bg-[#f0f2f4] dark:hover:bg-gray-700 transition-colors">${pagination.pages}</button>`;
    }

    // Next button
    html += `<button onclick="goToPage(${pagination.page + 1})" ${pagination.page === pagination.pages ? 'disabled' : ''} class="flex size-9 items-center justify-center rounded-lg hover:bg-[#e0e3e7] dark:hover:bg-gray-700 text-[#111418] dark:text-white transition-colors disabled:opacity-50">
        <span class="material-symbols-outlined">chevron_right</span>
    </button>`;

    container.innerHTML = html;
}

function goToPage(page) {
    if (page < 1) return;
    currentPage = page;
    loadStudents();
}

// Event listeners
document.getElementById('search-input').addEventListener('input', debounce(function(e) {
    currentSearch = e.target.value;
    currentPage = 1;
    loadStudents();
}, 300));

document.getElementById('class-filter').addEventListener('change', function(e) {
    currentClass = e.target.value;
    currentPage = 1;
    loadStudents();
});

document.getElementById('status-filter').addEventListener('change', function(e) {
    currentStatus = e.target.value;
    currentPage = 1;
    loadStudents();
});

function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

// Initial load
document.addEventListener('DOMContentLoaded', loadStudents);
</script>
</body>
</html>
