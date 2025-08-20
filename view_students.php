<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

$page_title = "View All Students";
$limit = 10; // Number of records per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Count total students for pagination
$query_count = "SELECT COUNT(*) FROM students";
$stmt_count = $db->prepare($query_count);
$stmt_count->execute();
$total_students = $stmt_count->fetchColumn();
$total_pages = ceil($total_students / $limit);

// Fetch students with their user and class details
$query_students = "
    SELECT
        s.student_id,
        u.name,
        u.email,
        u.phone,
        u.address,
        c.class_name,
        c.grade_level,
        s.parent_name,
        s.parent_phone,
        s.admission_date,
        s.status
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY u.name ASC
    LIMIT :start, :limit
";
$stmt_students = $db->prepare($query_students);
$stmt_students->bindParam(':start', $start, PDO::PARAM_INT);
$stmt_students->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt_students->execute();
$students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);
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
                <h1><i class="fas fa-user-graduate"></i> All Students</h1>
                <a href="add_student.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Student</a>
            </div>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Class</th>
                            <th>Admission Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No students found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['class_name'] . ' (Grade ' . $student['grade_level'] . ')'); ?></td>
                                    <td><?php echo htmlspecialchars($student['admission_date']); ?></td>
                                    <td><span class="status <?php echo strtolower($student['status']); ?>"><?php echo ucfirst($student['status']); ?></span></td>
                                    <td class="action-buttons">
                                        <a href="view_student_details.php?id=<?php echo $student['student_id']; ?>" class="btn btn-info btn-sm">View</a>
                                        <a href="edit_student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a href="delete_student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php if ($page > 1): ?>
                        <a href="view_students.php?page=<?php echo $page - 1; ?>" class="btn btn-secondary">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="view_students.php?page=<?php echo $i; ?>" class="btn <?php echo ($i == $page) ? 'btn-primary' : 'btn-secondary'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="view_students.php?page=<?php echo $page + 1; ?>" class="btn btn-secondary">Next</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>