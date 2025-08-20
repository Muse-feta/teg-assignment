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

// Handle form submissions for adding, editing, and deleting subjects
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $subjectName = $_POST['subject_name'] ?? '';
        $subjectCode = $_POST['subject_code'] ?? '';
        $classId = $_POST['class_id'] ?? null;
        $teacherId = $_POST['teacher_id'] ?? null;
        $credits = $_POST['credits'] ?? 1;
        $description = $_POST['description'] ?? null;

        if (empty($subjectName) || empty($subjectCode)) {
            $message = 'Subject Name and Subject Code are required.';
            $message_type = 'danger';
        } else {
            $query = "INSERT INTO subjects (subject_name, subject_code, class_id, teacher_id, credits, description) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$subjectName, $subjectCode, $classId, $teacherId, $credits, $description])) {
                $message = 'Subject added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding subject.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['edit_subject'])) {
        $subjectId = $_POST['subject_id'] ?? '';
        $subjectName = $_POST['subject_name'] ?? '';
        $subjectCode = $_POST['subject_code'] ?? '';
        $classId = $_POST['class_id'] ?? null;
        $teacherId = $_POST['teacher_id'] ?? null;
        $credits = $_POST['credits'] ?? 1;
        $description = $_POST['description'] ?? null;

        if (empty($subjectId) || empty($subjectName) || empty($subjectCode)) {
            $message = 'All fields are required.';
            $message_type = 'danger';
        } else {
            $query = "UPDATE subjects SET subject_name = ?, subject_code = ?, class_id = ?, teacher_id = ?, credits = ?, description = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$subjectName, $subjectCode, $classId, $teacherId, $credits, $description, $subjectId])) {
                $message = 'Subject updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating subject.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['delete_subject'])) {
        $subjectId = $_POST['subject_id'] ?? '';
        if (empty($subjectId)) {
            $message = 'Invalid subject ID.';
            $message_type = 'danger';
        } else {
            // Check for dependent records (e.g., grades) before deletion if necessary.
            // For now, we will simply delete. The foreign key constraint ON DELETE CASCADE will handle it if it exists.
            $query = "DELETE FROM subjects WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$subjectId])) {
                $message = 'Subject deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting subject.';
                $message_type = 'danger';
            }
        }
    }
}

// Fetch all subjects with their assigned classes and teachers
$query = "SELECT s.*, 
          c.class_name, c.grade_level, c.section,
          t.id AS teacher_db_id,
          u.name AS teacher_name
          FROM subjects s
          LEFT JOIN classes c ON s.class_id = c.id
          LEFT JOIN teachers t ON s.teacher_id = t.id
          LEFT JOIN users u ON t.user_id = u.id
          ORDER BY c.grade_level, s.subject_name";
$stmt = $db->prepare($query);
$stmt->execute();
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all classes for the dropdown
$query_classes = "SELECT id, class_name, grade_level, section FROM classes ORDER BY grade_level, section";
$stmt_classes = $db->prepare($query_classes);
$stmt_classes->execute();
$classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

// Fetch all teachers for the dropdown
$query_teachers = "SELECT t.id, u.name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.status = 'active'";
$stmt_teachers = $db->prepare($query_teachers);
$stmt_teachers->execute();
$teachers = $stmt_teachers->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Subjects";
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
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
        }
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        .dashboard-content {
            flex-grow: 1;
            padding: 2rem;
            background-color: #f4f7f6;
            overflow-y: auto;
        }
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #ddd;
        }
        .profile-card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
        .profile-header {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .table-container {
            overflow-x: auto;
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
            max-width: 600px;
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
                <h1><i class="fas fa-book"></i> Manage Subjects</h1>
                <a href="#" class="btn btn-primary" data-modal-target="#addSubjectModal">
                    <i class="fas fa-plus"></i> Add New Subject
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
                        <h2>All Subjects</h2>
                    </div>
                    <div class="profile-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Subject Name</th>
                                        <th>Code</th>
                                        <th>Class</th>
                                        <th>Teacher</th>
                                        <th>Credits</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($subjects)): ?>
                                        <?php foreach ($subjects as $subject): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($subject['id']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['class_name'] ? $subject['grade_level'] . '-' . $subject['section'] : 'Not Assigned'); ?></td>
                                                <td><?php echo htmlspecialchars($subject['teacher_name'] ?? 'Not Assigned'); ?></td>
                                                <td><?php echo htmlspecialchars($subject['credits']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick='openEditModal(<?php echo json_encode($subject); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" data-modal-target="#deleteSubjectModal" onclick="setDeleteSubjectId(<?php echo $subject['id']; ?>)">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No subjects found.</td>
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

    <div id="addSubjectModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-plus"></i> Add New Subject</h3>
            <form action="manage_subjects.php" method="POST">
                <input type="hidden" name="add_subject" value="1">
                <div class="form-group">
                    <label for="subject_name">Subject Name <span class="required">*</span></label>
                    <input type="text" id="subject_name" name="subject_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="subject_code">Subject Code <span class="required">*</span></label>
                    <input type="text" id="subject_code" name="subject_code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="class_id">Class</label>
                    <select id="class_id" name="class_id" class="form-control">
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo htmlspecialchars($class['id']); ?>">
                                <?php echo htmlspecialchars($class['grade_level'] . '-' . $class['section'] . ' (' . $class['class_name'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="teacher_id">Assigned Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo htmlspecialchars($teacher['id']); ?>">
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="credits">Credits</label>
                    <input type="number" id="credits" name="credits" class="form-control" value="1" min="1">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Subject</button>
            </form>
        </div>
    </div>

    <div id="editSubjectModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Subject</h3>
            <form action="manage_subjects.php" method="POST">
                <input type="hidden" name="edit_subject" value="1">
                <input type="hidden" id="edit_subject_id" name="subject_id">
                <div class="form-group">
                    <label for="edit_subject_name">Subject Name <span class="required">*</span></label>
                    <input type="text" id="edit_subject_name" name="subject_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_subject_code">Subject Code <span class="required">*</span></label>
                    <input type="text" id="edit_subject_code" name="subject_code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_class_id">Class</label>
                    <select id="edit_class_id" name="class_id" class="form-control">
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo htmlspecialchars($class['id']); ?>">
                                <?php echo htmlspecialchars($class['grade_level'] . '-' . $class['section'] . ' (' . $class['class_name'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_teacher_id">Assigned Teacher</label>
                    <select id="edit_teacher_id" name="teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo htmlspecialchars($teacher['id']); ?>">
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_credits">Credits</label>
                    <input type="number" id="edit_credits" name="credits" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>

    <div id="deleteSubjectModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete this subject? This action cannot be undone.</p>
            <form action="manage_subjects.php" method="POST">
                <input type="hidden" name="delete_subject" value="1">
                <input type="hidden" id="delete_subject_id" name="subject_id">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        function openEditModal(subjectData) {
            document.getElementById('edit_subject_id').value = subjectData.id;
            document.getElementById('edit_subject_name').value = subjectData.subject_name;
            document.getElementById('edit_subject_code').value = subjectData.subject_code;
            document.getElementById('edit_credits').value = subjectData.credits;
            document.getElementById('edit_description').value = subjectData.description;

            // Set the correct class in the dropdown
            const classSelect = document.getElementById('edit_class_id');
            if (subjectData.class_id) {
                classSelect.value = subjectData.class_id;
            } else {
                classSelect.value = "";
            }

            // Set the correct teacher in the dropdown
            const teacherSelect = document.getElementById('edit_teacher_id');
            if (subjectData.teacher_id) {
                teacherSelect.value = subjectData.teacher_id;
            } else {
                teacherSelect.value = "";
            }

            document.getElementById('editSubjectModal').style.display = 'block';
        }

        function setDeleteSubjectId(id) {
            document.getElementById('delete_subject_id').value = id;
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