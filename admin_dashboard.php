<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check admin authentication
$auth->requireRole('admin');

// Get dashboard statistics
$stats = [];

// Total students
$query = "SELECT COUNT(*) FROM students WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['students'] = $stmt->fetchColumn();

// Total teachers
$query = "SELECT COUNT(*) FROM teachers WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['teachers'] = $stmt->fetchColumn();

// Total classes
$query = "SELECT COUNT(*) FROM classes WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['classes'] = $stmt->fetchColumn();

// Total announcements
$query = "SELECT COUNT(*) FROM announcements WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['announcements'] = $stmt->fetchColumn();

// Recent students
$query = "SELECT s.*, u.name, u.email FROM students s 
          JOIN users u ON s.user_id = u.id 
          WHERE s.status = 'active' 
          ORDER BY s.id DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent announcements
$query = "SELECT a.*, u.name as created_by_name FROM announcements a
          JOIN users u ON a.created_by = u.id
          WHERE a.status = 'active'
          ORDER BY a.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Admin Dashboard";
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
        <?php renderSidebar('admin'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</p>
            </div>
            
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="card-number"><?php echo $stats['students']; ?></div>
                    <div class="card-title">Total Students</div>
                </div>
                
                <div class="dashboard-card success">
                    <div class="card-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="card-number"><?php echo $stats['teachers']; ?></div>
                    <div class="card-title">Total Teachers</div>
                </div>
                
                <div class="dashboard-card warning">
                    <div class="card-icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="card-number"><?php echo $stats['classes']; ?></div>
                    <div class="card-title">Total Classes</div>
                </div>
                
                <div class="dashboard-card danger">
                    <div class="card-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div class="card-number"><?php echo $stats['announcements']; ?></div>
                    <div class="card-title">Announcements</div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Recent Students -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-user-graduate"></i> Recent Students</h3>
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
                            <?php foreach ($recent_students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['grade_level']); ?></td>
                                <td><span class="status active"><?php echo ucfirst($student['status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_students)): ?>
                            <tr>
                                <td colspan="4" class="text-center">No students found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Announcements -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-bullhorn"></i> Recent Announcements</h3>
                        <a href="manage_announcements.php" class="btn btn-primary btn-sm">View All</a>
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
                            <?php foreach ($recent_announcements as $announcement): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($announcement['title']); ?></td>
                                <td><span class="status <?php echo $announcement['type']; ?>"><?php echo ucfirst($announcement['type']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_announcements)): ?>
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
                    <h3><i class="fas fa-chart-line"></i> Quick Actions</h3>
                </div>
                <div style="padding: 2rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <a href="add_student.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add Student
                    </a>
                    <a href="add_teacher.php" class="btn btn-success">
                        <i class="fas fa-user-tie"></i> Add Teacher
                    </a>
                    <a href="manage_classes.php" class="btn btn-warning">
                        <i class="fas fa-school"></i> Manage Classes
                    </a>
                    <a href="manage_announcements.php" class="btn btn-info">
                        <i class="fas fa-bullhorn"></i> Create Announcement
                    </a>
                    <a href="student_attendance.php" class="btn btn-secondary">
                        <i class="fas fa-calendar-check"></i> Take Attendance
                    </a>
                    <a href="reports.php" class="btn btn-dark">
                        <i class="fas fa-chart-bar"></i> View Reports
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>