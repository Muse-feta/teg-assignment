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

// Handle form submissions for adding, editing, and deleting classes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_class'])) {
        $className = $_POST['class_name'] ?? '';
        $gradeLevel = $_POST['grade_level'] ?? '';
        $section = $_POST['section'] ?? '';
        $classTeacherId = $_POST['class_teacher_id'] ?? null;
        $maxStudents = $_POST['max_students'] ?? 30;

        if (empty($className) || empty($gradeLevel) || empty($section)) {
            $message = 'Class Name, Grade Level, and Section are required.';
            $message_type = 'danger';
        } else {
            $query = "INSERT INTO classes (class_name, grade_level, section, class_teacher_id, max_students) VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$className, $gradeLevel, $section, $classTeacherId, $maxStudents])) {
                $message = 'Class added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding class.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['edit_class'])) {
        $classId = $_POST['class_id'] ?? '';
        $className = $_POST['class_name'] ?? '';
        $gradeLevel = $_POST['grade_level'] ?? '';
        $section = $_POST['section'] ?? '';
        $classTeacherId = $_POST['class_teacher_id'] ?? null;
        $maxStudents = $_POST['max_students'] ?? 30;

        if (empty($classId) || empty($className) || empty($gradeLevel) || empty($section)) {
            $message = 'All fields are required.';
            $message_type = 'danger';
        } else {
            $query = "UPDATE classes SET class_name = ?, grade_level = ?, section = ?, class_teacher_id = ?, max_students = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$className, $gradeLevel, $section, $classTeacherId, $maxStudents, $classId])) {
                $message = 'Class updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating class.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['delete_class'])) {
        $classId = $_POST['class_id'] ?? '';
        if (empty($classId)) {
            $message = 'Invalid class ID.';
            $message_type = 'danger';
        } else {
            // Delete class and related data
            $query = "DELETE FROM classes WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$classId])) {
                $message = 'Class and all related data deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting class.';
                $message_type = 'danger';
            }
        }
    }
}

// Fetch all classes with their assigned teachers and student counts
$query = "SELECT c.*, 
          t.id AS teacher_id,
          u.name AS teacher_name,
          (SELECT COUNT(*) FROM students WHERE class_id = c.id) AS student_count
          FROM classes c
          LEFT JOIN teachers t ON c.class_teacher_id = t.id
          LEFT JOIN users u ON t.user_id = u.id
          ORDER BY c.grade_level, c.section";
$stmt = $db->prepare($query);
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all teachers for the dropdown
$query_teachers = "SELECT t.id, u.name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.status = 'active'";
$stmt_teachers = $db->prepare($query_teachers);
$stmt_teachers->execute();
$teachers = $stmt_teachers->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Classes";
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
        /*
         * This CSS is a minimal set to ensure the layout functions correctly.
         * It fixes the issue where the main content is covered by the sidebar.
         */
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
        }
        .dashboard {
            display: flex; /* Use flexbox to align sidebar and content */
            min-height: 100vh;
        }
        .dashboard-content {
            flex-grow: 1; /* Allow content to fill remaining space */
            padding: 2rem;
            background-color: #f4f7f6;
            overflow-y: auto; /* Enable scrolling for the content area */
        }
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #ddd;
        }
        .actions-container {
            margin-bottom: 1.5rem;
            text-align: right;
        }
        .table-container {
            background-color: #ffffff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: 600;
        }
        .table tr:hover {
            background-color: #f9f9f9;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        .btn-primary {
            background-color: #007bff;
            color: #fff;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background-color: #e0a800;
        }
        .btn-danger {
            background-color: #dc3545;
            color: #fff;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            padding-top: 50px;
        }
        .modal-content {
            background-color: #fff;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 8px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-btn:hover, .close-btn:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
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
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('admin'); ?>

        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-school"></i> Manage Classes</h1>
                <a href="#" class="btn btn-primary" data-modal-target="#addClassModal">
                    <i class="fas fa-plus"></i> Add New Class
                </a>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="profile-header">
                        <h2>All Classes</h2>
                    </div>
                    <div class="profile-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Class Name</th>
                                        <th>Grade Level</th>
                                        <th>Section</th>
                                        <th>Class Teacher</th>
                                        <th>Students</th>
                                        <th>Max Students</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($classes)): ?>
                                        <?php foreach ($classes as $class): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($class['id']); ?></td>
                                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                                <td><?php echo htmlspecialchars($class['grade_level']); ?></td>
                                                <td><?php echo htmlspecialchars($class['section']); ?></td>
                                                <td><?php echo htmlspecialchars($class['teacher_name'] ?? 'Not Assigned'); ?></td>
                                                <td><?php echo htmlspecialchars($class['student_count']); ?></td>
                                                <td><?php echo htmlspecialchars($class['max_students']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick='openEditModal(<?php echo json_encode($class); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" data-modal-target="#deleteClassModal" onclick="setDeleteClassId(<?php echo $class['id']; ?>)">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No classes found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="addClassModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-plus"></i> Add New Class</h3>
            <form action="manage_classes.php" method="POST">
                <input type="hidden" name="add_class" value="1">
                <div class="form-group">
                    <label for="class_name">Class Name <span class="required">*</span></label>
                    <input type="text" id="class_name" name="class_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="grade_level">Grade Level <span class="required">*</span></label>
                    <input type="text" id="grade_level" name="grade_level" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="section">Section <span class="required">*</span></label>
                    <input type="text" id="section" name="section" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="class_teacher_id">Class Teacher</label>
                    <select id="class_teacher_id" name="class_teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo htmlspecialchars($teacher['id']); ?>">
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="max_students">Maximum Students</label>
                    <input type="number" id="max_students" name="max_students" class="form-control" value="30">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Class</button>
            </form>
        </div>
    </div>

    <div id="editClassModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Class</h3>
            <form action="manage_classes.php" method="POST">
                <input type="hidden" name="edit_class" value="1">
                <input type="hidden" id="edit_class_id" name="class_id">
                <div class="form-group">
                    <label for="edit_class_name">Class Name <span class="required">*</span></label>
                    <input type="text" id="edit_class_name" name="class_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_grade_level">Grade Level <span class="required">*</span></label>
                    <input type="text" id="edit_grade_level" name="grade_level" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_section">Section <span class="required">*</span></label>
                    <input type="text" id="edit_section" name="section" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_class_teacher_id">Class Teacher</label>
                    <select id="edit_class_teacher_id" name="class_teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo htmlspecialchars($teacher['id']); ?>">
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_max_students">Maximum Students</label>
                    <input type="number" id="edit_max_students" name="max_students" class="form-control">
                </div>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>

    <div id="deleteClassModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete this class? This action cannot be undone and will delete all associated students.</p>
            <form action="manage_classes.php" method="POST">
                <input type="hidden" name="delete_class" value="1">
                <input type="hidden" id="delete_class_id" name="class_id">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        function openEditModal(classData) {
            document.getElementById('edit_class_id').value = classData.id;
            document.getElementById('edit_class_name').value = classData.class_name;
            document.getElementById('edit_grade_level').value = classData.grade_level;
            document.getElementById('edit_section').value = classData.section;
            document.getElementById('edit_class_teacher_id').value = classData.class_teacher_id;
            document.getElementById('edit_max_students').value = classData.max_students;
            
            // Set the correct teacher in the dropdown
            const teacherSelect = document.getElementById('edit_class_teacher_id');
            if (classData.class_teacher_id) {
                teacherSelect.value = classData.class_teacher_id;
            } else {
                teacherSelect.value = ""; // No teacher assigned
            }
            
            document.getElementById('editClassModal').style.display = 'block';
        }

        function setDeleteClassId(id) {
            document.getElementById('delete_class_id').value = id;
        }

        // Generic modal functionality
        document.addEventListener('DOMContentLoaded', () => {
            const modals = document.querySelectorAll('.modal');
            const openButtons = document.querySelectorAll('[data-modal-target]');
            const closeButtons = document.querySelectorAll('[data-modal-close]');

            openButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modal = document.querySelector(button.dataset.modalTarget);
                    modal.style.display = 'block';
                });
            });

            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modal = button.closest('.modal');
                    modal.style.display = 'none';
                });
            });

            window.addEventListener('click', (event) => {
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>