<?php
require_once 'db_connect.php';

if (!isset($_GET['id'])) {
    header('Location: view_products.php');
    exit();
}

$id = intval($_GET['id']);
$sql = "SELECT * FROM products WHERE product_id = $id";
$result = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header('Location: view_products.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Grocery Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .product-image {
            max-width: 400px;
            max-height: 400px;
            object-fit: contain;
            border-radius: 10px;
            border: 1px solid #dee2e6;
        }
        .detail-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .badge-category {
            font-size: 1em;
            padding: 8px 15px;
        }
        .price-tag {
            font-size: 2rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="view_products.php">All Products</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="detail-card p-4 bg-white">
                    <img src="<?php echo $product['image_url']; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="product-image w-100"
                         onerror="this.src='uploads/default.jpg'">
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="detail-card p-4 bg-white h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1 class="h2 mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                            <span class="badge badge-category bg-secondary">
                                <?php echo htmlspecialchars($product['category']); ?>
                            </span>
                        </div>
                        <div class="price-tag text-success">
                            $<?php echo number_format($product['price'], 2); ?>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <h4 class="h5 mb-2">Description</h4>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-6">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-muted">Stock</h5>
                                    <h3 class="<?php echo $product['stock_quantity'] < 10 ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo $product['stock_quantity']; ?>
                                    </h3>
                                    <small class="text-muted">items available</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-muted">Product ID</h5>
                                    <h3 class="text-primary">#<?php echo $product['product_id']; ?></h3>
                                    <small class="text-muted">Unique identifier</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="view_products.php" class="btn btn-outline-secondary me-md-2">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                        <a href="edit_product.php?id=<?php echo $product['product_id']; ?>" 
                           class="btn btn-primary me-md-2">
                            <i class="fas fa-edit"></i> Edit Product
                        </a>
                        <button type="button" class="btn btn-danger" 
                                onclick="deleteProduct(<?php echo $product['product_id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>')">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete product <strong id="productName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteBtn" class="btn btn-danger">Delete Product</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteProduct(id, name) {
            document.getElementById('productName').textContent = name;
            document.getElementById('deleteBtn').href = 'delete_product.php?id=' + id;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>