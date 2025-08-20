<?php
session_start();
require_once 'config/database.php';
require_once 'config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Restrict access to teachers and admins
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher') {
    header('Location: login.php?status=error&message=Access Denied');
    exit;
}

$message = '';
$message_type = '';
$current_user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $type = $_POST['type'] ?? 'general';
    $target_audience = $_POST['target_audience'] ?? 'all';
    $expires_at = $_POST['expires_at'] ?? null;
    
    if (empty($title) || empty($content)) {
        $message = 'Please fill in all required fields (Title and Content).';
        $message_type = 'danger';
    } else {
        try {
            $query = "INSERT INTO announcements (title, content, type, target_audience, created_by, expires_at) 
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            
            // Set expires_at to NULL if it's an empty string
            $expires_at_value = !empty($expires_at) ? $expires_at : null;

            if ($stmt->execute([$title, $content, $type, $target_audience, $current_user_id, $expires_at_value])) {
                $message = 'Announcement created successfully! 🎉';
                $message_type = 'success';
                // Clear form inputs
                $_POST = [];
            } else {
                $message = 'Error creating announcement. Please try again.';
                $message_type = 'danger';
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

$page_title = "Create Announcement";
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
        }
        .form-card h2 {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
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
        <?php renderSidebar($_SESSION['role']); ?>
        
        <main class="dashboard-content">
            <div class="dashboard-header">
                <h1><i class="fas fa-plus"></i> Create Announcement</h1>
            </div>
            
            <div class="container-fluid">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <form action="create_announcement.php" method="POST">
                        <input type="hidden" name="create_announcement" value="1">
                        
                        <div class="form-group">
                            <label for="title">Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="content">Content <span class="required">*</span></label>
                            <textarea id="content" name="content" class="form-control" rows="5" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="type">Type</label>
                                <select id="type" name="type" class="form-control">
                                    <option value="general" <?php echo (isset($_POST['type']) && $_POST['type'] == 'general') ? 'selected' : ''; ?>>General</option>
                                    <option value="academic" <?php echo (isset($_POST['type']) && $_POST['type'] == 'academic') ? 'selected' : ''; ?>>Academic</option>
                                    <option value="event" <?php echo (isset($_POST['type']) && $_POST['type'] == 'event') ? 'selected' : ''; ?>>Event</option>
                                    <option value="urgent" <?php echo (isset($_POST['type']) && $_POST['type'] == 'urgent') ? 'selected' : ''; ?>>Urgent</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="target_audience">Target Audience</label>
                                <select id="target_audience" name="target_audience" class="form-control">
                                    <option value="all" <?php echo (isset($_POST['target_audience']) && $_POST['target_audience'] == 'all') ? 'selected' : ''; ?>>All</option>
                                    <option value="students" <?php echo (isset($_POST['target_audience']) && $_POST['target_audience'] == 'students') ? 'selected' : ''; ?>>Students</option>
                                    <option value="teachers" <?php echo (isset($_POST['target_audience']) && $_POST['target_audience'] == 'teachers') ? 'selected' : ''; ?>>Teachers</option>
                                    <option value="parents" <?php echo (isset($_POST['target_audience']) && $_POST['target_audience'] == 'parents') ? 'selected' : ''; ?>>Parents</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="expires_at">Expires On (Optional)</label>
                            <input type="date" id="expires_at" name="expires_at" class="form-control" value="<?php echo htmlspecialchars($_POST['expires_at'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Publish Announcement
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