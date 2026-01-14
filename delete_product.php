<?php
require_once 'db_connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Get product image path before deletion
    $sql = "SELECT image_url FROM products WHERE product_id = $id";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    
    // Delete product from database
    $delete_sql = "DELETE FROM products WHERE product_id = $id";
    
    if (mysqli_query($conn, $delete_sql)) {
        // Delete image file if not default
        if ($row && $row['image_url'] != 'uploads/default.jpg') {
            if (file_exists($row['image_url'])) {
                unlink($row['image_url']);
            }
        }
        
        // Redirect with success message
        header('Location: view_products.php?message=Product deleted successfully&type=success');
        exit();
    } else {
        header('Location: view_products.php?message=Error deleting product&type=danger');
        exit();
    }
} else {
    header('Location: view_products.php');
    exit();
}
?>