<?php
// cart.php
require_once 'connect.php';
session_start();

// Initialize cart if not exists
if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if(isset($_GET['action'])) {
    switch($_GET['action']) {
        case 'add':
            if(isset($_GET['id'])) {
                $product_id = intval($_GET['id']);
                $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
                
                // Check if product exists and has stock
                $stmt = $conn->prepare("SELECT quantity_available FROM products WHERE product_id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if($row = $result->fetch_assoc()) {
                    if(isset($_SESSION['cart'][$product_id])) {
                        $_SESSION['cart'][$product_id] += $quantity;
                    } else {
                        $_SESSION['cart'][$product_id] = $quantity;
                    }
                }
            }
            break;
            
        case 'update':
            if(isset($_POST['update_cart'])) {
                foreach($_POST['quantity'] as $product_id => $quantity) {
                    if($quantity > 0) {
                        $_SESSION['cart'][$product_id] = $quantity;
                    } else {
                        unset($_SESSION['cart'][$product_id]);
                    }
                }
            }
            break;
            
        case 'remove':
            if(isset($_GET['id'])) {
                $product_id = intval($_GET['id']);
                unset($_SESSION['cart'][$product_id]);
            }
            break;
            
        case 'clear':
            $_SESSION['cart'] = [];
            break;
    }
    header('Location: cart.php');
    exit;
}

// Calculate cart totals
$cart_items = [];
$total = 0;

if(!empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $conn->prepare("SELECT product_id, name, price, quantity_available, image_url 
                           FROM products 
                           WHERE product_id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$row['product_id']];
        $subtotal = $quantity * $row['price'];
        $total += $subtotal;
        
        $cart_items[] = [
            'product' => $row,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - FreshMart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <h2 class="mb-4"><i class="fas fa-shopping-cart"></i> Shopping Cart</h2>
        
        <?php if(empty($cart_items)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-cart-arrow-down fa-3x mb-3"></i><br>
            <h4>Your cart is empty</h4>
            <p>Start shopping now!</p>
            <a href="index.php" class="btn btn-success btn-lg">Continue Shopping</a>
        </div>
        <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Cart Items (<?php echo count($cart_items); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <form action="cart.php?action=update" method="POST">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($cart_items as $item): 
                                        $product = $item['product'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $product['image_url'] ?: 'placeholder.jpg'; ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                     style="width: 60px; height: 60px; object-fit: cover;"
                                                     class="me-3 rounded">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                    <small class="text-muted">
                                                        Stock: <?php echo $product['quantity_available']; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            $<?php echo number_format($product['price'], 2); ?>
                                        </td>
                                        <td class="align-middle">
                                            <input type="number" 
                                                   name="quantity[<?php echo $product['product_id']; ?>]" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $product['quantity_available']; ?>"
                                                   class="form-control" 
                                                   style="width: 80px;">
                                        </td>
                                        <td class="align-middle fw-bold">
                                            $<?php echo number_format($item['subtotal'], 2); ?>
                                        </td>
                                        <td class="align-middle">
                                            <a href="cart.php?action=remove&id=<?php echo $product['product_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left"></i> Continue Shopping
                                </a>
                                <div>
                                    <button type="submit" name="update_cart" class="btn btn-warning me-2">
                                        <i class="fas fa-sync"></i> Update Cart
                                    </button>
                                    <a href="cart.php?action=clear" class="btn btn-danger"
                                       onclick="return confirm('Clear all items from cart?');">
                                        <i class="fas fa-trash-alt"></i> Clear Cart
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>$5.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (10%):</span>
                            <span>$<?php echo number_format($total * 0.1, 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <h5>Total:</h5>
                            <h5 class="text-success">$<?php echo number_format($total + 5 + ($total * 0.1), 2); ?></h5>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-success btn-lg w-100 mb-2">
                            <i class="fas fa-lock"></i> Proceed to Checkout
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-shopping-bag"></i> Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>