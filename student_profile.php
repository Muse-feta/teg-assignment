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

// Fetch the student's profile data
$query = "SELECT u.name, u.email, u.phone, u.address,
                 s.id AS student_id, s.student_id AS student_unique_id, s.grade_level, s.parent_name, s.parent_phone, s.emergency_contact, s.date_of_birth, s.admission_date,
                 c.class_name, c.section, c.academic_year
          FROM users u
          JOIN students s ON u.id = s.user_id
          JOIN classes c ON s.class_id = c.id
          WHERE u.id = ?
          LIMIT 1";

$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// If the student profile doesn't exist, handle the error
if (!$student) {
    echo "<h1>Student profile not found.</h1>";
    exit;
}

$page_title = "My Profile";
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
        .profile-card {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 2rem auto;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
        }
        .profile-header h1 {
            margin-top: 0;
            font-size: 2.5rem;
        }
        .profile-info {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1.5rem;
            align-items: center;
            margin-bottom: 1rem;
        }
        .profile-info strong {
            color: #333;
        }
        .profile-info p {
            margin: 0;
        }
        .profile-info .label {
            font-weight: 600;
        }
        .btn-edit {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: block;
            text-align: center;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('student'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-user"></i> My Profile</h1>
            </div>
            
            <div class="container-fluid">
                <div class="profile-card">
                    <div class="profile-header">
                        <h1><?php echo htmlspecialchars($student['name']); ?></h1>
                        <p class="text-muted">Student - <?php echo htmlspecialchars($student['student_unique_id']); ?></p>
                    </div>

                    <div class="profile-body">
                        <div class="profile-info">
                            <div class="label">Class:</div>
                            <p><?php echo htmlspecialchars($student['class_name'] . ' ' . $student['section'] . ' (' . $student['academic_year'] . ')'); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Date of Birth:</div>
                            <p><?php echo htmlspecialchars($student['date_of_birth']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Admission Date:</div>
                            <p><?php echo htmlspecialchars($student['admission_date']); ?></p>
                        </div>
                        <hr>
                        <div class="profile-info">
                            <div class="label">Email:</div>
                            <p><?php echo htmlspecialchars($student['email']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Phone:</div>
                            <p><?php echo htmlspecialchars($student['phone']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Address:</div>
                            <p><?php echo htmlspecialchars($student['address']); ?></p>
                        </div>
                        <hr>
                        <h4>Parent/Guardian Information</h4>
                        <div class="profile-info">
                            <div class="label">Parent Name:</div>
                            <p><?php echo htmlspecialchars($student['parent_name']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Parent Phone:</div>
                            <p><?php echo htmlspecialchars($student['parent_phone']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Emergency Contact:</div>
                            <p><?php echo htmlspecialchars($student['emergency_contact']); ?></p>
                        </div>
                    </div>
                    <a href="edit_student_profile.php" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>