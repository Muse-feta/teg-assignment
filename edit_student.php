<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

$student_id_url = $_GET['id'] ?? null;
$student = null;
$classes = [];
$message = '';
$message_type = '';

// Fetch all classes for the dropdown
$query_classes = "SELECT id, class_name, section, grade_level FROM classes WHERE status = 'active'";
$stmt_classes = $db->prepare($query_classes);
$stmt_classes->execute();
$classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

// Check if a student ID is provided in the URL
if (!$student_id_url) {
    header('Location: view_students.php?status=error&message=No student ID provided.');
    exit;
}

// -------------------
// 1. FETCH STUDENT DATA
// -------------------
try {
    $query_fetch = "
        SELECT
            s.id, s.user_id, s.student_id, s.class_id, s.date_of_birth, s.admission_date, s.status, s.parent_name, s.parent_phone, s.emergency_contact,
            u.name, u.email, u.phone AS user_phone, u.address
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.student_id = ?
    ";
    $stmt_fetch = $db->prepare($query_fetch);
    $stmt_fetch->execute([$student_id_url]);
    $student = $stmt_fetch->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        header('Location: view_students.php?status=error&message=Student not found.');
        exit;
    }
} catch (PDOException $e) {
    $message = 'Database error fetching student details: ' . $e->getMessage();
    $message_type = 'danger';
}

// -------------------
// 2. HANDLE FORM SUBMISSION
// -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $student_id = $_POST['student_id'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $date_of_birth = $_POST['date_of_birth'] ?? null;
    $admission_date = $_POST['admission_date'] ?? null;
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_phone = $_POST['parent_phone'] ?? '';
    $emergency_contact = $_POST['emergency_contact'] ?? '';
    $status = $_POST['status'] ?? 'active';

    // Input validation
    if (empty($name) || empty($email) || empty($student_id) || empty($class_id)) {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();

            // Fetch the user_id and old student_id to prevent accidental updates
            $current_user_id = $student['user_id'];
            $current_student_id = $student['student_id'];

            // Fetch grade level for the student from the selected class
            $query_grade = "SELECT grade_level FROM classes WHERE id = ?";
            $stmt_grade = $db->prepare($query_grade);
            $stmt_grade->execute([$class_id]);
            $grade_level = $stmt_grade->fetchColumn();

            // Update users table
            $query_user = "UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $stmt_user = $db->prepare($query_user);
            $stmt_user->execute([$name, $email, $phone, $address, $current_user_id]);

            // Update students table
            $query_student = "UPDATE students SET student_id = ?, class_id = ?, grade_level = ?, parent_name = ?, parent_phone = ?, emergency_contact = ?, date_of_birth = ?, admission_date = ?, status = ? WHERE user_id = ?";
            $stmt_student = $db->prepare($query_student);
            $stmt_student->execute([$student_id, $class_id, $grade_level, $parent_name, $parent_phone, $emergency_contact, $date_of_birth, $admission_date, $status, $current_user_id]);

            $db->commit();
            $message = 'Student details updated successfully!';
            $message_type = 'success';
            
            // Re-fetch the updated student data to refresh the form
            $student['name'] = $name;
            $student['email'] = $email;
            $student['user_phone'] = $phone;
            $student['address'] = $address;
            $student['student_id'] = $student_id;
            $student['class_id'] = $class_id;
            $student['date_of_birth'] = $date_of_birth;
            $student['admission_date'] = $admission_date;
            $student['parent_name'] = $parent_name;
            $student['parent_phone'] = $parent_phone;
            $student['emergency_contact'] = $emergency_contact;
            $student['status'] = $status;

        } catch (PDOException $e) {
            $db->rollBack();
            $message = 'Error: ' . $e->getMessage();
            if ($e->getCode() == '23000') {
                $message = 'Error: A student with this email or student ID already exists.';
            }
            $message_type = 'danger';
        }
    }
}

$page_title = "Edit Student: " . htmlspecialchars($student['name'] ?? 'N/A');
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
                <h1><i class="fas fa-edit"></i> Edit Student</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($student): ?>
                <div class="form-card">
                    <form action="edit_student.php?id=<?php echo htmlspecialchars($student_id_url); ?>" method="POST">
                        <div class="form-group">
                            <label for="name">Full Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="student_id">Student ID <span class="required">*</span></label>
                            <input type="text" id="student_id" name="student_id" class="form-control" value="<?php echo htmlspecialchars($student['student_id']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="class_id">Class <span class="required">*</span></label>
                            <select id="class_id" name="class_id" class="form-control" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($student['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' - ' . $class['section'] . ' (Grade ' . $class['grade_level'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="active" <?php echo ($student['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($student['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($student['date_of_birth'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="admission_date">Admission Date</label>
                            <input type="date" id="admission_date" name="admission_date" class="form-control" value="<?php echo htmlspecialchars($student['admission_date'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="parent_name">Parent Name</label>
                            <input type="text" id="parent_name" name="parent_name" class="form-control" value="<?php echo htmlspecialchars($student['parent_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="parent_phone">Parent Phone</label>
                            <input type="text" id="parent_phone" name="parent_phone" class="form-control" value="<?php echo htmlspecialchars($student['parent_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="emergency_contact">Emergency Contact</label>
                            <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($student['emergency_contact'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Student Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($student['user_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>