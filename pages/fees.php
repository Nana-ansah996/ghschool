<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

checkAuth();
requireRole(['admin', 'accountant']);

$pageTitle = 'Fee Management';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo $pageTitle; ?> - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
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
        body { font-family: 'Lexend', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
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
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="teachers.php">Teachers</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="classes.php">Classes</a>
                <a class="text-sm font-medium leading-normal text-primary underline underline-offset-4" href="fees.php">Fees</a>
                <a class="text-sm font-medium leading-normal hover:text-primary transition-colors" href="reports.php">Reports</a>
            </div>
        </div>
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#617589] cursor-pointer">notifications</span>
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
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
                    <h1 class="text-4xl font-black leading-tight tracking-[-0.033em]">Fee Management</h1>
                    <p class="text-[#617589] text-lg font-medium">Record and manage student fee payments</p>
                </div>
                <button onclick="showRecordPaymentModal()" class="flex items-center gap-2 rounded-lg h-12 px-6 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 hover:brightness-110">
                    <span class="material-symbols-outlined text-lg">add_card</span>
                    Record Payment
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <p class="text-[#617589] text-sm font-medium">Total Collected</p>
                        <span class="material-symbols-outlined text-green-500">trending_up</span>
                    </div>
                    <p id="total-collected" class="text-2xl font-bold">GH₵ 0.00</p>
                </div>
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <p class="text-[#617589] text-sm font-medium">Total Transactions</p>
                        <span class="material-symbols-outlined text-primary">receipt_long</span>
                    </div>
                    <p id="total-transactions" class="text-2xl font-bold">0</p>
                </div>
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-[#2d3a4b] shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <p class="text-[#617589] text-sm font-medium">Paying Students</p>
                        <span class="material-symbols-outlined text-blue-500">groups</span>
                    </div>
                    <p id="paying-students" class="text-2xl font-bold">0</p>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white dark:bg-background-dark rounded-xl shadow-sm border border-[#dbe0e6] dark:border-[#2d3748] overflow-hidden mb-6">
                <div class="p-4 flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <input type="text" id="search-input" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm" placeholder="Search by student name or receipt number...">
                    </div>
                    <select id="fee-type-filter" class="h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm font-medium">
                        <option value="">All Fee Types</option>
                        <option value="tuition">Tuition</option>
                        <option value="pta">PTA</option>
                        <option value="feeding">Feeding</option>
                        <option value="other">Other</option>
                    </select>
                    <select id="payment-method-filter" class="h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm font-medium">
                        <option value="">All Methods</option>
                        <option value="cash">Cash</option>
                        <option value="mobile_money">Mobile Money</option>
                        <option value="bank">Bank Transfer</option>
                    </select>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="bg-white dark:bg-background-dark rounded-xl shadow-sm border border-[#dbe0e6] dark:border-[#2d3748] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#f0f2f4] dark:bg-[#1e293b] text-[#617589] text-xs font-bold uppercase tracking-wider">
                                <th class="px-6 py-4">Receipt #</th>
                                <th class="px-6 py-4">Student</th>
                                <th class="px-6 py-4">Fee Type</th>
                                <th class="px-6 py-4">Amount</th>
                                <th class="px-6 py-4">Method</th>
                                <th class="px-6 py-4">Date</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="payments-table-body" class="divide-y divide-[#f0f2f4] dark:divide-[#2d3748]">
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-[#617589]">
                                    <span class="material-symbols-outlined text-4xl mb-2">hourglass_empty</span>
                                    <p>Loading payments...</p>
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

<!-- Record Payment Modal -->
<div id="payment-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white dark:bg-[#1a242f] rounded-xl shadow-xl w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-[#dbe0e6] dark:border-[#2d3748]">
            <h2 class="text-xl font-bold">Record Payment</h2>
        </div>
        <form id="payment-form" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium mb-2">Student</label>
                <select id="student-select" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm">
                    <option value="">Select Student</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Fee Category</label>
                <select id="fee-category" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm">
                    <option value="">Select Fee Category</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Amount (GH₵)</label>
                <input type="number" id="amount" step="0.01" min="0" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm" placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Payment Method</label>
                <select id="payment-method" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm">
                    <option value="cash">Cash</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="bank">Bank Transfer</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Payment Date</label>
                <input type="date" id="payment-date" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Remarks (Optional)</label>
                <textarea id="remarks" rows="2" class="w-full px-4 py-3 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] bg-[#f0f2f4] dark:bg-[#1e293b] text-sm" placeholder="Additional notes..."></textarea>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="hidePaymentModal()" class="flex-1 h-12 rounded-lg border border-[#dbe0e6] text-sm font-bold hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 h-12 rounded-lg bg-primary text-white text-sm font-bold hover:brightness-110">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentPage = 1;

    // Load payments
    async function loadPayments(page = 1) {
        try {
            const search = document.getElementById('search-input').value;
            const feeType = document.getElementById('fee-type-filter').value;
            const method = document.getElementById('payment-method-filter').value;
            
            const params = new URLSearchParams({ page, per_page: 20 });
            if (search) params.append('search', search);
            if (feeType) params.append('fee_type', feeType);
            if (method) params.append('payment_method', method);
            
            const response = await fetch(`../api/fees/list-payments.php?${params}`);
            const data = await response.json();
            
            if (data.error) throw new Error(data.error);
            
            displayPayments(data.data || []);
            updatePagination(data.pagination || {});
            updateSummary(data.summary || {});
            
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('payments-table-body').innerHTML = `
                <tr><td colspan="7" class="px-6 py-8 text-center text-red-500">Error loading payments</td></tr>
            `;
        }
    }

    function displayPayments(payments) {
        const tbody = document.getElementById('payments-table-body');
        
        if (payments.length === 0) {
            tbody.innerHTML = `
                <tr><td colspan="7" class="px-6 py-8 text-center text-[#617589]">
                    <span class="material-symbols-outlined text-4xl mb-2">receipt_long</span>
                    <p>No payments found</p>
                </td></tr>
            `;
            return;
        }
        
        tbody.innerHTML = payments.map(p => `
            <tr class="hover:bg-[#f6f7f8] dark:hover:bg-[#1e293b] transition-colors">
                <td class="px-6 py-4 font-mono text-sm">${p.receipt_number || 'N/A'}</td>
                <td class="px-6 py-4">
                    <div class="font-medium">${p.student_name || p.first_name + ' ' + p.last_name}</div>
                    <div class="text-xs text-[#617589]">${p.class_name || ''}</div>
                </td>
                <td class="px-6 py-4"><span class="px-2 py-1 rounded bg-primary/10 text-primary text-xs font-medium capitalize">${p.fee_type || p.fee_category || 'N/A'}</span></td>
                <td class="px-6 py-4 font-bold">GH₵ ${parseFloat(p.amount_paid || 0).toFixed(2)}</td>
                <td class="px-6 py-4 text-sm capitalize">${(p.payment_method || '').replace('_', ' ')}</td>
                <td class="px-6 py-4 text-sm text-[#617589]">${p.payment_date || ''}</td>
                <td class="px-6 py-4 text-right">
                    <button onclick="viewPayment(${p.id})" class="p-2 hover:bg-[#f0f2f4] rounded-lg text-primary" title="View">
                        <span class="material-symbols-outlined text-lg">visibility</span>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    function updatePagination(pagination) {
        currentPage = pagination.current_page || 1;
        const totalPages = pagination.total_pages || 1;
        const total = pagination.total || 0;
        
        document.getElementById('pagination-info').textContent = `Showing ${((currentPage-1)*20)+1} to ${Math.min(currentPage*20, total)} of ${total} payments`;
        
        let buttons = '';
        if (currentPage > 1) buttons += `<button onclick="loadPayments(${currentPage-1})" class="px-3 py-2 rounded border hover:bg-gray-50">Prev</button>`;
        if (currentPage < totalPages) buttons += `<button onclick="loadPayments(${currentPage+1})" class="px-3 py-2 rounded border hover:bg-gray-50">Next</button>`;
        document.getElementById('pagination-buttons').innerHTML = buttons;
    }

    function updateSummary(summary) {
        document.getElementById('total-collected').textContent = `GH₵ ${parseFloat(summary.total_collected || 0).toFixed(2)}`;
        document.getElementById('total-transactions').textContent = summary.total_transactions || 0;
        document.getElementById('paying-students').textContent = summary.unique_payers || 0;
    }

    // Modal functions
    function showRecordPaymentModal() {
        document.getElementById('payment-modal').classList.remove('hidden');
        document.getElementById('payment-modal').classList.add('flex');
        document.getElementById('payment-date').value = new Date().toISOString().split('T')[0];
        loadStudents();
        loadFeeCategories();
    }

    function hidePaymentModal() {
        document.getElementById('payment-modal').classList.add('hidden');
        document.getElementById('payment-modal').classList.remove('flex');
        document.getElementById('payment-form').reset();
    }

    async function loadStudents() {
        try {
            const response = await fetch('../api/students/list.php?limit=500&status=active');
            const data = await response.json();
            const students = data.data?.students || data.students || [];
            const select = document.getElementById('student-select');
            select.innerHTML = '<option value="">Select Student</option>' + 
                students.map(s => `<option value="${s.id}">${s.full_name || (s.first_name + ' ' + s.last_name)} (${s.admission_number})</option>`).join('');
        } catch (e) { console.error(e); }
    }

    async function loadFeeCategories() {
        const select = document.getElementById('fee-category');
        select.innerHTML = `
            <option value="">Select Fee Category</option>
            <option value="1">Tuition</option>
            <option value="2">PTA Dues</option>
            <option value="3">Feeding</option>
            <option value="4">Examination</option>
            <option value="5">Sports & Culture</option>
        `;
    }

    function viewPayment(id) {
        window.location.href = `payment-view.php?id=${id}`;
    }

    // Form submission
    document.getElementById('payment-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const data = {
            student_id: document.getElementById('student-select').value,
            fee_category_id: document.getElementById('fee-category').value,
            amount: document.getElementById('amount').value,
            payment_method: document.getElementById('payment-method').value,
            payment_date: document.getElementById('payment-date').value,
            remarks: document.getElementById('remarks').value
        };
        
        try {
            const response = await fetch('../api/fees/record-payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            if (result.error) throw new Error(result.error);
            
            alert('Payment recorded successfully!');
            hidePaymentModal();
            loadPayments();
        } catch (error) {
            alert('Error: ' + error.message);
        }
    });

    // Event listeners
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadPayments(1), 500);
    });
    document.getElementById('fee-type-filter').addEventListener('change', () => loadPayments(1));
    document.getElementById('payment-method-filter').addEventListener('change', () => loadPayments(1));

    // Initialize
    document.addEventListener('DOMContentLoaded', () => loadPayments());
</script>
</body>
</html>
