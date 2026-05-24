<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "agri_marketplace");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$farmer_id = $_SESSION['farmer_id'];
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id > 0) {
    // Check if product belongs to this farmer
    $check_query = "SELECT id, image_url FROM products WHERE id = $product_id AND farmer_id = $farmer_id";
    $result = $conn->query($check_query);
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // Delete the product image file if it's not default
        if (!empty($product['image_url']) && $product['image_url'] != 'default-product.jpg') {
            $image_path = "assets/products/" . $product['image_url'];
            if (file_exists($image_path)) {
                unlink($image_path); // Delete the image file
            }
        }
        
        // Option 1: Hard delete (permanently remove)
        $delete_query = "DELETE FROM products WHERE id = $product_id AND farmer_id = $farmer_id";
        
        // Option 2: Soft delete (just mark as deleted) - USE THIS FOR BETTER SAFETY
        // $delete_query = "UPDATE products SET status = 'deleted' WHERE id = $product_id AND farmer_id = $farmer_id";
        
        if ($conn->query($delete_query)) {
            $_SESSION['delete_success'] = "Product deleted successfully!";
        } else {
            $_SESSION['delete_error'] = "Failed to delete product.";
        }
    } else {
        $_SESSION['delete_error'] = "Product not found or you don't have permission.";
    }
}

header("Location: marketplace.php");
exit();
?>