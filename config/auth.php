<?php
// Check if a session is not already active before starting one
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

public function login($email, $password) {
    error_log("Login attempt for email: {$email}");

    $query = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->execute([$email]);

    if ($stmt->rowCount() == 0) {
        error_log("No user found with email {$email}");
        return false;
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    error_log("User fetched: " . print_r($user, true));

    // Direct plain text comparison
    if ($password !== $user['password']) {
        error_log("Password verification failed for user {$email}");
        return false;
    }

    if ($user['role'] === 'admin') {
        error_log("Admin login success for {$email}");
        $this->setSession($user);
        return true;
    } elseif ($user['role'] === 'teacher') {
        $query = "SELECT 1 FROM teachers WHERE user_id = ? AND status = 'active' LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$user['id']]);
        if ($stmt->rowCount() == 1) {
            error_log("Active teacher found for {$email}");
            $this->setSession($user);
            return true;
        } else {
            error_log("Teacher is not active for {$email}");
        }
    } elseif ($user['role'] === 'student') {
        $query = "SELECT 1 FROM students WHERE user_id = ? AND status = 'active' LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$user['id']]);
        if ($stmt->rowCount() == 1) {
            error_log("Active student found for {$email}");
            $this->setSession($user);
            return true;
        } else {
            error_log("Student is not active for {$email}");
        }
    }

    error_log("Login failed for {$email}");
    return false;
}



// Helper function to set session variables
private function setSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
}




    public function logout() {
        session_unset();
        session_destroy();
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }

    public function requireRole($role) {
        $this->requireLogin();
        if ($_SESSION['role'] !== $role) {
            header("Location: unauthorized.php");
            exit();
        }
    }

    public function hasRole($roles) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        if (is_array($roles)) {
            return in_array($_SESSION['role'], $roles);
        }

        return $_SESSION['role'] === $roles;
    }
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>