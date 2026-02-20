<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

checkAuth();
requireRole('admin');

$pageTitle = 'Add Teacher';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo $pageTitle; ?> - EduManage Ghana</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@100..700,0..1&display=swap" rel="stylesheet"/>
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
                    }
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
            </div>
        </div>
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-3">
                <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="../api/auth/logout.php" class="text-sm text-[#617589] hover:text-primary">Logout</a>
            </div>
        </div>
    </header>
    
    <main class="flex flex-1 flex-col items-center py-8">
        <div class="w-full max-w-[900px] px-6">
            <!-- Page Heading -->
            <div class="flex items-center gap-4 mb-8">
                <a href="teachers.php" class="p-2 hover:bg-[#f0f2f4] rounded-lg transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div class="flex flex-col gap-1">
                    <h1 class="text-4xl font-black leading-tight tracking-[-0.033em]">Add New Teacher</h1>
                    <p class="text-[#617589] text-base">Enter teacher information to add to the system</p>
                </div>
            </div>

            <!-- Alert Messages -->
            <div id="alert-container"></div>

            <!-- Form -->
            <form id="teacher-form" class="bg-white dark:bg-background-dark rounded-xl shadow-sm border border-[#dbe0e6] dark:border-[#2d3748] p-8">
                <!-- Personal Information -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">person</span>
                        Personal Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold mb-2">First Name *</label>
                            <input type="text" name="first_name" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Last Name *</label>
                            <input type="text" name="last_name" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Staff ID *</label>
                            <input type="text" name="staff_id" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]" placeholder="TCH-2026-001">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Phone *</label>
                            <input type="tel" name="phone" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]" placeholder="0241234567">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Email *</label>
                            <input type="email" name="email" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]" placeholder="teacher@school.gh">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Qualification</label>
                            <input type="text" name="qualification" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]" placeholder="B.Ed, M.Ed, etc.">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Hire Date *</label>
                            <input type="date" name="hire_date" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Status</label>
                            <select name="status" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- User Account (Optional) -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">account_circle</span>
                        User Account (Optional)
                    </h2>
                    <div class="mb-4">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" id="create-user-account" class="rounded">
                            <span class="text-sm font-medium">Create login account for this teacher</span>
                        </label>
                    </div>
                    <div id="user-account-fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold mb-2">Username</label>
                            <input type="text" name="username" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-2">Password</label>
                            <input type="password" name="password" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold mb-2">Role</label>
                            <select name="role" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-[#1e293b]">
                                <option value="teacher">Teacher</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex gap-4 justify-end pt-6 border-t border-[#dbe0e6] dark:border-[#2d3748]">
                    <a href="teachers.php" class="flex items-center justify-center h-12 px-6 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] text-sm font-bold hover:bg-[#f0f2f4] transition-colors">
                        Cancel
                    </a>
                    <button type="submit" id="submit-btn" class="flex items-center gap-2 h-12 px-6 rounded-lg bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 hover:brightness-110 transition-all">
                        <span class="material-symbols-outlined text-lg">save</span>
                        <span>Save Teacher</span>
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    // Toggle user account fields
    document.getElementById('create-user-account').addEventListener('change', (e) => {
        const fields = document.getElementById('user-account-fields');
        if (e.target.checked) {
            fields.classList.remove('hidden');
            fields.querySelectorAll('input').forEach(input => {
                if (input.name !== 'role') {
                    input.required = true;
                }
            });
        } else {
            fields.classList.add('hidden');
            fields.querySelectorAll('input').forEach(input => {
                input.required = false;
            });
        }
    });

    // Auto-generate username from name
    const firstNameInput = document.querySelector('input[name="first_name"]');
    const lastNameInput = document.querySelector('input[name="last_name"]');
    const usernameInput = document.querySelector('input[name="username"]');

    function generateUsername() {
        if (document.getElementById('create-user-account').checked) {
            const firstName = firstNameInput.value.toLowerCase().trim();
            const lastName = lastNameInput.value.toLowerCase().trim();
            if (firstName && lastName) {
                usernameInput.value = `${firstName}.${lastName}`;
            }
        }
    }

    firstNameInput.addEventListener('blur', generateUsername);
    lastNameInput.addEventListener('blur', generateUsername);

    // Set today as default hire date
    document.querySelector('input[name="hire_date"]').valueAsDate = new Date();

    // Form submission
    document.getElementById('teacher-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submit-btn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="material-symbols-outlined animate-spin">progress_activity</span><span>Saving...</span>';
        
        const formData = new FormData(e.target);
        const data = {};
        
        formData.forEach((value, key) => {
            data[key] = value;
        });
        
        // Combine first and last name
        data.name = `${data.first_name} ${data.last_name}`;
        
        // Remove user account fields if not creating account
        if (!document.getElementById('create-user-account').checked) {
            delete data.username;
            delete data.password;
            delete data.role;
        }
        
        try {
            const response = await fetch('../api/teachers/create.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (response.ok && result.success) {
                showAlert('success', 'Teacher added successfully!');
                setTimeout(() => {
                    window.location.href = 'teachers.php';
                }, 1500);
            } else {
                showAlert('error', result.message || 'Failed to add teacher. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('error', 'An error occurred. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });

    // Show alert
    function showAlert(type, message) {
        const container = document.getElementById('alert-container');
        const alertClass = type === 'success' ? 'bg-green-50 border-green-500 text-green-800' : 'bg-red-50 border-red-500 text-red-800';
        const icon = type === 'success' ? 'check_circle' : 'error';
        
        container.innerHTML = `
            <div class="${alertClass} border-l-4 p-4 mb-6 rounded-r-lg">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined">${icon}</span>
                    <p class="font-medium">${message}</p>
                </div>
            </div>
        `;
        
        setTimeout(() => {
            container.innerHTML = '';
        }, 5000);
    }
</script>
</body>
</html>
