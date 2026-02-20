<?php
/**
 * Add New Student Page
 * School Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// Get classes for dropdown
$classesResult = $db->query("SELECT id, name FROM classes ORDER BY id");
$classes = [];
while ($row = $classesResult->fetch_assoc()) {
    $classes[] = $row;
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Register New Student - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { "primary": "#137fec", "background-light": "#f6f7f8", "background-dark": "#101922" },
                    fontFamily: { "display": ["Lexend", "sans-serif"] }
                },
            },
        }
    </script>
    <style>
        body { font-family: 'Lexend', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark font-display text-[#111418] dark:text-white">
<div class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class="flex items-center justify-between border-b border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-background-dark px-10 py-3 sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <a href="/ghschool/pages/students.php" class="flex items-center gap-2 text-[#617589] hover:text-primary transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                <span class="text-sm font-medium">Back to Students</span>
            </a>
        </div>
        <div class="flex items-center gap-2">
            <div class="w-10 h-10 rounded-full border-2 border-primary bg-primary/10 flex items-center justify-center">
                <span class="material-symbols-outlined text-primary">person</span>
            </div>
            <span class="text-sm font-medium"><?php echo htmlspecialchars($user['full_name']); ?></span>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col items-center py-8">
        <div class="w-full max-w-[800px] px-6">
            <div class="flex flex-col gap-2 mb-8">
                <h1 class="text-3xl font-black">Register New Student</h1>
                <p class="text-[#617589]">Fill in the student's details to complete the admission process.</p>
            </div>

            <!-- Error/Success Messages -->
            <div id="message" class="hidden mb-6 p-4 rounded-lg"></div>

            <form id="student-form" class="space-y-8">
                <!-- Student Information -->
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700">
                    <h2 class="text-lg font-bold mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">person</span>
                        Student Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold mb-2">First Name <span class="text-red-500">*</span></label>
                            <input type="text" name="first_name" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter first name">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" name="last_name" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter last name">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Other Names</label>
                            <input type="text" name="other_names" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter other names">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Date of Birth <span class="text-red-500">*</span></label>
                            <input type="date" name="dob" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Gender <span class="text-red-500">*</span></label>
                            <select name="gender" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">Select Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Class <span class="text-red-500">*</span></label>
                            <select name="class_id" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-2">Address</label>
                            <textarea name="address" rows="2" class="w-full px-4 py-3 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter residential address"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Guardian Information -->
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700">
                    <h2 class="text-lg font-bold mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">family_restroom</span>
                        Guardian Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Guardian Full Name <span class="text-red-500">*</span></label>
                            <input type="text" name="guardian_name" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter guardian name">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Relationship</label>
                            <select name="guardian_relationship" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="Parent">Parent</option>
                                <option value="Father">Father</option>
                                <option value="Mother">Mother</option>
                                <option value="Guardian">Guardian</option>
                                <option value="Uncle">Uncle</option>
                                <option value="Aunt">Aunt</option>
                                <option value="Grandparent">Grandparent</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Phone Number <span class="text-red-500">*</span></label>
                            <input type="tel" name="guardian_phone" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="e.g., 024 123 4567">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Alternative Phone</label>
                            <input type="tel" name="guardian_alt_phone" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="e.g., 050 987 6543">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Email Address</label>
                            <input type="email" name="guardian_email" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="guardian@email.com">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Occupation</label>
                            <input type="text" name="guardian_occupation" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter occupation">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-2">Guardian Address</label>
                            <textarea name="guardian_address" rows="2" class="w-full px-4 py-3 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Enter guardian's address (if different from student)"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="/ghschool/pages/students.php" class="px-6 py-3 rounded-lg border border-[#dbe0e6] dark:border-gray-700 font-bold hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" id="submit-btn" class="px-8 py-3 rounded-lg bg-primary text-white font-bold hover:bg-blue-600 transition-colors flex items-center gap-2">
                        <span class="material-symbols-outlined">person_add</span>
                        <span id="btn-text">Register Student</span>
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
document.getElementById('student-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submit-btn');
    const btnText = document.getElementById('btn-text');
    const messageDiv = document.getElementById('message');
    
    submitBtn.disabled = true;
    btnText.textContent = 'Registering...';
    messageDiv.classList.add('hidden');

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('/ghschool/api/students/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            messageDiv.className = 'mb-6 p-4 rounded-lg bg-green-100 text-green-700 border border-green-200';
            messageDiv.innerHTML = `<strong>Success!</strong> Student registered with admission number: <strong>${result.data.admission_number}</strong>`;
            messageDiv.classList.remove('hidden');
            
            // Reset form
            this.reset();
            
            // Redirect after 2 seconds
            setTimeout(() => {
                window.location.href = '/ghschool/pages/student-view.php?id=' + result.data.student_id;
            }, 2000);
        } else {
            messageDiv.className = 'mb-6 p-4 rounded-lg bg-red-100 text-red-700 border border-red-200';
            messageDiv.innerHTML = `<strong>Error:</strong> ${result.message}`;
            messageDiv.classList.remove('hidden');
        }
    } catch (error) {
        messageDiv.className = 'mb-6 p-4 rounded-lg bg-red-100 text-red-700 border border-red-200';
        messageDiv.innerHTML = '<strong>Error:</strong> An unexpected error occurred. Please try again.';
        messageDiv.classList.remove('hidden');
    } finally {
        submitBtn.disabled = false;
        btnText.textContent = 'Register Student';
    }
});
</script>
</body>
</html>
