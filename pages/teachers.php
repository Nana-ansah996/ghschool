<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

checkAuth();
requireRole(['admin', 'teacher']);

$pageTitle = 'Teacher Management';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo $pageTitle; ?> - EduManage Ghana</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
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
                <a class="text-sm font-medium leading-normal text-primary underline underline-offset-4" href="teachers.php">Teachers</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="classes.php">Classes</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="reports.php">Reports</a>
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
        <div class="w-full max-w-[1200px] px-6">
            <!-- Page Heading -->
            <div class="flex flex-wrap justify-between items-end gap-4 mb-8">
                <div class="flex flex-col gap-2">
                    <h1 class="text-4xl font-black leading-tight tracking-[-0.033em]">Teacher Management</h1>
                    <p class="text-[#617589] text-lg font-medium">Manage and view all faculty members and teaching staff</p>
                </div>
                <?php if (isAdmin()): ?>
                <button onclick="showAddTeacherModal()" class="flex items-center gap-2 rounded-lg h-12 px-6 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 hover:brightness-110">
                    <span class="material-symbols-outlined text-lg">person_add</span>
                    Add Teacher
                </button>
                <?php endif; ?>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white dark:bg-background-dark rounded-xl shadow-sm border border-[#dbe0e6] dark:border-[#2d3748] overflow-hidden mb-6">
                <div class="p-4 flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <input type="text" id="search-input" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm" placeholder="Search by name, staff ID, or email...">
                    </div>
                    <select id="status-filter" class="h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm font-medium">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <!-- Teachers Table -->
            <div class="bg-white dark:bg-background-dark rounded-xl shadow-sm border border-[#dbe0e6] dark:border-[#2d3748] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#f0f2f4] dark:bg-[#1e293b] text-[#617589] text-xs font-bold uppercase tracking-wider">
                                <th class="px-6 py-4">Teacher Name</th>
                                <th class="px-6 py-4">Staff ID</th>
                                <th class="px-6 py-4">Email</th>
                                <th class="px-6 py-4">Phone</th>
                                <th class="px-6 py-4">Status</th>
                                <?php if (isAdmin()): ?>
                                <th class="px-6 py-4 text-right">Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="teachers-table-body" class="divide-y divide-[#f0f2f4] dark:divide-[#2d3748]">
                            <tr>
                                <td colspan="<?php echo isAdmin() ? '6' : '5'; ?>" class="px-6 py-8 text-center text-[#617589]">
                                    <span class="material-symbols-outlined text-4xl mb-2">hourglass_empty</span>
                                    <p>Loading teachers...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div id="pagination" class="px-6 py-4 flex items-center justify-between border-t border-[#f0f2f4] dark:border-[#2d3748]">
                    <p id="pagination-info" class="text-sm text-[#617589]">Loading...</p>
                    <div id="pagination-buttons" class="flex gap-2"></div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    let currentPage = 1;
    let totalPages = 1;

    // Load teachers
    async function loadTeachers(page = 1, search = '', status = '') {
        try {
            const params = new URLSearchParams({
                page: page,
                per_page: 20
            });
            
            if (search) params.append('search', search);
            if (status) params.append('status', status);
            
            const response = await fetch(`../api/teachers/list.php?${params}`);
            if (!response.ok) throw new Error('Failed to load teachers');
            
            const data = await response.json();
            
            displayTeachers(data.data || []);
            updatePagination(data.pagination || {});
            
        } catch (error) {
            console.error('Error loading teachers:', error);
            document.getElementById('teachers-table-body').innerHTML = `
                <tr>
                    <td colspan="<?php echo isAdmin() ? '6' : '5'; ?>" class="px-6 py-8 text-center text-red-600">
                        <p>Error loading teachers. Please try again.</p>
                    </td>
                </tr>
            `;
        }
    }

    // Display teachers
    function displayTeachers(teachers) {
        const tbody = document.getElementById('teachers-table-body');
        
        if (teachers.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="<?php echo isAdmin() ? '6' : '5'; ?>" class="px-6 py-8 text-center text-[#617589]">
                        <span class="material-symbols-outlined text-4xl mb-2">person_off</span>
                        <p>No teachers found</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = teachers.map(teacher => `
            <tr class="hover:bg-[#f6f7f8] dark:hover:bg-[#1e293b] transition-colors">
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="size-10 rounded-full bg-primary/10 flex items-center justify-center">
                            <span class="material-symbols-outlined text-primary">person</span>
                        </div>
                        <span class="font-medium">${teacher.name || teacher.first_name + ' ' + teacher.last_name}</span>
                    </div>
                </td>
                <td class="px-6 py-4 text-sm font-mono text-[#617589]">${teacher.staff_id}</td>
                <td class="px-6 py-4 text-sm text-[#617589]">${teacher.email || 'N/A'}</td>
                <td class="px-6 py-4 text-sm text-[#617589]">${teacher.phone || 'N/A'}</td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-1.5">
                        <div class="size-2 rounded-full ${teacher.status === 'active' ? 'bg-green-500' : 'bg-gray-400'}"></div>
                        <span class="text-sm capitalize">${teacher.status}</span>
                    </div>
                </td>
                <?php if (isAdmin()): ?>
                <td class="px-6 py-4 text-right">
                    <div class="flex justify-end gap-2">
                        <button onclick="viewTeacher(${teacher.id})" class="p-2 hover:bg-[#f0f2f4] dark:hover:bg-[#2d3748] rounded-lg transition-colors text-primary" title="View Details">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </button>
                        <button onclick="editTeacher(${teacher.id})" class="p-2 hover:bg-[#f0f2f4] dark:hover:bg-[#2d3748] rounded-lg transition-colors text-[#617589]" title="Edit">
                            <span class="material-symbols-outlined text-lg">edit</span>
                        </button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
        `).join('');
    }

    // Update pagination
    function updatePagination(pagination) {
        currentPage = pagination.current_page || 1;
        totalPages = pagination.total_pages || 1;
        
        const info = document.getElementById('pagination-info');
        const buttons = document.getElementById('pagination-buttons');
        
        const start = ((currentPage - 1) * (pagination.per_page || 20)) + 1;
        const end = Math.min(currentPage * (pagination.per_page || 20), pagination.total || 0);
        
        info.textContent = `Showing ${start} to ${end} of ${pagination.total || 0} teachers`;
        
        // Generate pagination buttons
        let buttonsHTML = `
            <button onclick="loadTeachers(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} 
                class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#dbe0e6] hover:bg-[#f0f2f4] transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                <span class="material-symbols-outlined text-lg">chevron_left</span>
            </button>
        `;
        
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                buttonsHTML += `
                    <button onclick="loadTeachers(${i})" 
                        class="flex h-10 w-10 items-center justify-center rounded-lg ${i === currentPage ? 'bg-primary text-white' : 'border border-[#dbe0e6] hover:bg-[#f0f2f4]'} font-bold text-sm transition-colors">
                        ${i}
                    </button>
                `;
            } else if (i === currentPage - 2 || i === currentPage + 2) {
                buttonsHTML += `<span class="flex items-center px-2">...</span>`;
            }
        }
        
        buttonsHTML += `
            <button onclick="loadTeachers(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} 
                class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#dbe0e6] hover:bg-[#f0f2f4] transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                <span class="material-symbols-outlined text-lg">chevron_right</span>
            </button>
        `;
        
        buttons.innerHTML = buttonsHTML;
    }

    // Search and filter handlers
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentPage = 1;
            loadTeachers(currentPage, e.target.value, document.getElementById('status-filter').value);
        }, 500);
    });

    document.getElementById('status-filter').addEventListener('change', (e) => {
        currentPage = 1;
        loadTeachers(currentPage, document.getElementById('search-input').value, e.target.value);
    });

    // Actions
    function viewTeacher(id) {
        window.location.href = `teacher-view.php?id=${id}`;
    }

    function editTeacher(id) {
        window.location.href = `teacher-edit.php?id=${id}`;
    }

    function showAddTeacherModal() {
        window.location.href = 'teacher-add.php';
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
        loadTeachers();
    });
</script>
</body>
</html>
