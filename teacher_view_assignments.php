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

$is_teacher = $_SESSION['role'] === 'teacher';
$current_user_id = $_SESSION['user_id'];
$teacher_id = null;

if ($is_teacher) {
    $query = "SELECT id FROM teachers WHERE user_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$current_user_id]);
    $teacher_id = $stmt->fetchColumn();
}

$status = $_GET['status'] ?? '';
$message = $_GET['message'] ?? '';

// Fetch all assignments with related subject, class, and teacher names
$query = "SELECT a.id, a.title, a.description, a.due_date, a.max_marks,
                 s.subject_name, c.class_name, u.name AS teacher_name
          FROM assignments a
          JOIN subjects s ON a.subject_id = s.id
          JOIN classes c ON a.class_id = c.id
          JOIN teachers t ON a.teacher_id = t.id
          JOIN users u ON t.user_id = u.id";

if ($is_teacher) {
    $query .= " WHERE a.teacher_id = ?";
}

$query .= " ORDER BY a.due_date DESC";

$stmt = $db->prepare($query);

if ($is_teacher) {
    $stmt->execute([$teacher_id]);
} else {
    $stmt->execute();
}

$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "View Assignments";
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
        .table-container {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
        }
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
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
        .btn-primary {
            background-color: #007bff;
            color: #fff;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn-danger {
            background-color: #dc3545;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar($_SESSION['role']); ?>

        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-tasks"></i> View Assignments</h1>
                <?php if ($is_teacher): ?>
                    <a href="create_assignment.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Assignment
                    </a>
                <?php endif; ?>
            </div>

            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="table-container">
                    <div class="table-header">
                        <h2>All Assignments</h2>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Subject</th>
                                <th>Class</th>
                                <th>Teacher</th>
                                <th>Due Date</th>
                                <th>Max Marks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($assignments)): ?>
                                <?php foreach ($assignments as $assignment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['teacher_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['due_date']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['max_marks']); ?></td>
                                        <td>
                                            <a href="edit_assignment.php?id=<?php echo htmlspecialchars($assignment['id']); ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="delete_assignment.php?id=<?php echo htmlspecialchars($assignment['id']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this assignment?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No assignments found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>