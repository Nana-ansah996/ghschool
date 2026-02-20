<?php
/**
 * Class and Subject Management Page
 * School Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// Get classes with student counts
$classesResult = $db->query("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 'active') as student_count FROM classes c ORDER BY c.id");
$classes = $classesResult->fetch_all(MYSQLI_ASSOC);

// Get subjects
$subjectsResult = $db->query("SELECT * FROM subjects ORDER BY name");
$subjects = $subjectsResult->fetch_all(MYSQLI_ASSOC);

$totalStudents = array_sum(array_column($classes, 'student_count'));
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Classes & Subjects - School Management System</title>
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
            <div class="size-8 text-primary">
                <span class="material-symbols-outlined text-3xl">school</span>
            </div>
            <h2 class="text-lg font-bold">Bright Path Academy</h2>
        </div>
        <nav class="flex items-center gap-9">
            <a class="text-sm font-medium hover:text-primary" href="/ghschool/pages/dashboard.php">Dashboard</a>
            <a class="text-sm font-medium hover:text-primary" href="/ghschool/pages/students.php">Students</a>
            <a class="text-sm font-medium hover:text-primary" href="/ghschool/pages/teachers.php">Teachers</a>
            <a class="text-primary text-sm font-bold border-b-2 border-primary pb-1" href="/ghschool/pages/classes.php">Classes</a>
        </nav>
        <div class="flex items-center gap-4">
            <a href="/ghschool/api/auth/logout.php" class="flex size-10 items-center justify-center rounded-lg bg-[#f0f2f4] hover:bg-red-100 hover:text-red-600">
                <span class="material-symbols-outlined">logout</span>
            </a>
            <span class="text-sm font-medium"><?php echo htmlspecialchars($user['full_name']); ?></span>
        </div>
    </header>

    <main class="flex-1 py-8">
        <div class="max-w-[1200px] mx-auto px-6">
            <!-- Page Header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-4xl font-black mb-2">Classes & Subjects</h1>
                    <p class="text-[#617589]">Manage school classes and subjects offered.</p>
                </div>
                <div class="flex gap-3 text-sm">
                    <span class="px-4 py-2 bg-primary/10 text-primary rounded-lg font-bold"><?php echo count($classes); ?> Classes</span>
                    <span class="px-4 py-2 bg-green-100 text-green-700 rounded-lg font-bold"><?php echo count($subjects); ?> Subjects</span>
                    <span class="px-4 py-2 bg-blue-100 text-blue-700 rounded-lg font-bold"><?php echo $totalStudents; ?> Students</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Classes Section -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">class</span>
                            Classes
                        </h2>
                    </div>
                    <div class="bg-white rounded-xl border border-[#dbe0e6] overflow-hidden">
                        <div class="divide-y divide-[#f0f2f4]">
                            <?php foreach ($classes as $class): ?>
                            <div class="p-4 flex items-center justify-between hover:bg-blue-50/30 transition-colors">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-sm">
                                        <?php echo substr($class['name'], 0, 2); ?>
                                    </div>
                                    <div>
                                        <p class="font-bold"><?php echo htmlspecialchars($class['name']); ?></p>
                                        <p class="text-xs text-[#617589]"><?php echo htmlspecialchars($class['description'] ?? ''); ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="text-right">
                                        <p class="font-bold text-lg"><?php echo $class['student_count']; ?></p>
                                        <p class="text-xs text-[#617589]">of <?php echo $class['capacity']; ?> capacity</p>
                                    </div>
                                    <div class="w-20 h-2 bg-gray-200 rounded-full overflow-hidden">
                                        <div class="h-full bg-primary rounded-full" style="width: <?php echo min(100, ($class['student_count'] / $class['capacity']) * 100); ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Subjects Section -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">menu_book</span>
                            Subjects
                        </h2>
                    </div>
                    <div class="bg-white rounded-xl border border-[#dbe0e6] overflow-hidden">
                        <div class="divide-y divide-[#f0f2f4]">
                            <?php foreach ($subjects as $subject): ?>
                            <div class="p-4 flex items-center justify-between hover:bg-blue-50/30 transition-colors">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-lg bg-green-100 text-green-600 flex items-center justify-center font-bold text-xs">
                                        <?php echo htmlspecialchars($subject['code'] ?? substr($subject['name'], 0, 3)); ?>
                                    </div>
                                    <div>
                                        <p class="font-bold"><?php echo htmlspecialchars($subject['name']); ?></p>
                                        <p class="text-xs text-[#617589]"><?php echo htmlspecialchars($subject['description'] ?? ''); ?></p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 bg-[#f0f2f4] rounded-full text-xs font-bold"><?php echo htmlspecialchars($subject['code']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
