<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Initialize cart if not exists
if (!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}
$cart = $_SESSION['pos_cart'];

// Add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND is_archived = 0");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if ($product && $product['stock'] >= $quantity) {
        if (isset($cart[$product_id])) {
            $cart[$product_id]['quantity'] += $quantity;
        } else {
            $cart[$product_id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'stock' => $product['stock']
            ];
        }
        $_SESSION['pos_cart'] = $cart;
    }
    header('Location: index.php');
    exit();
}

// Remove from cart
if (isset($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    unset($cart[$product_id]);
    $_SESSION['pos_cart'] = $cart;
    header('Location: index.php');
    exit();
}

// Update cart quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($quantity > 0 && $cart[$product_id]['stock'] >= $quantity) {
        $cart[$product_id]['quantity'] = $quantity;
    } elseif ($quantity <= 0) {
        unset($cart[$product_id]);
    }
    $_SESSION['pos_cart'] = $cart;
    header('Location: index.php');
    exit();
}

// Clear cart
if (isset($_GET['clear_cart'])) {
    $_SESSION['pos_cart'] = [];
    header('Location: index.php');
    exit();
}

// Get products for search
$search = $_GET['search'] ?? '';
$products_query = "SELECT * FROM products WHERE stock > 0 AND is_archived = 0";
if (!empty($search)) {
    $search_term = "%$search%";
    $products_query .= " AND (name LIKE ? OR barcode LIKE ? OR description LIKE ?)";
}

$products_query .= " ORDER BY name LIMIT 50";

if (!empty($search)) {
    $stmt = $conn->prepare($products_query);
    $stmt->bind_param("sss", $search_term, $search_term, $search_term);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $products = $conn->query($products_query)->fetch_all(MYSQLI_ASSOC);
}

// Calculate cart totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h2"><i class="fas fa-cash-register"></i> Point of Sale</h1>
                </div>
                
                <div class="row">
                    <!-- Product Selection -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Select Products</h5>
                            </div>
                            <div class="card-body">
                                <form method="GET" class="mb-3">
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="search" placeholder="Search by name or barcode..." value="<?php echo htmlspecialchars($search); ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-search"></i> Search
                                        </button>
                                    </div>
                                </form>
                                
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Price</th>
                                                <th>Stock</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($products)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center">No products found</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($products as $product): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($product['barcode'] ?? 'N/A'); ?></small>
                                                        </td>
                                                        <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                                        <td><?php echo $product['stock']; ?></td>
                                                        <td>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                                <div class="input-group" style="width: 150px;">
                                                                    <input type="number" class="form-control form-control-sm" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" required>
                                                                    <button class="btn btn-sm btn-primary" type="submit" name="add_to_cart">
                                                                        <i class="fas fa-plus"></i>
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shopping Cart -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between">
                                <h5 class="mb-0">Shopping Cart</h5>
                                <?php if (!empty($cart)): ?>
                                    <a href="?clear_cart=1" class="btn btn-sm btn-danger" onclick="return confirm('Clear cart?')">
                                        <i class="fas fa-trash"></i> Clear
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (empty($cart)): ?>
                                    <p class="text-center text-muted">Cart is empty</p>
                                <?php else: ?>
                                    <div class="cart-items">
                                        <?php foreach ($cart as $item): ?>
                                            <div class="cart-item">
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                                        <small>₱<?php echo number_format($item['price'], 2); ?> x <?php echo $item['quantity']; ?></small>
                                                    </div>
                                                    <div>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                                            <div class="input-group input-group-sm" style="width: 100px;">
                                                                <input type="number" class="form-control" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>">
                                                                <button class="btn btn-sm btn-primary" type="submit" name="update_cart">
                                                                    <i class="fas fa-sync"></i>
                                                                </button>
                                                            </div>
                                                        </form>
                                                        <a href="?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger mt-1">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                                <div class="text-end mt-1">
                                                    <strong>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="cart-summary">
                                        <div class="d-flex justify-content-between mb-2">
                                            <strong>Subtotal:</strong>
                                            <strong>₱<?php echo number_format($subtotal, 2); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3">
                                            <span>Points to Earn:</span>
                                            <span class="text-primary"><strong><?php echo number_format($subtotal); ?></strong> points</span>
                                        </div>
                                        
                                        <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                                            <i class="fas fa-check"></i> Checkout
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Checkout Modal -->
    <div class="modal fade" id="checkoutModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Checkout</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="checkout.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Customer</label>
                            <select class="form-select" name="customer_id" required>
                                <option value="">Select a customer...</option>
                                <?php
                                $conn = getDBConnection();
                                $customers = $conn->query("SELECT id, name, email FROM users WHERE role = 'customer' ORDER BY name");
                                while ($customer = $customers->fetch_assoc()) {
                                    echo "<option value='{$customer['id']}'>{$customer['name']} ({$customer['email']})</option>";
                                }
                                closeDBConnection($conn);
                                ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" name="payment_method" required>
                                <option value="cash">Cash</option>
                                <option value="gcash">GCash</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <strong>Total Amount: ₱<?php echo number_format($subtotal, 2); ?></strong><br>
                            <strong>Points to Earn: <?php echo number_format($subtotal); ?> points</strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Complete Sale</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

