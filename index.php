<?php
// index.php
require_once 'connect.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreshMart Grocery Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        .product-card {
            color: #083813;
            transition: transform 0.3s;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .product-img {
            height: 200px;
            object-fit: cover;
        }
        .cart-badge {
            color: #28a745;
            position: absolute;
            top: -5px;
            right: -5px;
        }
        .category-nav {
            background: #F7F4EA;
            border-radius: 10px;
            padding: 20px;
        }
        .price {
            color: #28a745;
            font-weight: bold;
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-success" href="index.php">
                <i class="fas fa-shopping-cart"></i> FreshMart
            </a>
            
            <!-- Cart Icon -->
            <div class="d-flex align-items-center">
                <a href="cart.php" class="btn btn-outline-success position-relative me-3">
                    <i class="fas fa-shopping-cart"></i> Cart
                    <?php if(isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo count($_SESSION['cart']); ?>
                        </span>
                    <?php endif; ?>
                </a>
                
                <a href="view_products.php" class="btn btn-success">
                    <i class="fas fa-store"></i> View All Products
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="container-fluid bg-success text-white py-5 mb-4">
        <div class="container text-center">
            <h1 class="display-4 fw-bold">Fresh Groceries Delivered</h1>
            <p class="lead">Quality products at affordable prices</p>
            <a href="#products" class="btn btn-light btn-lg">Shop Now</a>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Categories Sidebar -->
            <div class="col-md-3">
                <div class="category-nav mb-4">
                    <h4>Categories</h4>
                    <ul class="list-unstyled">
                        <?php
                        $categories = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL");
                        while($cat = $categories->fetch_assoc()):
                        ?>
                        <li class="mb-2">
                            <a href="?category=<?php echo urlencode($cat['category']); ?>" 
                               class="text-decoration-none text-dark d-flex justify-content-between">
                                <span><?php echo htmlspecialchars($cat['category']); ?></span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                
                <!-- Quick Links -->
                <div class="list-group mb-4">
                    <a href="add_product.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus-circle me-2"></i> Add New Product
                    </a>
                    <a href="view_orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-list-alt me-2"></i> View Orders
                    </a>
                    <a href="reports.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-chart-bar me-2"></i> Sales Reports
                    </a>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="col-md-9" id="products">
                <h2 class="mb-4">Featured Products</h2>
                
                <?php
                // Filter by category if selected
                $where = "";
                if(isset($_GET['category']) && !empty($_GET['category'])) {
                    $category = $conn->real_escape_string($_GET['category']);
                    $where = "WHERE category = '$category'";
                }
                
                // Get products
                $sql = "SELECT * FROM products $where ORDER BY created_at DESC LIMIT 12";
                $result = $conn->query($sql);
                
                if($result->num_rows > 0):
                ?>
                <div class="row row-cols-1 row-cols-md-3 g-4">
                    <?php while($row = $result->fetch_assoc()): ?>
                    <div class="col">
                        <div class="card product-card h-100">
                            <div class="position-relative">
                                <img src="<?php echo $row['image_url'] ?: 'placeholder.jpg'; ?>" 
                                     class="card-img-top product-img" 
                                     alt="<?php echo htmlspecialchars($row['name']); ?>">
                                <?php if($row['quantity_available'] < 10): ?>
                                <span class="position-absolute top-0 end-0 badge bg-danger">Low Stock</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($row['name']); ?></h5>
                                <p class="card-text text-muted small"><?php echo substr($row['description'], 0, 80); ?>...</p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price">$<?php echo number_format($row['price'], 2); ?></span>
                                        <span class="badge bg-secondary"><?php echo $row['category']; ?></span>
                                    </div>
                                    <form action="add_to_cart.php" method="POST" class="d-flex">
                                        <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $row['quantity_available']; ?>" 
                                               class="form-control me-2" style="width: 80px;">
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    No products found in this category. <a href="index.php">View all products</a>
                </div>
                <?php endif; ?>
                
                <!-- Pagination (if needed) -->
                <div class="mt-4">
                    <nav>
                        <ul class="pagination justify-content-center">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Previous</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>FreshMart Grocery</h5>
                    <p>Your one-stop shop for fresh groceries and daily essentials.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>&copy; <?php echo date('Y'); ?> FreshMart. All rights reserved.</p>
                    <p>Contact: info@freshmart.com | Phone: (123) 456-7890</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple cart functionality
        function updateCartBadge(count) {
            const badge = document.querySelector('.cart-badge');
            if(badge) badge.textContent = count;
        }
        
        // Add to cart with AJAX (optional enhancement)
        document.querySelectorAll('form[action="add_to_cart.php"]').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        alert('Product added to cart!');
                        updateCartBadge(data.cart_count);
                    } else {
                        alert(data.message || 'Error adding to cart');
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>