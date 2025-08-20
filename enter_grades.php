<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Restrict access to teachers only
$auth->requireRole('teacher');

$message = '';
$message_type = '';
$current_user_id = $_SESSION['user_id'];

// Get the current teacher's ID
$query = "SELECT id FROM teachers WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$teacher_id = $stmt->fetchColumn();

// Fetch classes and subjects for the teacher's dropdowns
$classes = [];
$subjects = [];

if ($teacher_id) {
    // Fetch classes assigned to this teacher through the subjects table
    $query = "SELECT c.id, c.class_name FROM classes c
              JOIN subjects s ON c.id = s.class_id
              WHERE s.teacher_id = ?
              GROUP BY c.id";
    $stmt = $db->prepare($query);
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch subjects assigned to this teacher
    $query = "SELECT id, subject_name FROM subjects WHERE teacher_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$teacher_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grades'])) {
    $class_id = $_POST['class_id'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;
    $exam_type = $_POST['exam_type'] ?? '';
    $exam_date = $_POST['exam_date'] ?? date('Y-m-d');
    $academic_year = $_POST['academic_year'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $grades_data = $_POST['grades'] ?? [];

    if (empty($class_id) || empty($subject_id) || empty($exam_type) || empty($exam_date) || empty($grades_data)) {
        $message = 'Please fill in all required fields and enter at least one grade.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();
            $success_count = 0;

            foreach ($grades_data as $student_id => $grade_info) {
                $grade = $grade_info['grade'] ?? null;
                $remarks = $grade_info['remarks'] ?? null;

                if ($grade !== null && $grade !== '') {
                    $query = "INSERT INTO grades (student_id, subject_id, exam_type, grade, exam_date, academic_year, semester, remarks) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$student_id, $subject_id, $exam_type, $grade, $exam_date, $academic_year, $semester, $remarks]);
                    $success_count++;
                }
            }

            $db->commit();
            $message = "Successfully saved {$success_count} grades! 🎉";
            $message_type = 'success';
        } catch (PDOException $e) {
            $db->rollBack();
            $message = 'Database error: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// Fetch students for the selected class if a class and subject are chosen
$students = [];
$selected_class_id = $_POST['class_id'] ?? null;
$selected_subject_id = $_POST['subject_id'] ?? null;
if ($selected_class_id && $selected_subject_id) {
    $query = "SELECT s.id, u.name, s.student_id
              FROM students s
              JOIN users u ON s.user_id = u.id
              WHERE s.class_id = ? AND s.status = 'active'
              ORDER BY u.name";
    $stmt = $db->prepare($query);
    $stmt->execute([$selected_class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "Enter Grades";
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
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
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
        .btn-primary {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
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
        .students-table th, .students-table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-edit"></i> Enter Grades</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="enter_grades.php" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="class_id">Class <span class="required">*</span></label>
                                <select id="class_id" name="class_id" class="form-control" onchange="this.form.submit()" required>
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo htmlspecialchars($class['id']); ?>" <?php echo ($selected_class_id == $class['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['class_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="subject_id">Subject <span class="required">*</span></label>
                                <select id="subject_id" name="subject_id" class="form-control" onchange="this.form.submit()" required>
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo htmlspecialchars($subject['id']); ?>" <?php echo ($selected_subject_id == $subject['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <?php if ($selected_class_id && $selected_subject_id): ?>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="exam_type">Exam Type <span class="required">*</span></label>
                                    <input type="text" id="exam_type" name="exam_type" class="form-control" value="<?php echo htmlspecialchars($_POST['exam_type'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="exam_date">Exam Date <span class="required">*</span></label>
                                    <input type="date" id="exam_date" name="exam_date" class="form-control" value="<?php echo htmlspecialchars($_POST['exam_date'] ?? date('Y-m-d')); ?>" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="academic_year">Academic Year</label>
                                    <input type="text" id="academic_year" name="academic_year" class="form-control" value="<?php echo htmlspecialchars($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="semester">Semester</label>
                                    <input type="text" id="semester" name="semester" class="form-control" value="<?php echo htmlspecialchars($_POST['semester'] ?? '1'); ?>">
                                </div>
                            </div>

                            <input type="hidden" name="save_grades" value="1">
                            
                            <?php if (!empty($students)): ?>
                                <hr>
                                <h3>Student Roster</h3>
                                <table class="table students-table">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Grade</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td>
                                                    <input type="number" name="grades[<?php echo htmlspecialchars($student['id']); ?>][grade]" class="form-control" step="0.01">
                                                </td>
                                                <td>
                                                    <input type="text" name="grades[<?php echo htmlspecialchars($student['id']); ?>][remarks]" class="form-control">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <button type="submit" class="btn btn-primary mt-3">
                                    <i class="fas fa-save"></i> Save Grades
                                </button>
                            <?php else: ?>
                                <p>No students found for this class and subject.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>