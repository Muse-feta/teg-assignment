<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Restrict access to teachers only
$auth->requireRole('teacher');

$current_user_id = $_SESSION['user_id'];
$teacher_id = null;

// Fetch the teacher's profile data
$query = "SELECT u.name, u.email, u.phone, t.id AS teacher_id, t.qualification, t.experience_years, t.hire_date
          FROM users u
          JOIN teachers t ON u.id = t.user_id
          WHERE u.id = ?
          LIMIT 1";

$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

// If the teacher profile doesn't exist, handle the error
if (!$teacher) {
    echo "<h1>Teacher profile not found.</h1>";
    exit;
}

$teacher_id = $teacher['teacher_id'];

// Fetch the subjects the teacher is assigned to
$subjects_query = "SELECT subject_name FROM subjects WHERE teacher_id = ?";
$stmt_subjects = $db->prepare($subjects_query);
$stmt_subjects->execute([$teacher_id]);
$subjects = $stmt_subjects->fetchAll(PDO::FETCH_COLUMN);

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
        .subjects-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .subjects-list li {
            background-color: #e9ecef;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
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
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-user"></i> My Profile</h1>
            </div>
            
            <div class="container-fluid">
                <div class="profile-card">
                    <div class="profile-header">
                        <h1><?php echo htmlspecialchars($teacher['name']); ?></h1>
                        <p class="text-muted">Teacher</p>
                    </div>

                    <div class="profile-body">
                        <div class="profile-info">
                            <div class="label">Email:</div>
                            <p><?php echo htmlspecialchars($teacher['email']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Phone:</div>
                            <p><?php echo htmlspecialchars($teacher['phone']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Qualification:</div>
                            <p><?php echo htmlspecialchars($teacher['qualification']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Years of Experience:</div>
                            <p><?php echo htmlspecialchars($teacher['experience_years']); ?> years</p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Joining Date:</div>
                            <p><?php echo htmlspecialchars($teacher['hire_date']); ?></p>
                        </div>
                        <div class="profile-info">
                            <div class="label">Subjects Taught:</div>
                            <div>
                                <?php if (!empty($subjects)): ?>
                                    <ul class="subjects-list">
                                        <?php foreach ($subjects as $subject): ?>
                                            <li><?php echo htmlspecialchars($subject); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p>No subjects assigned.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <a href="edit_teacher_profile.php" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>