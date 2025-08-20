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

// Handle form submissions for adding, editing, and deleting fee types
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_fee_type'])) {
        $feeType = $_POST['fee_type'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $description = $_POST['description'] ?? '';

        if (empty($feeType) || empty($amount)) {
            $message = 'Fee Type and Amount are required.';
            $message_type = 'danger';
        } else {
            // Using a new table for fee types
            $query = "INSERT INTO fee_types (fee_type, amount, description) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$feeType, $amount, $description])) {
                $message = 'Fee type added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding fee type.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['edit_fee_type'])) {
        $id = $_POST['fee_type_id'] ?? '';
        $feeType = $_POST['fee_type'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $description = $_POST['description'] ?? '';

        if (empty($id) || empty($feeType) || empty($amount)) {
            $message = 'All fields are required.';
            $message_type = 'danger';
        } else {
            $query = "UPDATE fee_types SET fee_type = ?, amount = ?, description = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$feeType, $amount, $description, $id])) {
                $message = 'Fee type updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating fee type.';
                $message_type = 'danger';
            }
        }
    } elseif (isset($_POST['delete_fee_type'])) {
        $id = $_POST['fee_type_id'] ?? '';
        if (empty($id)) {
            $message = 'Invalid fee type ID.';
            $message_type = 'danger';
        } else {
            // Add logic to check for dependent records if necessary
            $query = "DELETE FROM fee_types WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$id])) {
                $message = 'Fee type deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting fee type.';
                $message_type = 'danger';
            }
        }
    }
}

// Fetch all fee types
$query = "SELECT * FROM fee_types ORDER BY fee_type ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$feeTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Fee Structure";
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
                <h1><i class="fas fa-money-check-alt"></i> Manage Fee Structure</h1>
                <a href="#" class="btn btn-primary" data-modal-target="#addFeeTypeModal">
                    <i class="fas fa-plus"></i> Add New Fee Type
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
                        <h2>School Fee Types</h2>
                    </div>
                    <div class="profile-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Fee Type</th>
                                        <th>Amount</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($feeTypes)): ?>
                                        <?php foreach ($feeTypes as $feeType): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($feeType['id']); ?></td>
                                                <td><?php echo htmlspecialchars($feeType['fee_type']); ?></td>
                                                <td><?php echo htmlspecialchars(number_format($feeType['amount'], 2)); ?></td>
                                                <td><?php echo htmlspecialchars($feeType['description'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick='openEditModal(<?php echo json_encode($feeType); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" data-modal-target="#deleteFeeTypeModal" onclick="setDeleteId(<?php echo $feeType['id']; ?>)">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No fee types defined.</td>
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

    <div id="addFeeTypeModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-plus"></i> Add New Fee Type</h3>
            <form action="fee_structure.php" method="POST">
                <input type="hidden" name="add_fee_type" value="1">
                <div class="form-group">
                    <label for="fee_type">Fee Type Name <span class="required">*</span></label>
                    <input type="text" id="fee_type" name="fee_type" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="amount">Standard Amount <span class="required">*</span></label>
                    <input type="number" id="amount" name="amount" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Fee Type</button>
            </form>
        </div>
    </div>

    <div id="editFeeTypeModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Fee Type</h3>
            <form action="fee_structure.php" method="POST">
                <input type="hidden" name="edit_fee_type" value="1">
                <input type="hidden" id="edit_fee_type_id" name="fee_type_id">
                <div class="form-group">
                    <label for="edit_fee_type_name">Fee Type Name <span class="required">*</span></label>
                    <input type="text" id="edit_fee_type_name" name="fee_type" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_amount">Standard Amount <span class="required">*</span></label>
                    <input type="number" id="edit_amount" name="amount" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>

    <div id="deleteFeeTypeModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" data-modal-close>&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete this fee type? This action cannot be undone.</p>
            <form action="fee_structure.php" method="POST">
                <input type="hidden" name="delete_fee_type" value="1">
                <input type="hidden" id="delete_fee_type_id" name="fee_type_id">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        function openEditModal(feeType) {
            document.getElementById('edit_fee_type_id').value = feeType.id;
            document.getElementById('edit_fee_type_name').value = feeType.fee_type;
            document.getElementById('edit_amount').value = feeType.amount;
            document.getElementById('edit_description').value = feeType.description;
            
            document.getElementById('editFeeTypeModal').style.display = 'block';
        }

        function setDeleteId(id) {
            document.getElementById('delete_fee_type_id').value = id;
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