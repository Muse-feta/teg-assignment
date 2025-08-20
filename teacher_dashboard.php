<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check teacher authentication
$auth->requireRole('teacher');

// Get the current teacher's user ID
$teacher_user_id = $_SESSION['user_id'];

// Get the teacher's ID from the teachers table
$query = "SELECT id FROM teachers WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$teacher_user_id]);
$teacher_id = $stmt->fetchColumn();

// Initialize arrays for dashboard data
$stats = [];
$assigned_classes = [];
$assigned_subjects = [];
$recent_announcements = [];
$teacher_students = [];

// Get the teacher's assigned classes and their total number of students
$query = "SELECT c.id, c.class_name, c.grade_level, COUNT(s.id) AS student_count
          FROM classes c
          JOIN subjects sub ON c.id = sub.class_id
          JOIN teachers t ON sub.teacher_id = t.id
          LEFT JOIN students s ON s.class_id = c.id
          WHERE t.id = ?
          GROUP BY c.id, c.class_name, c.grade_level";
$stmt = $db->prepare($query);
$stmt->execute([$teacher_id]);
$assigned_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get the count of total students for this teacher across all their classes
$stats['students'] = array_sum(array_column($assigned_classes, 'student_count'));

// Get the number of assigned subjects
$stats['subjects'] = count($assigned_classes);

// Get a list of subjects assigned to the teacher
$query = "SELECT sub.subject_name, c.class_name
          FROM subjects sub
          JOIN classes c ON sub.class_id = c.id
          WHERE sub.teacher_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$teacher_id]);
$assigned_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent announcements
$query = "SELECT title, type, created_at FROM announcements
          ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get the students associated with this teacher's classes
$class_ids = array_column($assigned_classes, 'id');
if (!empty($class_ids)) {
    $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
    $query = "SELECT s.*, u.name AS student_name, c.class_name
              FROM students s
              JOIN users u ON s.user_id = u.id
              JOIN classes c ON s.class_id = c.id
              WHERE s.class_id IN ($placeholders)
              ORDER BY s.id DESC LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute($class_ids);
    $teacher_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "Teacher Dashboard";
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
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-tachometer-alt"></i> Teacher Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>! 👋</p>
            </div>
            
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="card-number"><?php echo $stats['students'] ?? 0; ?></div>
                    <div class="card-title">My Students</div>
                </div>
                
                <div class="dashboard-card success">
                    <div class="card-icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="card-number"><?php echo count($assigned_classes); ?></div>
                    <div class="card-title">Assigned Classes</div>
                </div>
                
                <div class="dashboard-card warning">
                    <div class="card-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="card-number"><?php echo count($assigned_subjects); ?></div>
                    <div class="card-title">Assigned Subjects</div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-user-graduate"></i> My Students</h3>
                        <a href="view_students.php" class="btn btn-primary btn-sm">View All</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($teacher_students)): ?>
                                <?php foreach ($teacher_students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                    <td><span class="status active"><?php echo ucfirst($student['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No students assigned to your classes.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-bullhorn"></i> Recent Announcements</h3>
                        <a href="view_announcements.php" class="btn btn-primary btn-sm">View All</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_announcements)): ?>
                                <?php foreach ($recent_announcements as $announcement): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($announcement['title']); ?></td>
                                    <td><span class="status <?php echo strtolower($announcement['type']); ?>"><?php echo ucfirst($announcement['type']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center">No announcements found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="table-container" style="margin-top: 2rem;">
                <div class="table-header">
                    <h3><i class="fas fa-tools"></i> Quick Actions</h3>
                </div>
                <div style="padding: 2rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <a href="student_attendance.php" class="btn btn-primary">
                        <i class="fas fa-calendar-check"></i> Take Attendance
                    </a>
                    <a href="manage_marks.php" class="btn btn-success">
                        <i class="fas fa-marker"></i> Manage Marks
                    </a>
                    <a href="manage_assignments.php" class="btn btn-warning">
                        <i class="fas fa-tasks"></i> Assignments
                    </a>
                    <a href="reports.php" class="btn btn-info">
                        <i class="fas fa-chart-bar"></i> View Reports
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>