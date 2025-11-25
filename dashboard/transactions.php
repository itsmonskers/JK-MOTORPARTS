<?php
require_once '../config/config.php';
requireCustomer();

$conn = getDBConnection();

$transactions = $conn->query("
    SELECT t.*, 
           (SELECT COUNT(*) FROM transaction_items WHERE transaction_id = t.id) as item_count
    FROM transactions t 
    WHERE t.user_id = " . $_SESSION['user_id'] . " 
    ORDER BY t.transaction_date DESC
")->fetch_all(MYSQLI_ASSOC);

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h2"><i class="fas fa-history"></i> My Transactions</h1>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Transaction #</th>
                                        <th>Date</th>
                                        <th>Items</th>
                                        <th>Total Amount</th>
                                        <th>Payment Method</th>
                                        <th>Points Earned</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($transactions)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No transactions found</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <tr>
                                                <td><strong><?php echo $transaction['transaction_number']; ?></strong></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($transaction['transaction_date'])); ?></td>
                                                <td><?php echo $transaction['item_count']; ?> item(s)</td>
                                                <td>₱<?php echo number_format($transaction['total_amount'], 2); ?></td>
                                                <td><span class="badge bg-info"><?php echo ucfirst($transaction['payment_method']); ?></span></td>
                                                <td><span class="badge bg-success"><?php echo number_format($transaction['points_earned']); ?> points</span></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $transaction['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </td>
                                            </tr>
                                            
                                            <!-- View Modal -->
                                            <div class="modal fade" id="viewModal<?php echo $transaction['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Transaction Details</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <?php
                                                            $conn = getDBConnection();
                                                            $items = $conn->query("
                                                                SELECT ti.*, p.name as product_name 
                                                                FROM transaction_items ti 
                                                                JOIN products p ON ti.product_id = p.id 
                                                                WHERE ti.transaction_id = {$transaction['id']}
                                                            ")->fetch_all(MYSQLI_ASSOC);
                                                            closeDBConnection($conn);
                                                            ?>
                                                            
                                                            <dl class="row mb-3">
                                                                <dt class="col-sm-3">Transaction #:</dt>
                                                                <dd class="col-sm-9"><strong><?php echo $transaction['transaction_number']; ?></strong></dd>
                                                                
                                                                <dt class="col-sm-3">Date:</dt>
                                                                <dd class="col-sm-9"><?php echo date('F d, Y h:i A', strtotime($transaction['transaction_date'])); ?></dd>
                                                                
                                                                <dt class="col-sm-3">Payment Method:</dt>
                                                                <dd class="col-sm-9"><?php echo ucfirst($transaction['payment_method']); ?></dd>
                                                            </dl>
                                                            
                                                            <table class="table table-sm">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Product</th>
                                                                        <th class="text-end">Quantity</th>
                                                                        <th class="text-end">Price</th>
                                                                        <th class="text-end">Subtotal</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php foreach ($items as $item): ?>
                                                                        <tr>
                                                                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                                                            <td class="text-end"><?php echo $item['quantity']; ?></td>
                                                                            <td class="text-end">₱<?php echo number_format($item['price'], 2); ?></td>
                                                                            <td class="text-end">₱<?php echo number_format($item['subtotal'], 2); ?></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                </tbody>
                                                                <tfoot>
                                                                    <tr>
                                                                        <th colspan="3">Total Amount:</th>
                                                                        <th class="text-end">₱<?php echo number_format($transaction['total_amount'], 2); ?></th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td colspan="3">Points Earned:</td>
                                                                        <td class="text-end text-primary"><strong><?php echo number_format($transaction['points_earned']); ?> points</strong></td>
                                                                    </tr>
                                                                </tfoot>
                                                            </table>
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

