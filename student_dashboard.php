<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only students can access this page
$auth->requireRole('student');

// Get the student's user ID from the session
$user_id = $_SESSION['user_id'];

// Get student's personal information and class teacher details
$query_student_info = "SELECT 
    u.name, 
    u.email, 
    s.student_id, 
    s.date_of_birth,
    s.admission_date,
    s.grade_level,
    c.class_name,
    c.section,
    teacher_user.name AS teacher_name
FROM students s
LEFT JOIN users u ON s.user_id = u.id
LEFT JOIN classes c ON s.class_id = c.id
LEFT JOIN teachers t ON c.class_teacher_id = t.id
LEFT JOIN users AS teacher_user ON t.user_id = teacher_user.id
WHERE s.user_id = ? AND s.status = 'active'";

$stmt_student_info = $db->prepare($query_student_info);
$stmt_student_info->execute([$user_id]);
$student_info = $stmt_student_info->fetch(PDO::FETCH_ASSOC);

// Fetch recent announcements for students
$query_announcements = "SELECT title, content, created_at, type FROM announcements
WHERE target_audience = 'students' OR target_audience = 'all'
ORDER BY created_at DESC LIMIT 5";
$stmt_announcements = $db->prepare($query_announcements);
$stmt_announcements->execute();
$announcements = $stmt_announcements->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Student Dashboard";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Omega School</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('student'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-graduate"></i> Student Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($student_info['name'] ?? 'Student'); ?>!</p>
            </div>
            
            <div class="container-fluid">
                <div class="dashboard-section">
                    <h2><i class="fas fa-info-circle"></i> My Information</h2>
                    <div class="info-card">
                        <div class="info-item">
                            <strong>Student ID:</strong> <?php echo htmlspecialchars($student_info['student_id'] ?? 'N/A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <?php echo htmlspecialchars($student_info['email'] ?? 'N/A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Date of Birth:</strong> <?php echo htmlspecialchars($student_info['date_of_birth'] ?? 'N/A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Admission Date:</strong> <?php echo htmlspecialchars($student_info['admission_date'] ?? 'N/A'); ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-section">
                    <h2><i class="fas fa-school"></i> My Class</h2>
                    <div class="info-card">
                        <div class="info-item">
                            <strong>Grade Level:</strong> <?php echo htmlspecialchars($student_info['grade_level'] ?? 'N/A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Class:</strong> <?php echo htmlspecialchars($student_info['class_name'] . ' - ' . $student_info['section'] ?? 'N/A'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Class Teacher:</strong> <?php echo htmlspecialchars($student_info['teacher_name'] ?? 'Not Assigned'); ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-section">
                    <h2><i class="fas fa-bullhorn"></i> Recent Announcements</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Content</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($announcements)): ?>
                                    <?php foreach ($announcements as $announcement): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($announcement['title']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($announcement['content'], 0, 100)) . '...'; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center">No announcements for you at this time.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>