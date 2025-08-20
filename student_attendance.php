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
$selected_class_id = $_GET['class_id'] ?? null;
$selected_date = $_GET['date'] ?? date('Y-m-d');

// Get the current logged-in user's ID
$recorded_by_user_id = $_SESSION['user_id'];

// Handle form submission for recording attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_attendance'])) {
    $attendance_data = $_POST['attendance'] ?? [];
    $recorded_by = $_POST['recorded_by'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    $attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');

    if (empty($attendance_data) || empty($class_id) || empty($recorded_by)) {
        $message = 'Invalid attendance data or missing class/recorder information.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();

            // First, delete any existing attendance records for this class and date
            $delete_query = "DELETE FROM attendance WHERE class_id = ? AND date = ?";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->execute([$class_id, $attendance_date]);

            // Then, insert the new records
            $insert_query = "INSERT INTO attendance (user_id, date, status, remarks, recorded_by, class_id) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            
            $success_count = 0;
            foreach ($attendance_data as $user_id => $data) {
                $status = $data['status'] ?? 'present';
                $remarks = $data['remarks'] ?? null;
                
                if ($insert_stmt->execute([$user_id, $attendance_date, $status, $remarks, $recorded_by, $class_id])) {
                    $success_count++;
                }
            }

            $db->commit();
            $message = "Attendance for {$success_count} students recorded successfully!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $db->rollBack();
            $message = 'Database error: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// Fetch all classes for the dropdown
$query_classes = "SELECT id, class_name, grade_level, section FROM classes ORDER BY grade_level, section";
$stmt_classes = $db->prepare($query_classes);
$stmt_classes->execute();
$classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

// Fetch students and their current attendance status if a class and date are selected
$students = [];
$attendance_records = [];

if ($selected_class_id) {
    // Fetch students in the selected class
    $query_students = "SELECT u.id, u.name 
                       FROM students s 
                       JOIN users u ON s.user_id = u.id 
                       WHERE s.class_id = ? AND s.status = 'active'
                       ORDER BY u.name";
    $stmt_students = $db->prepare($query_students);
    $stmt_students->execute([$selected_class_id]);
    $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

    // Fetch existing attendance records for the selected class and date
    $query_attendance = "SELECT user_id, status, remarks 
                         FROM attendance 
                         WHERE class_id = ? AND date = ?";
    $stmt_attendance = $db->prepare($query_attendance);
    $stmt_attendance->execute([$selected_class_id, $selected_date]);
    
    foreach ($stmt_attendance->fetchAll(PDO::FETCH_ASSOC) as $record) {
        $attendance_records[$record['user_id']] = $record;
    }
}

$page_title = "Student Attendance";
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
        .btn-success {
            background-color: #28a745;
            color: #fff;
        }
        .btn-success:hover {
            background-color: #218838;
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
        .attendance-form-header {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .attendance-form-header label {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('admin'); ?>

        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-calendar-check"></i> Student Attendance</h1>
            </div>

            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="profile-header">
                        <h2>Record Attendance</h2>
                    </div>
                    <div class="profile-body">
                        <form action="student_attendance.php" method="GET" class="attendance-form-header">
                            <div class="form-group" style="width: 200px;">
                                <label for="date">Date:</label>
                                <input type="date" id="date" name="date" class="form-control" value="<?php echo htmlspecialchars($selected_date); ?>" required>
                            </div>
                            <div class="form-group" style="width: 300px;">
                                <label for="class_id">Class:</label>
                                <select id="class_id" name="class_id" class="form-control" onchange="this.form.submit()" required>
                                    <option value="">-- Select Class --</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo htmlspecialchars($class['id']); ?>" <?php echo ($selected_class_id == $class['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['grade_level'] . '-' . $class['section'] . ' (' . $class['class_name'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary" style="align-self: flex-end;">
                                <i class="fas fa-search"></i> Load
                            </button>
                        </form>

                        <?php if ($selected_class_id): ?>
                            <hr>
                            <h3>Attendance for: <?php echo htmlspecialchars($selected_date); ?></h3>
                            <form action="student_attendance.php?date=<?php echo htmlspecialchars($selected_date); ?>&class_id=<?php echo htmlspecialchars($selected_class_id); ?>" method="POST">
                                <input type="hidden" name="record_attendance" value="1">
                                <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($selected_class_id); ?>">
                                <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($selected_date); ?>">
                                <input type="hidden" name="recorded_by" value="<?php echo htmlspecialchars($recorded_by_user_id); ?>">

                                <div class="table-container">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Student Name</th>
                                                <th>Status</th>
                                                <th>Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($students)): ?>
                                                <?php foreach ($students as $student): ?>
                                                    <?php $current_status = $attendance_records[$student['id']]['status'] ?? 'present'; ?>
                                                    <?php $current_remarks = $attendance_records[$student['id']]['remarks'] ?? ''; ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                        <td>
                                                            <div class="form-group">
                                                                <select name="attendance[<?php echo $student['id']; ?>][status]" class="form-control">
                                                                    <option value="present" <?php echo ($current_status == 'present') ? 'selected' : ''; ?>>Present</option>
                                                                    <option value="absent" <?php echo ($current_status == 'absent') ? 'selected' : ''; ?>>Absent</option>
                                                                    <option value="late" <?php echo ($current_status == 'late') ? 'selected' : ''; ?>>Late</option>
                                                                </select>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div class="form-group">
                                                                <input type="text" name="attendance[<?php echo $student['id']; ?>][remarks]" class="form-control" value="<?php echo htmlspecialchars($current_remarks); ?>">
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="text-center">No students found for this class.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php if (!empty($students)): ?>
                                    <button type="submit" class="btn btn-success mt-3"><i class="fas fa-save"></i> Save Attendance</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>