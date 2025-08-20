<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Restrict access to students only
$auth->requireRole('student');

$current_user_id = $_SESSION['user_id'];
$student_id = null;

// Fetch the student's ID from the users table
$query = "SELECT id FROM students WHERE user_id = ? LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    echo "<h1>Student profile not found.</h1>";
    exit;
}

$student_id = $student['id'];

// Fetch all grades for the student
$grades_query = "SELECT g.exam_type, g.grade, g.max_marks, g.exam_date, g.remarks,
                         s.subject_name
                 FROM grades g
                 JOIN subjects s ON g.subject_id = s.id
                 WHERE g.student_id = ?
                 ORDER BY g.exam_date DESC, s.subject_name ASC";

$stmt_grades = $db->prepare($grades_query);
$stmt_grades->execute([$student_id]);
$grades = $stmt_grades->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Results";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Omega School</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .results-table th, .results-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .results-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: 600;
        }
        .results-table tr:hover {
            background-color: #f9f9f9;
        }
        .pass { color: #28a745; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('student'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-poll"></i> My Results</h1>
            </div>
            
            <div class="container-fluid">
                <?php if (empty($grades)): ?>
                    <p class="text-center">No results have been recorded for you yet.</p>
                <?php else: ?>
                    <table class="results-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Exam Type</th>
                                <th>Grade</th>
                                <th>Max Marks</th>
                                <th>Date</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                                <?php
                                    $percentage = ($grade['grade'] / $grade['max_marks']) * 100;
                                    $grade_class = ($percentage >= 50) ? 'pass' : 'fail';
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['exam_type']); ?></td>
                                    <td class="<?php echo $grade_class; ?>">
                                        <?php echo htmlspecialchars($grade['grade']); ?> / <?php echo htmlspecialchars($grade['max_marks']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($grade['max_marks']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['exam_date']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['remarks']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>
<a href="https://www.youtube.com/watch?v=_2cl-ButCvA">Student Result Management System in PHP MySQL Source Code</a> is a video that shows a student result management system that uses PHP and MySQL, which can be helpful for understanding the logic behind a results page.
http://googleusercontent.com/youtube_content/3