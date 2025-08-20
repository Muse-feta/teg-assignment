<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

$message = '';
$message_type = '';
$classes = [];

// Fetch active classes for the dropdown
$query_classes = "SELECT id, class_name, section, grade_level FROM classes WHERE status = 'active' ORDER BY grade_level ASC, section ASC";
$stmt_classes = $db->prepare($query_classes);
$stmt_classes->execute();
$classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $student_id = $_POST['student_id'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_phone = $_POST['parent_phone'] ?? '';
    $emergency_contact = $_POST['emergency_contact'] ?? '';
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $admission_date = $_POST['admission_date'] ?? date('Y-m-d');

    // Input validation
    if (empty($name) || empty($email) || empty($password) || empty($student_id) || empty($class_id)) {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();

            // 1. Insert into users table
            // Insecure: The password is being stored in plain text.
            $query_user = "INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'student', ?, ?)";
            $stmt_user = $db->prepare($query_user);
            $stmt_user->execute([$name, $email, $password, $phone, $address]);
            $user_id = $db->lastInsertId();

            // Fetch grade level for the student from the selected class
            $query_grade = "SELECT grade_level FROM classes WHERE id = ?";
            $stmt_grade = $db->prepare($query_grade);
            $stmt_grade->execute([$class_id]);
            $grade_level = $stmt_grade->fetchColumn();

            // 2. Insert into students table
            $query_student = "INSERT INTO students (user_id, student_id, class_id, grade_level, parent_name, parent_phone, emergency_contact, date_of_birth, admission_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_student = $db->prepare($query_student);
            $stmt_student->execute([$user_id, $student_id, $class_id, $grade_level, $parent_name, $parent_phone, $emergency_contact, $date_of_birth, $admission_date]);

            $db->commit();
            $message = 'Student added successfully!';
            $message_type = 'success';

            // Clear form data after successful submission
            $_POST = [];

        } catch (PDOException $e) {
            $db->rollBack();
            $message = 'Error: ' . $e->getMessage();
            // Check for duplicate entry error
            if ($e->getCode() == '23000') {
                $message = 'Error: A student with this email or student ID already exists.';
            }
            $message_type = 'danger';
        }
    }
}

$page_title = "Add New Student";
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
                <h1><i class="fas fa-user-plus"></i> Add New Student</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="add_student.php" method="POST">
                        <div class="form-group">
                            <label for="name">Full Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="student_id">Student ID <span class="required">*</span></label>
                            <input type="text" id="student_id" name="student_id" class="form-control" value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="class_id">Class <span class="required">*</span></label>
                            <select id="class_id" name="class_id" class="form-control" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo (isset($_POST['class_id']) && $_POST['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' - ' . $class['section'] . ' (Grade ' . $class['grade_level'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="admission_date">Admission Date</label>
                            <input type="date" id="admission_date" name="admission_date" class="form-control" value="<?php echo htmlspecialchars($_POST['admission_date'] ?? date('Y-m-d')); ?>">
                        </div>
                        <div class="form-group">
                            <label for="parent_name">Parent Name</label>
                            <input type="text" id="parent_name" name="parent_name" class="form-control" value="<?php echo htmlspecialchars($_POST['parent_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="parent_phone">Parent Phone</label>
                            <input type="text" id="parent_phone" name="parent_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['parent_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="emergency_contact">Emergency Contact</label>
                            <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Student Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Student</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>