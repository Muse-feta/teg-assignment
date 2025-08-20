<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->requireRole('admin');

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $teacher_id = $_POST['teacher_id'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $qualification = $_POST['qualification'] ?? '';
    $experience_years = $_POST['experience_years'] ?? 0;
    $hire_date = $_POST['hire_date'] ?? date('Y-m-d');
    $salary = $_POST['salary'] ?? 0.00;

    if (empty($name) || empty($email) || empty($password) || empty($teacher_id)) {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();

            // Insert into the users table without hashing the password
            $query_user = "INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'teacher', ?, ?)";
            $stmt_user = $db->prepare($query_user);
            $stmt_user->execute([$name, $email, $password, $phone, $address]);
            $user_id = $db->lastInsertId();

            // Insert into the teachers table
            $query_teacher = "INSERT INTO teachers (user_id, teacher_id, subject, qualification, experience_years, hire_date, salary) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_teacher = $db->prepare($query_teacher);
            $stmt_teacher->execute([$user_id, $teacher_id, $subject, $qualification, $experience_years, $hire_date, $salary]);

            $db->commit();
            $message = 'Teacher added successfully! 🎉';
            $message_type = 'success';
            $_POST = [];
        } catch (PDOException $e) {
            $db->rollBack();
            if ($e->getCode() == '23000') {
                $message = 'Error: A teacher with this email or teacher ID already exists.';
            } else {
                $message = 'Error: ' . $e->getMessage();
            }
            $message_type = 'danger';
        }
    }
}

$page_title = "Add New Teacher";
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
                <h1><i class="fas fa-user-plus"></i> Add New Teacher</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="add_teacher.php" method="POST">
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
                            <label for="teacher_id">Teacher ID <span class="required">*</span></label>
                            <input type="text" id="teacher_id" name="teacher_id" class="form-control" value="<?php echo htmlspecialchars($_POST['teacher_id'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Main Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="qualification">Qualification</label>
                            <input type="text" id="qualification" name="qualification" class="form-control" value="<?php echo htmlspecialchars($_POST['qualification'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="experience_years">Years of Experience</label>
                            <input type="number" id="experience_years" name="experience_years" class="form-control" value="<?php echo htmlspecialchars($_POST['experience_years'] ?? '0'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="hire_date">Hire Date</label>
                            <input type="date" id="hire_date" name="hire_date" class="form-control" value="<?php echo htmlspecialchars($_POST['hire_date'] ?? date('Y-m-d')); ?>">
                        </div>
                        <div class="form-group">
                            <label for="salary">Salary</label>
                            <input type="number" id="salary" name="salary" class="form-control" step="0.01" value="<?php echo htmlspecialchars($_POST['salary'] ?? '0.00'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Teacher</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>