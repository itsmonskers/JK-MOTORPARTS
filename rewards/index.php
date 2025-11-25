<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_reward'])) {
        $reward_name = sanitizeInput($_POST['reward_name']);
        $description = sanitizeInput($_POST['description']);
        $required_points = intval($_POST['required_points']);
        $discount_percentage = floatval($_POST['discount_percentage'] ?? 0);
        
        $stmt = $conn->prepare("INSERT INTO rewards_catalog (reward_name, description, required_points, discount_percentage) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssid", $reward_name, $description, $required_points, $discount_percentage);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'reward_add', "Added reward: $reward_name");
            $message = '<div class="alert alert-success">Reward added successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding reward.</div>';
        }
    }
    
    if (isset($_POST['update_reward'])) {
        $id = intval($_POST['reward_id']);
        $reward_name = sanitizeInput($_POST['reward_name']);
        $description = sanitizeInput($_POST['description']);
        $required_points = intval($_POST['required_points']);
        $discount_percentage = floatval($_POST['discount_percentage'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE rewards_catalog SET reward_name = ?, description = ?, required_points = ?, discount_percentage = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("ssidii", $reward_name, $description, $required_points, $discount_percentage, $is_active, $id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'reward_update', "Updated reward: $reward_name");
            $message = '<div class="alert alert-success">Reward updated successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error updating reward.</div>';
        }
    }

    if (isset($_POST['archive_reward'])) {
        $id = intval($_POST['reward_id']);
        $stmt = $conn->prepare("UPDATE rewards_catalog SET is_archived = 1, archived_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'reward_archive', "Archived reward ID: $id");
            $message = '<div class="alert alert-success">Reward moved to archive.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error archiving reward.</div>';
        }
    }

    if (isset($_POST['restore_reward'])) {
        $id = intval($_POST['reward_id']);
        $stmt = $conn->prepare("UPDATE rewards_catalog SET is_archived = 0, archived_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'reward_restore', "Restored reward ID: $id");
            $message = '<div class="alert alert-success">Reward restored successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error restoring reward.</div>';
        }
    }

    if (isset($_POST['delete_reward'])) {
        $id = intval($_POST['reward_id']);
        $stmt = $conn->prepare("DELETE FROM rewards_catalog WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'reward_delete', "Deleted reward ID: $id");
            $message = '<div class="alert alert-success">Reward deleted permanently.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error deleting reward.</div>';
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM rewards_catalog WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'reward_delete', "Deleted reward ID: $id");
        $message = '<div class="alert alert-success">Reward deleted successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting reward.</div>';
    }
}

// Get reward for editing
$edit_reward = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM rewards_catalog WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_reward = $stmt->get_result()->fetch_assoc();
}

// Get all rewards
$rewards = $conn->query("SELECT * FROM rewards_catalog WHERE is_archived = 0 ORDER BY required_points")->fetch_all(MYSQLI_ASSOC);
$archived_rewards = $conn->query("SELECT * FROM rewards_catalog WHERE is_archived = 1 ORDER BY archived_at DESC")->fetch_all(MYSQLI_ASSOC);

// Get redemption stats
$redemptions = $conn->query("
    SELECT r.*, u.name as customer_name, rc.reward_name 
    FROM rewards_redemptions r 
    JOIN users u ON r.user_id = u.id 
    JOIN rewards_catalog rc ON r.reward_id = rc.id 
    ORDER BY r.date_redeemed DESC 
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards Management - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-gift"></i> Rewards Management</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rewardModal">
                        <i class="fas fa-plus"></i> Add Reward
                    </button>
                </div>
                
                <?php echo $message; ?>
                
                <!-- Rewards Catalog -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Rewards Catalog</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Reward Name</th>
                                        <th>Description</th>
                                        <th>Required Points</th>
                                        <th>Discount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rewards)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No rewards found</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rewards as $reward): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($reward['reward_name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($reward['description']); ?></td>
                                                <td><span class="badge bg-primary"><?php echo number_format($reward['required_points']); ?> points</span></td>
                                                <td>
                                                    <?php if ($reward['discount_percentage'] > 0): ?>
                                                        <?php echo number_format($reward['discount_percentage'], 1); ?>%
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $reward['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                        <?php echo $reward['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <a href="?edit=<?php echo $reward['id']; ?>" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#rewardModal">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <form method="POST" onsubmit="return confirmDelete('Archive this reward?')">
                                                            <input type="hidden" name="reward_id" value="<?php echo $reward['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-warning" name="archive_reward">
                                                                <i class="fas fa-archive"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Archived Rewards -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Archived Rewards</h5>
                        <span class="badge bg-secondary"><?php echo count($archived_rewards); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Reward Name</th>
                                        <th>Required Points</th>
                                        <th>Discount</th>
                                        <th>Archived At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($archived_rewards)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No archived rewards</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($archived_rewards as $reward): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($reward['reward_name']); ?></td>
                                                <td><span class="badge bg-primary"><?php echo number_format($reward['required_points']); ?> points</span></td>
                                                <td>
                                                    <?php if ($reward['discount_percentage'] > 0): ?>
                                                        <?php echo number_format($reward['discount_percentage'], 1); ?>%
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $reward['archived_at'] ? date('M d, Y h:i A', strtotime($reward['archived_at'])) : '—'; ?></td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <form method="POST" onsubmit="return confirmDelete('Restore this reward?')">
                                                            <input type="hidden" name="reward_id" value="<?php echo $reward['id']; ?>">
                                                            <button type="submit" name="restore_reward" class="btn btn-sm btn-success">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" onsubmit="return confirmDelete('Delete this reward permanently? This cannot be undone.')">
                                                            <input type="hidden" name="reward_id" value="<?php echo $reward['id']; ?>">
                                                            <button type="submit" name="delete_reward" class="btn btn-sm btn-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Redemptions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Redemptions</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Reward</th>
                                        <th>Points Used</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($redemptions)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No redemptions found</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($redemptions as $redemption): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($redemption['customer_name']); ?></td>
                                                <td><?php echo htmlspecialchars($redemption['reward_name']); ?></td>
                                                <td><?php echo number_format($redemption['points_used']); ?> points</td>
                                                <td>
                                                    <span class="badge bg-<?php echo $redemption['status'] === 'approved' ? 'success' : ($redemption['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                                        <?php echo ucfirst($redemption['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($redemption['date_redeemed'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Reward Modal -->
    <div class="modal fade" id="rewardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_reward ? 'Edit' : 'Add'; ?> Reward</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <?php if ($edit_reward): ?>
                            <input type="hidden" name="reward_id" value="<?php echo $edit_reward['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Reward Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="reward_name" value="<?php echo $edit_reward['reward_name'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"><?php echo $edit_reward['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Required Points <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="required_points" value="<?php echo $edit_reward['required_points'] ?? ''; ?>" required min="1">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Discount Percentage (%)</label>
                                <input type="number" class="form-control" name="discount_percentage" value="<?php echo $edit_reward['discount_percentage'] ?? '0'; ?>" step="0.1" min="0" max="100">
                            </div>
                        </div>
                        
                        <?php if ($edit_reward): ?>
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?php echo $edit_reward['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Active
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="<?php echo $edit_reward ? 'update_reward' : 'add_reward'; ?>">
                            <?php echo $edit_reward ? 'Update' : 'Add'; ?> Reward
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        <?php if ($edit_reward): ?>
        document.addEventListener('DOMContentLoaded', function() {
            var modal = new bootstrap.Modal(document.getElementById('rewardModal'));
            modal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>

