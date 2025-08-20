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
$class_id = null;

// Fetch the student's details, including their class_id
$query = "SELECT s.id, s.class_id, c.class_name, c.section, c.academic_year
          FROM students s
          JOIN classes c ON s.class_id = c.id
          WHERE s.user_id = ? AND s.status = 'active'
          LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$student_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student_info) {
    echo "<h1>Student information not found.</h1>";
    exit;
}

$student_id = $student_info['id'];
$class_id = $student_info['class_id'];

// Fetch all subjects for the student's class
$subjects_query = "SELECT s.subject_name, s.subject_code, s.description,
                          u.name AS teacher_name
                   FROM subjects s
                   JOIN teachers t ON s.teacher_id = t.id
                   JOIN users u ON t.user_id = u.id
                   WHERE s.class_id = ?
                   ORDER BY s.subject_name";
$stmt_subjects = $db->prepare($subjects_query);
$stmt_subjects->execute([$class_id]);
$subjects = $stmt_subjects->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Classes & Subjects";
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
        .class-info-card {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        .class-info-card h2 {
            margin-top: 0;
            font-size: 2rem;
            color: #007bff;
        }
        .class-info-card p {
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        .subject-list {
            display: grid;
            gap: 1.5rem;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        }
        .subject-card {
            background-color: #fff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .subject-card:hover {
            transform: translateY(-5px);
        }
        .subject-card h3 {
            margin-top: 0;
            color: #333;
            font-size: 1.4rem;
        }
        .subject-card p {
            font-size: 0.9rem;
            color: #666;
        }
        .subject-card .teacher-name {
            font-weight: bold;
            color: #0056b3;
        }
        .subject-card .subject-code {
            display: inline-block;
            background-color: #e9ecef;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            color: #495057;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('student'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-book-open"></i> My Classes & Subjects</h1>
            </div>
            
            <div class="container-fluid">
                <div class="class-info-card">
                    <h2><?php echo htmlspecialchars($student_info['class_name'] . ' ' . $student_info['section']); ?></h2>
                    <p><strong>Academic Year:</strong> <?php echo htmlspecialchars($student_info['academic_year']); ?></p>
                </div>

                <div class="subject-list">
                    <?php if (!empty($subjects)): ?>
                        <?php foreach ($subjects as $subject): ?>
                            <div class="subject-card">
                                <h3><?php echo htmlspecialchars($subject['subject_name']); ?></h3>
                                <span class="subject-code"><?php echo htmlspecialchars($subject['subject_code']); ?></span>
                                <p><strong>Teacher:</strong> <span class="teacher-name"><?php echo htmlspecialchars($subject['teacher_name']); ?></span></p>
                                <p><?php echo htmlspecialchars($subject['description']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center">No subjects found for your class.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>