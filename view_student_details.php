<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

// Check if student ID is provided in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_students.php');
    exit;
}

$student_id_url = $_GET['id'];
$student = null;
$message = '';
$message_type = '';

try {
    // Fetch student details using the student_id
    $query = "
        SELECT
            s.id,
            s.student_id,
            s.date_of_birth,
            s.admission_date,
            s.status,
            s.parent_name,
            s.parent_phone,
            s.emergency_contact,
            u.name,
            u.email,
            u.phone AS user_phone,
            u.address,
            c.class_name,
            c.section,
            c.grade_level
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.student_id = ?
    ";
    $stmt = $db->prepare($query);
    $stmt->execute([$student_id_url]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        $message = "Student with ID '{$student_id_url}' not found.";
        $message_type = 'danger';
    }

} catch (PDOException $e) {
    $message = 'Database error: ' . $e->getMessage();
    $message_type = 'danger';
}

$page_title = "Student Profile: " . ($student ? htmlspecialchars($student['name']) : 'N/A');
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
                <h1><i class="fas fa-user-graduate"></i> Student Profile</h1>
                <a href="view_students.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Students</a>
            </div>

            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php else: ?>
                    <div class="profile-card">
                        <div class="profile-header">
                            <h2><?php echo htmlspecialchars($student['name']); ?></h2>
                            <p>Student ID: <strong><?php echo htmlspecialchars($student['student_id']); ?></strong></p>
                        </div>
                        <div class="profile-body">
                            <div class="profile-section">
                                <h3>Personal Information</h3>
                                <div class="profile-info-grid">
                                    <div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
                                    <div><strong>Phone:</strong> <?php echo htmlspecialchars($student['user_phone'] ?? 'N/A'); ?></div>
                                    <div><strong>Date of Birth:</strong> <?php echo htmlspecialchars($student['date_of_birth'] ?? 'N/A'); ?></div>
                                    <div><strong>Admission Date:</strong> <?php echo htmlspecialchars($student['admission_date'] ?? 'N/A'); ?></div>
                                    <div><strong>Address:</strong> <?php echo htmlspecialchars($student['address'] ?? 'N/A'); ?></div>
                                    <div><strong>Status:</strong> <span class="status <?php echo strtolower($student['status']); ?>"><?php echo ucfirst($student['status']); ?></span></div>
                                </div>
                            </div>
                            <hr>
                            <div class="profile-section">
                                <h3>School Information</h3>
                                <div class="profile-info-grid">
                                    <div><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section'] . ' (Grade ' . $student['grade_level'] . ')' ?? 'N/A'); ?></div>
                                </div>
                            </div>
                            <hr>
                            <div class="profile-section">
                                <h3>Parent & Emergency Contact</h3>
                                <div class="profile-info-grid">
                                    <div><strong>Parent Name:</strong> <?php echo htmlspecialchars($student['parent_name'] ?? 'N/A'); ?></div>
                                    <div><strong>Parent Phone:</strong> <?php echo htmlspecialchars($student['parent_phone'] ?? 'N/A'); ?></div>
                                    <div><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($student['emergency_contact'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="profile-actions">
                            <a href="edit_student.php?id=<?php echo htmlspecialchars($student['student_id']); ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit Profile</a>
                            <a href="delete_student.php?id=<?php echo htmlspecialchars($student['student_id']); ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this student?');"><i class="fas fa-trash-alt"></i> Delete Student</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>