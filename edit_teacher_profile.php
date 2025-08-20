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

// Fetch the teacher's current profile data
$query = "SELECT u.name, u.email, u.phone, u.address, t.id AS teacher_id, t.qualification, t.experience_years
          FROM users u
          JOIN teachers t ON u.id = t.user_id
          WHERE u.id = ?
          LIMIT 1";

$stmt = $db->prepare($query);
$stmt->execute([$current_user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    // If the profile is not found, redirect to the profile page with an error
    header('Location: teacher_profile.php?status=error&message=Teacher profile not found.');
    exit;
}

// Handle form submission for updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $qualification = $_POST['qualification'] ?? '';
    $experience_years = $_POST['experience_years'] ?? null;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($name) || empty($email)) {
        $message = 'Name and Email are required fields.';
        $message_type = 'danger';
    } else {
        try {
            $db->beginTransaction();

            // Update users table
            $user_query = "UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $user_params = [$name, $email, $phone, $address, $current_user_id];
            
            // Check if a new password was provided
            if (!empty($password) && $password === $confirm_password) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_query = "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, password = ? WHERE id = ?";
                $user_params = [$name, $email, $phone, $address, $hashed_password, $current_user_id];
            } elseif (!empty($password) && $password !== $confirm_password) {
                 $message = 'Passwords do not match.';
                 $message_type = 'danger';
                 $db->rollBack();
            }

            if ($message_type !== 'danger') {
                $stmt_user = $db->prepare($user_query);
                $stmt_user->execute($user_params);

                // Update teachers table
                $teacher_query = "UPDATE teachers SET qualification = ?, experience_years = ? WHERE user_id = ?";
                $stmt_teacher = $db->prepare($teacher_query);
                $stmt_teacher->execute([$qualification, $experience_years, $current_user_id]);

                $db->commit();

                // Update the session name as well
                $_SESSION['user_name'] = $name;

                header('Location: teacher_profile.php?status=success&message=Profile updated successfully! 🎉');
                exit;
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $message = 'Database error: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

$page_title = "Edit Profile";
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
            max-width: 800px;
            margin: 2rem auto;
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
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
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
        .btn-primary {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="edit_teacher_profile.php" method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name <span class="required">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address <span class="required">*</span></label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="qualification">Qualification</label>
                                <input type="text" id="qualification" name="qualification" class="form-control" value="<?php echo htmlspecialchars($teacher['qualification']); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="experience_years">Years of Experience</label>
                                <input type="number" id="experience_years" name="experience_years" class="form-control" value="<?php echo htmlspecialchars($teacher['experience_years']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="address">Address</label>
                                <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($teacher['address']); ?>">
                            </div>
                        </div>

                        <hr>
                        <h4>Change Password (Optional)</h4>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">New Password</label>
                                <input type="password" id="password" name="password" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>