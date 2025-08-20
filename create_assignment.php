<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if the user is an admin or a teacher.
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher') {
    header('Location: login.php?status=error&message=Access Denied');
    exit;
}

$message = '';
$message_type = '';
$current_user_id = $_SESSION['user_id'];
$is_teacher = $_SESSION['role'] === 'teacher';

// Fetch the teacher_id if the user is a teacher
$teacher_id = null;
if ($is_teacher) {
    $query = "SELECT id FROM teachers WHERE user_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$current_user_id]);
    $teacher_id = $stmt->fetchColumn();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $subject_id = $_POST['subject_id'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    $assigned_date = $_POST['assigned_date'] ?? date('Y-m-d');
    $due_date = $_POST['due_date'] ?? null;
    $max_marks = $_POST['max_marks'] ?? 100.00;
    
    $submitted_teacher_id = $is_teacher ? $teacher_id : ($_POST['teacher_id'] ?? null);

    if (empty($title) || empty($subject_id) || empty($class_id) || empty($submitted_teacher_id) || empty($due_date)) {
        $message = 'Please fill in all required fields (Title, Subject, Class, Due Date).';
        $message_type = 'danger';
    } else {
        try {
            $query = "INSERT INTO assignments (title, description, subject_id, class_id, teacher_id, assigned_date, due_date, max_marks) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$title, $description, $subject_id, $class_id, $submitted_teacher_id, $assigned_date, $due_date, $max_marks])) {
                $message = 'Assignment created successfully! 🎉';
                $message_type = 'success';
                $_POST = []; 
            } else {
                $message = 'Error creating assignment. Please try again.';
                $message_type = 'danger';
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// Fetch subjects for the dropdown
$subjects_query = "SELECT id, subject_name FROM subjects";
if ($is_teacher) {
    $subjects_query .= " WHERE teacher_id = ?";
    $stmt_subjects = $db->prepare($subjects_query);
    $stmt_subjects->execute([$teacher_id]);
} else {
    $stmt_subjects = $db->prepare($subjects_query);
    $stmt_subjects->execute();
}
$subjects = $stmt_subjects->fetchAll(PDO::FETCH_ASSOC);

// Fetch classes for the dropdown
$classes_query = "SELECT id, class_name FROM classes";
if ($is_teacher) {
    // This part is a bit tricky. The classes a teacher is associated with are through the subjects table.
    // The previous code had a bug. This query is more accurate.
    $classes_query = "SELECT c.id, c.class_name FROM classes c 
                      JOIN subjects s ON c.id = s.class_id 
                      WHERE s.teacher_id = ? GROUP BY c.id";
    $stmt_classes = $db->prepare($classes_query);
    $stmt_classes->execute([$teacher_id]);
} else {
    $stmt_classes = $db->prepare($classes_query);
    $stmt_classes->execute();
}
$classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

// Fetch teachers for the dropdown (only for admins)
$teachers = [];
if (!$is_teacher) {
    $teachers_query = "SELECT t.id, u.name FROM teachers t JOIN users u ON t.user_id = u.id";
    $stmt_teachers = $db->prepare($teachers_query);
    $stmt_teachers->execute();
    $teachers = $stmt_teachers->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "Create Assignment";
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
        .form-card {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-card h2 {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .required {
            color: red;
        }
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .btn-primary {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar($_SESSION['role']); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-tasks"></i> Create Assignment</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="create_assignment.php" method="POST">
                        <input type="hidden" name="create_assignment" value="1">
                        
                        <div class="form-group">
                            <label for="title">Assignment Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="5"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="subject_id">Subject <span class="required">*</span></label>
                                <select id="subject_id" name="subject_id" class="form-control" required>
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo htmlspecialchars($subject['id']); ?>" <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $subject['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="class_id">Class <span class="required">*</span></label>
                                <select id="class_id" name="class_id" class="form-control" required>
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo htmlspecialchars($class['id']); ?>" <?php echo (isset($_POST['class_id']) && $_POST['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['class_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="due_date">Due Date <span class="required">*</span></label>
                                <input type="date" id="due_date" name="due_date" class="form-control" value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="max_marks">Max Marks</label>
                                <input type="number" id="max_marks" name="max_marks" class="form-control" step="0.01" value="<?php echo htmlspecialchars($_POST['max_marks'] ?? '100.00'); ?>">
                            </div>
                        </div>
                        
                        <?php if (!$is_teacher): ?>
                            <div class="form-group">
                                <label for="teacher_id">Assigned Teacher <span class="required">*</span></label>
                                <select id="teacher_id" name="teacher_id" class="form-control" required>
                                    <option value="">Select Teacher</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo htmlspecialchars($teacher['id']); ?>" <?php echo (isset($_POST['teacher_id']) && $_POST['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($teacher['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create Assignment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>