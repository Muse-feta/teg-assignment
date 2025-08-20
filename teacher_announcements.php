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

// Fetch active announcements relevant to teachers
$query = "SELECT a.title, a.content, a.type, a.created_at, a.expires_at, u.name AS created_by_name
          FROM announcements a
          JOIN users u ON a.created_by = u.id
          WHERE a.status = 'active' AND (a.target_audience = 'all' OR a.target_audience = 'teachers')
          ORDER BY a.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Announcements";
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
        .announcement-list {
            display: grid;
            gap: 1.5rem;
        }
        .announcement-card {
            background-color: #fff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }
        .announcement-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        .announcement-meta {
            font-size: 0.9rem;
            color: #777;
        }
        .announcement-content p {
            margin: 0;
            line-height: 1.6;
        }
        .badge {
            display: inline-block;
            padding: 0.3em 0.6em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            color: #fff;
        }
        .badge-general { background-color: #6c757d; }
        .badge-academic { background-color: #007bff; }
        .badge-event { background-color: #28a745; }
        .badge-urgent { background-color: #dc3545; }
        .btn-primary {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        <?php renderSidebar('teacher'); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-bullhorn"></i> Announcements</h1>
                <a href="create_announcement.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Announcement
                </a>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($announcements)): ?>
                    <div class="announcement-list">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-card">
                                <div class="announcement-header">
                                    <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                    <span class="badge badge-<?php echo htmlspecialchars($announcement['type']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($announcement['type'])); ?>
                                    </span>
                                </div>
                                <div class="announcement-meta">
                                    <span>Posted by: **<?php echo htmlspecialchars($announcement['created_by_name']); ?>**</span>
                                    <span> | </span>
                                    <span>Date: <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></span>
                                    <?php if ($announcement['expires_at']): ?>
                                        <span> | </span>
                                        <span style="color: #dc3545;">Expires: <?php echo date('M d, Y', strtotime($announcement['expires_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="announcement-content">
                                    <p><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center">No active announcements found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>