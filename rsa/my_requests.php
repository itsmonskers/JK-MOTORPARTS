<?php
require_once '../config/config.php';
requireCustomer();

$conn = getDBConnection();

$requests = $conn->query("
    SELECT r.*, t.name as technician_name 
    FROM rsa_requests r 
    LEFT JOIN users t ON r.assigned_to = t.id 
    WHERE r.user_id = " . $_SESSION['user_id'] . " 
    ORDER BY r.date_requested DESC
")->fetch_all(MYSQLI_ASSOC);

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My RSA Requests - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h2"><i class="fas fa-list"></i> My RSA Requests</h1>
                    <a href="request.php" class="btn btn-warning">
                        <i class="fas fa-plus"></i> New Request
                    </a>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Ticket #</th>
                                        <th>Issue Type</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Technician</th>
                                        <th>Date Requested</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($requests)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No RSA requests found</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($requests as $request): ?>
                                            <tr>
                                                <td><strong><?php echo $request['ticket_number']; ?></strong></td>
                                                <td><?php echo htmlspecialchars($request['issue_type']); ?></td>
                                                <td><?php echo htmlspecialchars($request['location']); ?></td>
                                                <td>
                                                    <span class="badge status-<?php echo $request['status']; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $request['technician_name'] ?? 'Not assigned'; ?></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($request['date_requested'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $request['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </td>
                                            </tr>
                                            
                                            <!-- View Modal -->
                                            <div class="modal fade" id="viewModal<?php echo $request['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">RSA Request Details</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <dl class="row">
                                                                <dt class="col-sm-3">Ticket Number:</dt>
                                                                <dd class="col-sm-9"><strong><?php echo $request['ticket_number']; ?></strong></dd>
                                                                
                                                                <dt class="col-sm-3">Issue Type:</dt>
                                                                <dd class="col-sm-9"><?php echo htmlspecialchars($request['issue_type']); ?></dd>
                                                                
                                                                <dt class="col-sm-3">Description:</dt>
                                                                <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($request['description'])); ?></dd>
                                                                
                                                                <dt class="col-sm-3">Location:</dt>
                                                                <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($request['location'])); ?></dd>
                                                                
                                                                <dt class="col-sm-3">Contact Number:</dt>
                                                                <dd class="col-sm-9"><?php echo $request['contact_number']; ?></dd>
                                                                
                                                                <dt class="col-sm-3">Status:</dt>
                                                                <dd class="col-sm-9">
                                                                    <span class="badge status-<?php echo $request['status']; ?>">
                                                                        <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                                                    </span>
                                                                </dd>
                                                                
                                                                <dt class="col-sm-3">Technician:</dt>
                                                                <dd class="col-sm-9"><?php echo $request['technician_name'] ?? 'Not assigned yet'; ?></dd>
                                                                
                                                                <dt class="col-sm-3">Date Requested:</dt>
                                                                <dd class="col-sm-9"><?php echo date('F d, Y h:i A', strtotime($request['date_requested'])); ?></dd>
                                                                
                                                                <?php if ($request['date_completed']): ?>
                                                                    <dt class="col-sm-3">Date Completed:</dt>
                                                                    <dd class="col-sm-9"><?php echo date('F d, Y h:i A', strtotime($request['date_completed'])); ?></dd>
                                                                <?php endif; ?>
                                                                
                                                                <?php if ($request['technician_notes']): ?>
                                                                    <dt class="col-sm-3">Technician Notes:</dt>
                                                                    <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($request['technician_notes'])); ?></dd>
                                                                <?php endif; ?>
                                                            </dl>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

