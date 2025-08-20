<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->requireRole('admin');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_teachers.php?status=error&message=No teacher ID provided.');
    exit;
}

$teacher_id = $_GET['id'];
$status = 'success';
$message = 'Teacher deleted successfully.';

try {
    $db->beginTransaction();

    // 1. Find the user_id associated with the teacher_id
    $query_find_user = "SELECT user_id FROM teachers WHERE teacher_id = ?";
    $stmt_find_user = $db->prepare($query_find_user);
    $stmt_find_user->execute([$teacher_id]);
    $user_id = $stmt_find_user->fetchColumn();

    if ($user_id) {
        // 2. Delete all subjects taught by this teacher first
        $query_delete_subjects = "DELETE FROM subjects WHERE teacher_id = ?";
        $stmt_delete_subjects = $db->prepare($query_delete_subjects);
        $stmt_delete_subjects->execute([$teacher_id]);

        // 3. Now delete the teacher record
        $query_delete_teacher = "DELETE FROM teachers WHERE teacher_id = ?";
        $stmt_delete_teacher = $db->prepare($query_delete_teacher);
        $stmt_delete_teacher->execute([$teacher_id]);

        // 4. Finally, delete the user record
        $query_delete_user = "DELETE FROM users WHERE id = ?";
        $stmt_delete_user = $db->prepare($query_delete_user);
        $stmt_delete_user->execute([$user_id]);

        $db->commit();
    } else {
        $db->rollBack();
        $status = 'error';
        $message = "Teacher with ID '{$teacher_id}' not found.";
    }

} catch (PDOException $e) {
    $db->rollBack();
    $status = 'error';
    $message = 'Database error: ' . $e->getMessage();
}

header("Location: view_teachers.php?status={$status}&message=" . urlencode($message));
exit;