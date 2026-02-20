<?php
/**
 * Report Card Test Page
 * Test the enhanced report card functionality
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// Get available students and terms for testing
$students = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, admission_number FROM students WHERE status = 'active' ORDER BY first_name LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$terms = $db->query("SELECT t.id, t.name, ay.name as year FROM terms t LEFT JOIN academic_years ay ON t.academic_year_id = ay.id ORDER BY t.id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Report Card Test - GH School</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: { extend: { colors: { "primary": "#137fec" }, fontFamily: { "display": ["Lexend", "sans-serif"] } } },
        }
    </script>
    <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-gray-50 font-display text-[#111418]">
<div class="min-h-screen">
    <header class="bg-white border-b border-gray-200 px-8 py-4">
        <h1 class="text-2xl font-black">Report Card Testing</h1>
        <p class="text-sm text-gray-600">Test the enhanced report card features</p>
    </header>

    <main class="max-w-7xl mx-auto px-8 py-8">
        <!-- Controls -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
            <h2 class="text-lg font-bold mb-4">Report Card Options</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Student</label>
                    <select id="student-select" class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                        <option value="">Select student...</option>
                        <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name']); ?> (<?php echo $student['admission_number']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Term</label>
                    <select id="term-select" class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                        <option value="">Select term...</option>
                        <?php foreach ($terms as $term): ?>
                        <option value="<?php echo $term['id']; ?>"><?php echo htmlspecialchars($term['name'] . ' - ' . ($term['year'] ?? 'N/A')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Assessment Type Filter</label>
                    <select id="type-select" class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                        <option value="">All Types</option>
                        <option value="exam">Exams Only</option>
                        <option value="test">Tests Only</option>
                        <option value="class_work">Class Work Only</option>
                        <option value="homework">Homework Only</option>
                        <option value="project">Projects Only</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Display Mode</label>
                    <select id="group-select" class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                        <option value="false">Show All Assessments</option>
                        <option value="true">Group by Subject</option>
                    </select>
                </div>
            </div>
            
            <div class="flex gap-3">
                <button onclick="generateReportCard()" class="px-6 py-3 bg-primary text-white rounded-lg font-bold hover:brightness-110 transition-all">
                    Generate Report Card
                </button>
                <button onclick="clearReport()" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-bold hover:bg-gray-300 transition-all">
                    Clear
                </button>
            </div>
        </div>

        <!-- Results -->
        <div id="results" class="hidden">
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-black">Report Card</h2>
                    <span id="filters-info" class="text-sm text-gray-600"></span>
                </div>
                
                <!-- Student Info -->
                <div id="student-info" class="mb-6 p-4 bg-blue-50 rounded-lg"></div>
                
                <!-- Statistics -->
                <div id="statistics" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"></div>
                
                <!-- Assessment Table -->
                <div id="assessment-table" class="overflow-x-auto"></div>
                
                <!-- Raw JSON (for debugging) -->
                <details class="mt-6">
                    <summary class="cursor-pointer text-sm font-bold text-gray-600">Show Raw JSON Response</summary>
                    <pre id="raw-json" class="mt-2 p-4 bg-gray-100 rounded text-xs overflow-auto max-h-96"></pre>
                </details>
            </div>
        </div>
        
        <div id="error" class="hidden bg-red-50 border border-red-200 rounded-xl p-6 text-red-700"></div>
    </main>
</div>

<script>
async function generateReportCard() {
    const studentId = document.getElementById('student-select').value;
    const termId = document.getElementById('term-select').value;
    const assessmentType = document.getElementById('type-select').value;
    const groupBySubject = document.getElementById('group-select').value;
    
    if (!studentId || !termId) {
        alert('Please select both a student and a term');
        return;
    }
    
    try {
        const params = new URLSearchParams({
            student_id: studentId,
            term_id: termId,
            group_by_subject: groupBySubject
        });
        
        if (assessmentType) {
            params.append('assessment_type', assessmentType);
        }
        
        const response = await fetch(`../api/assessments/report-card.php?${params}`);
        if (!response.ok) {
            const errorData = await response.json();
            throw new Error(errorData.error || 'Failed to generate report card');
        }
        
        const data = await response.json();
        displayReportCard(data);
        
    } catch (error) {
        document.getElementById('results').classList.add('hidden');
        document.getElementById('error').classList.remove('hidden');
        document.getElementById('error').textContent = 'Error: ' + error.message;
    }
}

function displayReportCard(data) {
    document.getElementById('error').classList.add('hidden');
    document.getElementById('results').classList.remove('hidden');
    document.getElementById('raw-json').textContent = JSON.stringify(data, null, 2);
    
    // Display filters info
    let filterInfo = 'Showing: ';
    if (data.filters?.assessment_type_filter) {
        filterInfo += data.filters.assessment_type_filter + ' assessments only';
    } else {
        filterInfo += 'all assessment types';
    }
    if (data.filters?.group_by_subject) {
        filterInfo += ' (grouped by subject)';
    }
    document.getElementById('filters-info').textContent = filterInfo;
    
    // Student Info
    const student = data.student;
    document.getElementById('student-info').innerHTML = `
        <h3 class="text-lg font-bold">${student.first_name} ${student.last_name}</h3>
        <p class="text-sm text-gray-600">Admission #: ${student.admission_number} | Class: ${student.class_name || 'N/A'}</p>
        <p class="text-sm text-gray-600">Term: ${data.term.name} (${data.term.academic_year})</p>
    `;
    
    // Statistics
    const stats = data.statistics;
    document.getElementById('statistics').innerHTML = `
        <div class="p-4 bg-blue-50 rounded-lg">
            <p class="text-xs font-bold text-gray-600">Overall %</p>
            <p class="text-2xl font-bold">${stats.average_percentage}%</p>
        </div>
        <div class="p-4 bg-green-50 rounded-lg">
            <p class="text-xs font-bold text-gray-600">Class Rank</p>
            <p class="text-2xl font-bold">${stats.class_rank}/${stats.total_in_class}</p>
        </div>
        <div class="p-4 bg-purple-50 rounded-lg">
            <p class="text-xs font-bold text-gray-600">Subjects</p>
            <p class="text-2xl font-bold">${stats.total_subjects}</p>
        </div>
        <div class="p-4 bg-yellow-50 rounded-lg">
            <p class="text-xs font-bold text-gray-600">Grade</p>
            <p class="text-2xl font-bold">${stats.overall_grade}</p>
        </div>
    `;
    
    // Assessment Table
    let tableHtml = `
        <h3 class="font-bold mb-2">Subject Scores</h3>
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="border-b-2 border-gray-300">
                    <th class="text-left py-2 px-2">Subject</th>
                    <th class="text-center py-2 px-2">Type</th>
                    <th class="text-right py-2 px-2">Score</th>
                    <th class="text-right py-2 px-2">Percentage</th>
                    <th class="text-center py-2 px-2">Grade</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    data.assessments.forEach(assessment => {
        const score = assessment.score || assessment.total_score || 0;
        const maxScore = assessment.max_score || 100;
        const percentage = assessment.percentage || ((score / maxScore) * 100).toFixed(1);
        const type = assessment.assessment_type || 'N/A';
        
        tableHtml += `
            <tr class="border-b border-gray-200 hover:bg-gray-50">
                <td class="py-2 px-2">${assessment.subject_name}</td>
                <td class="text-center py-2 px-2">${type}</td>
                <td class="text-right py-2 px-2">${score}/${maxScore}</td>
                <td class="text-right py-2 px-2">${percentage}%</td>
                <td class="text-center py-2 px-2"><span class="px-2 py-1 rounded bg-primary/10 text-primary font-bold">${assessment.grade}</span></td>
            </tr>
        `;
    });
    
    tableHtml += '</tbody></table>';
    document.getElementById('assessment-table').innerHTML = tableHtml;
}

function clearReport() {
    document.getElementById('results').classList.add('hidden');
    document.getElementById('error').classList.add('hidden');
    document.getElementById('student-select').value = '';
    document.getElementById('term-select').value = '';
    document.getElementById('type-select').value = '';
    document.getElementById('group-select').value = 'false';
}
</script>
</body>
</html>
