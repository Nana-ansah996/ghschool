<?php
/**
 * Edit Student Page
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
$sql = "SELECT * FROM students WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Location: /ghschool/pages/students.php');
    exit();
}

// Get guardian info
$guardianStmt = $db->prepare("SELECT * FROM guardians WHERE student_id = ? AND is_primary = 1 LIMIT 1");
$guardianStmt->bind_param('i', $studentId);
$guardianStmt->execute();
$guardian = $guardianStmt->get_result()->fetch_assoc();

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
    <title>Edit Student - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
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
            <a href="/ghschool/pages/student-view.php?id=<?php echo $studentId; ?>" class="flex items-center gap-2 text-[#617589] hover:text-primary transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                <span class="text-sm font-medium">Back to Profile</span>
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
                <h1 class="text-3xl font-black">Edit Student</h1>
                <p class="text-[#617589]">Update student information for <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
            </div>

            <!-- Error/Success Messages -->
            <div id="message" class="hidden mb-6 p-4 rounded-lg"></div>

            <form id="student-form" class="space-y-8">
                <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                
                <!-- Student Information -->
                <div class="bg-white dark:bg-[#1a242f] p-6 rounded-xl border border-[#dbe0e6] dark:border-gray-700">
                    <h2 class="text-lg font-bold mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">person</span>
                        Student Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold mb-2">First Name <span class="text-red-500">*</span></label>
                            <input type="text" name="first_name" required value="<?php echo htmlspecialchars($student['first_name']); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" name="last_name" required value="<?php echo htmlspecialchars($student['last_name']); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Other Names</label>
                            <input type="text" name="other_names" value="<?php echo htmlspecialchars($student['other_names'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Date of Birth <span class="text-red-500">*</span></label>
                            <input type="date" name="dob" required value="<?php echo $student['dob']; ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Gender <span class="text-red-500">*</span></label>
                            <select name="gender" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">Select Gender</option>
                                <option value="male" <?php echo $student['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $student['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Class <span class="text-red-500">*</span></label>
                            <select name="class_id" required class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo $student['class_id'] == $class['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($class['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Status</label>
                            <select name="status" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="active" <?php echo $student['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="graduated" <?php echo $student['status'] === 'graduated' ? 'selected' : ''; ?>>Graduated</option>
                                <option value="withdrawn" <?php echo $student['status'] === 'withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Admission Number</label>
                            <input type="text" value="<?php echo htmlspecialchars($student['admission_number']); ?>" readonly class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-gray-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-2">Address</label>
                            <textarea name="address" rows="2" class="w-full px-4 py-3 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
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
                            <label class="block text-sm font-semibold mb-2">Guardian Full Name</label>
                            <input type="text" name="guardian_name" value="<?php echo htmlspecialchars($guardian['full_name'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Relationship</label>
                            <select name="guardian_relationship" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="Parent" <?php echo ($guardian['relationship'] ?? '') === 'Parent' ? 'selected' : ''; ?>>Parent</option>
                                <option value="Father" <?php echo ($guardian['relationship'] ?? '') === 'Father' ? 'selected' : ''; ?>>Father</option>
                                <option value="Mother" <?php echo ($guardian['relationship'] ?? '') === 'Mother' ? 'selected' : ''; ?>>Mother</option>
                                <option value="Guardian" <?php echo ($guardian['relationship'] ?? '') === 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                                <option value="Uncle" <?php echo ($guardian['relationship'] ?? '') === 'Uncle' ? 'selected' : ''; ?>>Uncle</option>
                                <option value="Aunt" <?php echo ($guardian['relationship'] ?? '') === 'Aunt' ? 'selected' : ''; ?>>Aunt</option>
                                <option value="Grandparent" <?php echo ($guardian['relationship'] ?? '') === 'Grandparent' ? 'selected' : ''; ?>>Grandparent</option>
                                <option value="Other" <?php echo ($guardian['relationship'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Phone Number</label>
                            <input type="tel" name="guardian_phone" value="<?php echo htmlspecialchars($guardian['phone'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Alternative Phone</label>
                            <input type="tel" name="guardian_alt_phone" value="<?php echo htmlspecialchars($guardian['alt_phone'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Email Address</label>
                            <input type="email" name="guardian_email" value="<?php echo htmlspecialchars($guardian['email'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Occupation</label>
                            <input type="text" name="guardian_occupation" value="<?php echo htmlspecialchars($guardian['occupation'] ?? ''); ?>" class="w-full h-12 px-4 rounded-lg border border-[#dbe0e6] dark:border-gray-700 bg-white dark:bg-gray-800 focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="/ghschool/pages/student-view.php?id=<?php echo $studentId; ?>" class="px-6 py-3 rounded-lg border border-[#dbe0e6] dark:border-gray-700 font-bold hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" id="submit-btn" class="px-8 py-3 rounded-lg bg-primary text-white font-bold hover:bg-blue-600 transition-colors flex items-center gap-2">
                        <span class="material-symbols-outlined">save</span>
                        <span id="btn-text">Save Changes</span>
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
    btnText.textContent = 'Saving...';
    messageDiv.classList.add('hidden');

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('/ghschool/api/students/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            messageDiv.className = 'mb-6 p-4 rounded-lg bg-green-100 text-green-700 border border-green-200';
            messageDiv.innerHTML = '<strong>Success!</strong> Student information has been updated.';
            messageDiv.classList.remove('hidden');
            
            // Redirect after 1.5 seconds
            setTimeout(() => {
                window.location.href = '/ghschool/pages/student-view.php?id=<?php echo $studentId; ?>';
            }, 1500);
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
        btnText.textContent = 'Save Changes';
    }
});
</script>
</body>
</html>
