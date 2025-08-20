<?php
session_start();
require_once 'config/database.php';

// Check if admin already exists
$database = new Database();
$db = $database->getConnection();

$query = "SELECT COUNT(*) FROM users WHERE role = 'admin'";
$stmt = $db->prepare($query);
$stmt->execute();
$admin_count = $stmt->fetchColumn();

if ($admin_count > 0) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else if ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'Email address already exists.';
        } else {
            // Insert admin user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'admin', ?, ?)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$name, $email, $hashed_password, $phone, $address])) {
                $success = 'Admin account created successfully! You can now login.';
            } else {
                $error = 'Error creating admin account. Please try again.';
            }
        }
    }
}

$page_title = "Register Admin";
include 'includes/header.php';
?>

<main class="main">
    <section class="register-section">
        <div class="container">
            <div class="register-container">
                <div class="register-header">
                    <h2><i class="fas fa-user-shield"></i> Register Admin Account</h2>
                    <p>Create the first administrator account</p>
                </div>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                        <a href="login.php" class="btn btn-primary" style="margin-top: 10px;">Go to Login</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($success)): ?>
                <form class="register-form" method="POST" action="" id="registerForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                                   placeholder="Enter full name">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                   placeholder="Enter email address">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                   placeholder="Enter phone number">
                        </div>

                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" 
                                   value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>"
                                   placeholder="Enter address">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" id="password" name="password" required 
                                   placeholder="Enter password (min. 6 characters)">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required 
                                   placeholder="Confirm password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="fas fa-user-plus"></i> Create Admin Account
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (!name || !email || !password || !confirmPassword) {
        e.preventDefault();
        showAlert('Please fill in all required fields.', 'error');
        return;
    }
    
    if (!isValidEmail(email)) {
        e.preventDefault();
        showAlert('Please enter a valid email address.', 'error');
        return;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        showAlert('Password must be at least 6 characters long.', 'error');
        return;
    }
    
    if (password !== confirmPassword) {
        e.preventDefault();
        showAlert('Passwords do not match.', 'error');
        return;
    }
});
</script>