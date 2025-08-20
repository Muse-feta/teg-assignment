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
$exam_types = [];

if ($teacher_id) {
    // Fetch classes assigned to this teacher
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

    // Fetch unique exam types from the grades table
    $query = "SELECT DISTINCT exam_type FROM grades WHERE subject_id IN (
                  SELECT id FROM subjects WHERE teacher_id = ?
              )";
    $stmt = $db->prepare($query);
    $stmt->execute([$teacher_id]);
    $exam_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get filter values from the form
$selected_class_id = $_GET['class_id'] ?? null;
$selected_subject_id = $_GET['subject_id'] ?? null;
$selected_exam_type = $_GET['exam_type'] ?? null;

// Fetch grades based on the selected filters
$grades = [];
if ($selected_class_id && $selected_subject_id) {
    $query = "SELECT g.id, g.grade, g.remarks, g.exam_date, u.name AS student_name, s.student_id
              FROM grades g
              JOIN students s ON g.student_id = s.id
              JOIN users u ON s.user_id = u.id
              WHERE s.class_id = ? AND g.subject_id = ?";
    $params = [$selected_class_id, $selected_subject_id];

    if ($selected_exam_type) {
        $query .= " AND g.exam_type = ?";
        $params[] = $selected_exam_type;
    }

    $query .= " ORDER BY u.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "View Grades";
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
        .filter-form {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        .filter-form .form-row {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }
        .filter-form .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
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
        .table-container {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-list-ol"></i> View Grades</h1>
            </div>
            
            <div class="container-fluid">
                <div class="filter-form">
                    <form action="teacher_view_grades.php" method="GET">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="class_id">Class</label>
                                <select id="class_id" name="class_id" class="form-control">
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo htmlspecialchars($class['id']); ?>" <?php echo ($selected_class_id == $class['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['class_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="subject_id">Subject</label>
                                <select id="subject_id" name="subject_id" class="form-control">
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo htmlspecialchars($subject['id']); ?>" <?php echo ($selected_subject_id == $subject['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="exam_type">Exam Type</label>
                                <select id="exam_type" name="exam_type" class="form-control">
                                    <option value="">All Exam Types</option>
                                    <?php foreach ($exam_types as $type): ?>
                                        <option value="<?php echo htmlspecialchars($type['exam_type']); ?>" <?php echo ($selected_exam_type == $type['exam_type']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($type['exam_type']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if ($selected_class_id && $selected_subject_id): ?>
                    <div class="table-container">
                        <h2>Grades for <?php echo htmlspecialchars($classes[array_search($selected_class_id, array_column($classes, 'id'))]['class_name'] ?? ''); ?> - <?php echo htmlspecialchars($subjects[array_search($selected_subject_id, array_column($subjects, 'id'))]['subject_name'] ?? ''); ?></h2>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Student ID</th>
                                    <th>Grade</th>
                                    <th>Remarks</th>
                                    <th>Exam Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($grades)): ?>
                                    <?php foreach ($grades as $grade): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($grade['student_name']); ?></td>
                                            <td><?php echo htmlspecialchars($grade['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($grade['grade']); ?></td>
                                            <td><?php echo htmlspecialchars($grade['remarks']); ?></td>
                                            <td><?php echo htmlspecialchars($grade['exam_date']); ?></td>
                                            <td>
                                                <a href="edit_grade.php?id=<?php echo htmlspecialchars($grade['id']); ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No grades found for this selection.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center">Please select a **Class** and **Subject** to view grades.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>