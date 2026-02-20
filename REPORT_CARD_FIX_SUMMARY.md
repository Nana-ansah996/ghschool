# Report Card Duplication Fix - Summary

## Problem
Subjects and assessment types were appearing twice (duplicated) in the report card display because:
1. The database stores multiple assessment records per subject (one for each assessment type: exam, test, class_work, etc.)
2. The report card API was retrieving ALL assessments without any grouping or filtering
3. The frontend displayed each record as a separate row, causing duplicates

## Solutions Implemented

### 1. Enhanced API Endpoint (`api/assessments/report-card.php`)

The report card API now supports:

#### A. Dynamic Database Structure Detection
- Automatically detects whether the database uses the old structure (class_score, exam_score, total_score) or new structure (assessment_type, score, max_score)
- Handles both structures gracefully

#### B. Assessment Type Filtering
**Query Parameter:** `assessment_type`
- Filter to show only specific assessment types (exam, test, class_work, homework, project)
- Example: `?student_id=1&term_id=1&assessment_type=exam`

#### C. Group by Subject Option
**Query Parameter:** `group_by_subject=true`
- Combines all assessment types for each subject into a single row
- Shows combined score and percentage across all assessment types
- Displays which types were included (e.g., "exam, test")
- Example: `?student_id=1&term_id=1&group_by_subject=true`

#### D. Enhanced Statistics
- Calculates overall percentage correctly
- Includes class rank and total students
- Properly handles both old and new database structures

### 2. Frontend Display Updates

#### Updated Report Display (`pages/reports.php`)
- Now shows the assessment_type column properly
- Handles both score formats (new: score/max_score, old: total_score)
- Displays percentage correctly for all cases
- Falls back gracefully when data is missing

### 3. Test Page (`pages/report-card-test.php`)

Created a comprehensive test interface with:
- Student and term selection
- Assessment type filtering dropdown
- Display mode toggle (show all vs. group by subject)
- Live report card preview
- Statistics display
- Raw JSON viewer for debugging

## Usage Examples

### Example 1: Show All Assessments (Current Behavior)
```
GET /api/assessments/report-card.php?student_id=1&term_id=1
```
Result: Shows every assessment record separately (English exam, English test, Math exam, Math test, etc.)

### Example 2: Show Only Exams
```
GET /api/assessments/report-card.php?student_id=1&term_id=1&assessment_type=exam
```
Result: Shows only exam assessments, no duplicates per subject

### Example 3: Group All Assessments by Subject
```
GET /api/assessments/report-card.php?student_id=1&term_id=1&group_by_subject=true
```
Result: One row per subject with combined scores from all assessment types

### Example 4: Group Only Exams by Subject
```
GET /api/assessments/report-card.php?student_id=1&term_id=1&assessment_type=exam&group_by_subject=true
```
Result: One row per subject showing only exam scores

## Testing

1. **Access the test page:**
   Navigate to: `http://localhost/ghschool/pages/report-card-test.php`

2. **Test scenarios:**
   - Select a student and term
   - Try "All Types" to see the original duplicate issue
   - Try "Exams Only" to filter
   - Try "Group by Subject" to combine all types
   - Check the raw JSON to see the data structure

3. **Verify:**
   - No duplicate subjects appear when filtering or grouping
   - assessment_type column shows the correct type
   - Scores and percentages calculate correctly
   - Class rank is displayed

## Recommended Solution

For your use case (showing report cards), we recommend:

**Option 1:** Filter to show only final exams
```javascript
const params = new URLSearchParams({
    student_id: studentId,
    term_id: termId,
    assessment_type: 'exam'
});
```

**Option 2:** Group all assessments by subject
```javascript
const params = new URLSearchParams({
    student_id: studentId,
    term_id: termId,
    group_by_subject: 'true'
});
```

## Files Modified

1. `api/assessments/report-card.php` - Enhanced with filtering and grouping
2. `pages/reports.php` - Updated display to handle assessment types
3. `pages/report-card-test.php` - NEW: Test interface
4. `api/diagnose-duplicates.php` - NEW: Diagnostic tool

## Database Compatibility

The solution works with both database structures:
- **Old structure:** term_id (INT), class_score, exam_score, total_score, grade
- **New structure:** term (VARCHAR), assessment_type, score, max_score

## Next Steps

1. Test the report card with your actual data using the test page
2. Choose which display mode works best for your needs
3. Update any frontend code that calls the report-card API to include the appropriate parameters
4. Consider adding UI controls in the main application to let users choose between display modes
