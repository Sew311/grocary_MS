<?php
// checkout.php
require_once 'connect.php';
session_start();

// Redirect if cart is empty
if(empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Process order
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $customer_email = $conn->real_escape_string($_POST['customer_email']);
    $customer_phone = $conn->real_escape_string($_POST['customer_phone']);
    $customer_address = $conn->real_escape_string($_POST['customer_address']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    $notes = $conn->real_escape_string($_POST['notes']);
    
    // Calculate total
    $total = 0;
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $conn->prepare("SELECT product_id, price, quantity_available FROM products WHERE product_id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$row['product_id']];
        $total += $quantity * $row['price'];
    }
    
    // Add shipping and tax
    $shipping = 5.00;
    $tax = $total * 0.1;
    $grand_total = $total + $shipping + $tax;
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert order
        $stmt = $conn->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, customer_address, total_amount, payment_method, notes) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdss", $customer_name, $customer_email, $customer_phone, $customer_address, $grand_total, $payment_method, $notes);
        $stmt->execute();
        $order_id = $conn->insert_id;
        
        // Insert order items
        $stmt = $conn->prepare("SELECT product_id, price FROM products WHERE product_id IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $order_items_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)");
        $update_stock_stmt = $conn->prepare("UPDATE products SET quantity_available = quantity_available - ? WHERE product_id = ?");
        
        while($row = $result->fetch_assoc()) {
            $quantity = $_SESSION['cart'][$row['product_id']];
            
            // Insert order item
            $order_items_stmt->bind_param("iiid", $order_id, $row['product_id'], $quantity, $row['price']);
            $order_items_stmt->execute();
            
            // Update stock
            $update_stock_stmt->bind_param("ii", $quantity, $row['product_id']);
            $update_stock_stmt->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
        // Clear cart
        $_SESSION['cart'] = [];
        
        // Redirect to success page
        header("Location: order_success.php?order_id=$order_id");
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Order failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FreshMart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <h2 class="mb-4"><i class="fas fa-check-circle"></i> Checkout</h2>
        
        <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="customer_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="customer_name" 
                                           name="customer_name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="customer_email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="customer_email" 
                                           name="customer_email" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="customer_phone" class="form-label">Phone *</label>
                                    <input type="tel" class="form-control" id="customer_phone" 
                                           name="customer_phone" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="payment_method" class="form-label">Payment Method *</label>
                                    <select class="form-select" id="payment_method" name="payment_method" required>
                                        <option value="cash">Cash on Delivery</option>
                                        <option value="card">Credit/Debit Card</option>
                                        <option value="bkash">bKash</option>
                                        <option value="nagad">Nagad</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="customer_address" class="form-label">Delivery Address *</label>
                                <textarea class="form-control" id="customer_address" 
                                          name="customer_address" rows="3" required></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Order Notes (Optional)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                            </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group mb-3">
                            <?php
                            $subtotal = 0;
                            $product_ids = array_keys($_SESSION['cart']);
                            if(!empty($product_ids)) {
                                $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
                                $stmt = $conn->prepare("SELECT product_id, name, price FROM products WHERE product_id IN ($placeholders)");
                                $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                
                                while($row = $result->fetch_assoc()):
                                    $quantity = $_SESSION['cart'][$row['product_id']];
                                    $item_total = $quantity * $row['price'];
                                    $subtotal += $item_total;
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <small><?php echo htmlspecialchars($row['name']); ?></small><br>
                                    <small class="text-muted"><?php echo $quantity; ?> × $<?php echo $row['price']; ?></small>
                                </div>
                                <span>$<?php echo number_format($item_total, 2); ?></span>
                            </div>
                            <?php endwhile; } ?>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>$5.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (10%):</span>
                            <span>$<?php echo number_format($subtotal * 0.1, 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <h5>Total:</h5>
                            <h5 class="text-success">$<?php echo number_format($subtotal + 5 + ($subtotal * 0.1), 2); ?></h5>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#">terms and conditions</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-check"></i> Place Order
                        </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>