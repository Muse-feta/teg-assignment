<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure only admins can access this page
$auth->requireRole('admin');

$message = '';
$message_type = '';
$current_user_id = $_SESSION['user_id'];

// Handle form submissions for adding, editing, and deleting announcements
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_announcement'])) {
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';
        $type = $_POST['type'] ?? 'general';
        $targetAudience = $_POST['target_audience'] ?? 'all';
        $expiresAt = $_POST['expires_at'] ?? null;
        $status = $_POST['status'] ?? 'active';

        if (empty($title) || empty($content)) {
            $message = 'Title and Content are required.';
            $message_type = 'danger';
        } else {
            $query = "INSERT INTO announcements (title, content, type, target_audience, created_by, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$title, $content, $type, $targetAudience, $current_user_id, $expiresAt, $status])) {
                $message = 'Announcement added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding announcement.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['edit_announcement'])) {
        $id = $_POST['announcement_id'] ?? '';
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';
        $type = $_POST['type'] ?? 'general';
        $targetAudience = $_POST['target_audience'] ?? 'all';
        $expiresAt = $_POST['expires_at'] ?? null;
        $status = $_POST['status'] ?? 'active';

        if (empty($id) || empty($title) || empty($content)) {
            $message = 'All fields are required.';
            $message_type = 'danger';
        } else {
            $query = "UPDATE announcements SET title = ?, content = ?, type = ?, target_audience = ?, expires_at = ?, status = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$title, $content, $type, $targetAudience, $expiresAt, $status, $id])) {
                $message = 'Announcement updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating announcement.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['delete_announcement'])) {
        $id = $_POST['announcement_id'] ?? '';
        if (empty($id)) {
            $message = 'Invalid announcement ID.';
            $message_type = 'danger';
        } else {
            $query = "DELETE FROM announcements WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$id])) {
                $message = 'Announcement deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting announcement.';
                $message_type = 'danger';
            }
        }
    }
}

// Fetch all announcements
$query = "SELECT a.*, u.name as created_by_name FROM announcements a LEFT JOIN users u ON a.created_by = u.id ORDER BY a.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Announcements";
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
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
        }
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        .dashboard-content {
            flex-grow: 1;
            padding: 2rem;
            background-color: #f4f7f6;
            overflow-y: auto;
        }
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #ddd;
        }
        .profile-card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
        .profile-header {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .table-container {
            overflow-x: auto;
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
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        .btn-primary {
            background-color: #007bff;
            color: #fff;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background-color: #e0a800;
        }
        .btn-danger {
            background-color: #dc3545;
            color: #fff;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            padding-top: 50px;
        }
        .modal-content {
            background-color: #fff;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 8px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-btn:hover, .close-btn:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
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
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('admin'); ?>

        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-bullhorn"></i> Manage Announcements</h1>
                <a href="#" class="btn btn-primary" data-modal-target="#addAnnouncementModal">
                    <i class="fas fa-plus"></i> Add New Announcement
                </a>
            </div>

            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="profile-header">
                        <h2>All Announcements</h2>
                    </div>
                    <div class="profile-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Audience</th>
                                        <th>Created By</th>
                                        <th>Expires</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($announcements)): ?>
                                        <?php foreach ($announcements as $announcement): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($announcement['title']); ?></td>
                                                <td><?php echo htmlspecialchars(ucfirst($announcement['type'])); ?></td>
                                                <td><?php echo htmlspecialchars(ucfirst($announcement['target_audience'])); ?></td>
                                                <td><?php echo htmlspecialchars($announcement['created_by_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($announcement['expires_at'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo htmlspecialchars($announcement['status']); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($announcement['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick='openEditModal(<?php echo json_encode($announcement); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" data-modal-target="#deleteAnnouncementModal" onclick="setDeleteId(<?php echo $announcement['id']; ?>)">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No announcements found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="addAnnouncementModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-plus"></i> Add New Announcement</h3>
            <form action="manage_announcements.php" method="POST">
                <input type="hidden" name="add_announcement" value="1">
                <div class="form-group">
                    <label for="title">Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="content">Content <span class="required">*</span></label>
                    <textarea id="content" name="content" class="form-control" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label for="type">Type</label>
                    <select id="type" name="type" class="form-control">
                        <option value="general">General</option>
                        <option value="academic">Academic</option>
                        <option value="event">Event</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="target_audience">Target Audience</label>
                    <select id="target_audience" name="target_audience" class="form-control">
                        <option value="all">All</option>
                        <option value="students">Students</option>
                        <option value="teachers">Teachers</option>
                        <option value="parents">Parents</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="expires_at">Expires At</label>
                    <input type="date" id="expires_at" name="expires_at" class="form-control">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Announcement</button>
            </form>
        </div>
    </div>

    <div id="editAnnouncementModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Announcement</h3>
            <form action="manage_announcements.php" method="POST">
                <input type="hidden" name="edit_announcement" value="1">
                <input type="hidden" id="edit_announcement_id" name="announcement_id">
                <div class="form-group">
                    <label for="edit_title">Title <span class="required">*</span></label>
                    <input type="text" id="edit_title" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_content">Content <span class="required">*</span></label>
                    <textarea id="edit_content" name="content" class="form-control" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_type">Type</label>
                    <select id="edit_type" name="type" class="form-control">
                        <option value="general">General</option>
                        <option value="academic">Academic</option>
                        <option value="event">Event</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_target_audience">Target Audience</label>
                    <select id="edit_target_audience" name="target_audience" class="form-control">
                        <option value="all">All</option>
                        <option value="students">Students</option>
                        <option value="teachers">Teachers</option>
                        <option value="parents">Parents</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_expires_at">Expires At</label>
                    <input type="date" id="edit_expires_at" name="expires_at" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>

    <div id="deleteAnnouncementModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete this announcement? This action cannot be undone.</p>
            <form action="manage_announcements.php" method="POST">
                <input type="hidden" name="delete_announcement" value="1">
                <input type="hidden" id="delete_announcement_id" name="announcement_id">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        function openEditModal(announcement) {
            document.getElementById('edit_announcement_id').value = announcement.id;
            document.getElementById('edit_title').value = announcement.title;
            document.getElementById('edit_content').value = announcement.content;
            document.getElementById('edit_type').value = announcement.type;
            document.getElementById('edit_target_audience').value = announcement.target_audience;
            document.getElementById('edit_expires_at').value = announcement.expires_at;
            document.getElementById('edit_status').value = announcement.status;
            
            document.getElementById('editAnnouncementModal').style.display = 'block';
        }

        function setDeleteId(id) {
            document.getElementById('delete_announcement_id').value = id;
        }

        // Generic modal functionality
        document.addEventListener('DOMContentLoaded', () => {
            const modals = document.querySelectorAll('.modal');
            const openButtons = document.querySelectorAll('[data-modal-target]');
            const closeButtons = document.querySelectorAll('[data-modal-close]');

            openButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modal = document.querySelector(button.dataset.modalTarget);
                    modal.style.display = 'block';
                });
            });

            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modal = button.closest('.modal');
                    modal.style.display = 'none';
                });
            });

            window.addEventListener('click', (event) => {
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>