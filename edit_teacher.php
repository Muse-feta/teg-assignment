<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->requireRole('admin');

$teacher_id_url = $_GET['id'] ?? null;
$teacher = null;
$message = '';
$message_type = '';

if (!$teacher_id_url) {
    header('Location: view_teachers.php?status=error&message=No teacher ID provided.');
    exit;
}

try {
    $query_fetch = "
        SELECT
            t.id, t.user_id, t.teacher_id, t.subject, t.qualification, t.experience_years, t.hire_date, t.salary, t.status,
            u.name, u.email, u.phone AS user_phone, u.address
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE t.teacher_id = ?
    ";
    $stmt_fetch = $db->prepare($query_fetch);
    $stmt_fetch->execute([$teacher_id_url]);
    $teacher = $stmt_fetch->fetch(PDO::FETCH_ASSOC);

    if (!$teacher) {
        header('Location: view_teachers.php?status=error&message=Teacher not found.');
        exit;
    }
} catch (PDOException $e) {
    $message = 'Database error fetching teacher details: ' . $e->getMessage();
    $message_type = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $teacher_id = $_POST['teacher_id'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $qualification = $_POST['qualification'] ?? '';
    $experience_years = $_POST['experience_years'] ?? 0;
    $hire_date = $_POST['hire_date'] ?? null;
    $salary = $_POST['salary'] ?? 0.00;
    $status = $_POST['status'] ?? 'active';

    if (empty($name) || empty($email) || empty($teacher_id)) {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();
            $current_user_id = $teacher['user_id'];

            $query_user = "UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $stmt_user = $db->prepare($query_user);
            $stmt_user->execute([$name, $email, $phone, $address, $current_user_id]);

            $query_teacher = "UPDATE teachers SET teacher_id = ?, subject = ?, qualification = ?, experience_years = ?, hire_date = ?, salary = ?, status = ? WHERE user_id = ?";
            $stmt_teacher = $db->prepare($query_teacher);
            $stmt_teacher->execute([$teacher_id, $subject, $qualification, $experience_years, $hire_date, $salary, $status, $current_user_id]);

            $db->commit();
            $message = 'Teacher details updated successfully! ✅';
            $message_type = 'success';
            
            $teacher['name'] = $name;
            $teacher['email'] = $email;
            $teacher['user_phone'] = $phone;
            $teacher['address'] = $address;
            $teacher['teacher_id'] = $teacher_id;
            $teacher['subject'] = $subject;
            $teacher['qualification'] = $qualification;
            $teacher['experience_years'] = $experience_years;
            $teacher['hire_date'] = $hire_date;
            $teacher['salary'] = $salary;
            $teacher['status'] = $status;

        } catch (PDOException $e) {
            $db->rollBack();
            if ($e->getCode() == '23000') {
                $message = 'Error: A teacher with this email or teacher ID already exists.';
            } else {
                $message = 'Error: ' . $e->getMessage();
            }
            $message_type = 'danger';
        }
    }
}

$page_title = "Edit Teacher: " . htmlspecialchars($teacher['name'] ?? 'N/A');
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
                <h1><i class="fas fa-edit"></i> Edit Teacher</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($teacher): ?>
                <div class="form-card">
                    <form action="edit_teacher.php?id=<?php echo htmlspecialchars($teacher_id_url); ?>" method="POST">
                        <div class="form-group">
                            <label for="name">Full Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="teacher_id">Teacher ID <span class="required">*</span></label>
                            <input type="text" id="teacher_id" name="teacher_id" class="form-control" value="<?php echo htmlspecialchars($teacher['teacher_id']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Main Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" value="<?php echo htmlspecialchars($teacher['subject']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="qualification">Qualification</label>
                            <input type="text" id="qualification" name="qualification" class="form-control" value="<?php echo htmlspecialchars($teacher['qualification']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="experience_years">Years of Experience</label>
                            <input type="number" id="experience_years" name="experience_years" class="form-control" value="<?php echo htmlspecialchars($teacher['experience_years']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="hire_date">Hire Date</label>
                            <input type="date" id="hire_date" name="hire_date" class="form-control" value="<?php echo htmlspecialchars($teacher['hire_date']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="salary">Salary</label>
                            <input type="number" id="salary" name="salary" class="form-control" step="0.01" value="<?php echo htmlspecialchars($teacher['salary']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="active" <?php echo ($teacher['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($teacher['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($teacher['user_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control"><?php echo htmlspecialchars($teacher['address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>