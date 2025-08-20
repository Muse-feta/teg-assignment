<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

// Check if student ID is provided in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_students.php?status=error&message=No student ID provided.');
    exit;
}

$student_id = $_GET['id'];
$status = 'success';
$message = 'Student deleted successfully.';

try {
    // Start a transaction to ensure both user and student records are deleted
    $db->beginTransaction();

    // First, find the user_id associated with the student_id
    $query_find_user = "SELECT user_id FROM students WHERE student_id = ?";
    $stmt_find_user = $db->prepare($query_find_user);
    $stmt_find_user->execute([$student_id]);
    $user_id = $stmt_find_user->fetchColumn();

    if ($user_id) {
        // Delete from the students table first
        $query_delete_student = "DELETE FROM students WHERE student_id = ?";
        $stmt_delete_student = $db->prepare($query_delete_student);
        $stmt_delete_student->execute([$student_id]);

        // Then, delete from the users table using the retrieved user_id
        $query_delete_user = "DELETE FROM users WHERE id = ?";
        $stmt_delete_user = $db->prepare($query_delete_user);
        $stmt_delete_user->execute([$user_id]);

        $db->commit();
    } else {
        $db->rollBack();
        $status = 'error';
        $message = "Student with ID '{$student_id}' not found.";
    }

} catch (PDOException $e) {
    $db->rollBack();
    $status = 'error';
    $message = 'Database error: ' . $e->getMessage();
}

// Redirect back to the view students page with a status message
header("Location: view_students.php?status={$status}&message=" . urlencode($message));
exit;
?>