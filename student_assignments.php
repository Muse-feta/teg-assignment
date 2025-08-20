<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Restrict access to students only
$auth->requireRole('student');

$current_user_id = $_SESSION['user_id'];
$student_id = null;
$class_id = null;

// Fetch the student's details, including their class_id
$query = "SELECT s.id, s.class_id
          FROM students s
          WHERE s.user_id = ? AND s.status = 'active'
          LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$student_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student_info) {
    echo "<h1>Student information not found.</h1>";
    exit;
}

$student_id = $student_info['id'];
$class_id = $student_info['class_id'];

// Fetch all assignments for the student's class
$assignments_query = "SELECT a.id, a.title, a.due_date, a.max_marks, s.subject_name
                      FROM assignments a
                      JOIN subjects s ON a.subject_id = s.id
                      WHERE a.class_id = ? AND a.status = 'active'
                      ORDER BY a.due_date ASC";
$stmt_assignments = $db->prepare($assignments_query);
$stmt_assignments->execute([$class_id]);
$assignments = $stmt_assignments->fetchAll(PDO::FETCH_ASSOC);

// Fetch the submission status for each assignment
$submitted_assignments = [];
if (!empty($assignments)) {
    $assignment_ids = array_column($assignments, 'id');
    $placeholders = implode(',', array_fill(0, count($assignment_ids), '?'));
    
    $submissions_query = "SELECT assignment_id, status FROM assignment_submissions 
                          WHERE student_id = ? AND assignment_id IN ({$placeholders})";
    $stmt_submissions = $db->prepare($submissions_query);
    $stmt_submissions->execute(array_merge([$student_id], $assignment_ids));
    $submitted_assignments = $stmt_submissions->fetchAll(PDO::FETCH_KEY_PAIR);
}

$page_title = "My Assignments";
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
        .assignments-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .assignments-table th, .assignments-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .assignments-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: 600;
        }
        .assignments-table tr:hover {
            background-color: #f9f9f9;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            color: #fff;
        }
        .status-submitted { background-color: #28a745; }
        .status-pending { background-color: #ffc107; }
        .status-overdue { background-color: #dc3545; }
        .btn-view {
            background-color: #007bff;
            color: #fff;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        .btn-view:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('student'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-tasks"></i> My Assignments</h1>
            </div>
            
            <div class="container-fluid">
                <?php if (empty($assignments)): ?>
                    <p class="text-center">No assignments have been posted for your class yet.</p>
                <?php else: ?>
                    <table class="assignments-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Subject</th>
                                <th>Due Date</th>
                                <th>Max Marks</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assignment): ?>
                                <?php
                                    $submission_status = $submitted_assignments[$assignment['id']] ?? 'pending';
                                    if ($submission_status === 'pending' && strtotime($assignment['due_date']) < time()) {
                                        $submission_status = 'overdue';
                                    }
                                    $status_class = 'status-' . strtolower($submission_status);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['due_date']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['max_marks']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars(ucfirst($submission_status)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="assignment_details.php?id=<?php echo htmlspecialchars($assignment['id']); ?>" class="btn-view">
                                            <i class="fas fa-eye"></i> View/Submit
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>