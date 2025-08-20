<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->requireRole('admin');

$page_title = "View All Teachers";
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

$query_count = "SELECT COUNT(*) FROM teachers";
$stmt_count = $db->prepare($query_count);
$stmt_count->execute();
$total_teachers = $stmt_count->fetchColumn();
$total_pages = ceil($total_teachers / $limit);

$query_teachers = "
    SELECT
        t.teacher_id,
        t.qualification,
        t.subject,
        t.hire_date,
        t.status,
        u.name,
        u.email,
        u.phone
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    ORDER BY u.name ASC
    LIMIT :start, :limit
";
$stmt_teachers = $db->prepare($query_teachers);
$stmt_teachers->bindParam(':start', $start, PDO::PARAM_INT);
$stmt_teachers->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt_teachers->execute();
$teachers = $stmt_teachers->fetchAll(PDO::FETCH_ASSOC);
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
                <h1><i class="fas fa-chalkboard-teacher"></i> All Teachers</h1>
                <a href="add_teacher.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Teacher</a>
            </div>
            
            <?php if (isset($_GET['status']) && isset($_GET['message'])): ?>
                <div class="alert alert-<?php echo htmlspecialchars($_GET['status']); ?>">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Teacher ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Hire Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No teachers found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($teacher['teacher_id']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['hire_date']); ?></td>
                                    <td><span class="status <?php echo strtolower($teacher['status']); ?>"><?php echo ucfirst($teacher['status']); ?></span></td>
                                    <td class="action-buttons">
                                        <a href="edit_teacher.php?id=<?php echo htmlspecialchars($teacher['teacher_id']); ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="delete_teacher.php?id=<?php echo htmlspecialchars($teacher['teacher_id']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this teacher?');"><i class="fas fa-trash-alt"></i> Delete</a>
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
                        <a href="view_teachers.php?page=<?php echo $page - 1; ?>" class="btn btn-secondary">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="view_teachers.php?page=<?php echo $i; ?>" class="btn <?php echo ($i == $page) ? 'btn-primary' : 'btn-secondary'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="view_teachers.php?page=<?php echo $page + 1; ?>" class="btn btn-secondary">Next</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>