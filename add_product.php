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
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $category = mysqli_real_escape_string($conn, trim($_POST['category'])); // Custom category allowed!
    $quantity = floatval($_POST['quantity']);
    $price = floatval($_POST['price']);
    $district = mysqli_real_escape_string($conn, trim($_POST['district']));
    
    // Validate inputs
    if (empty($name) || empty($category) || $quantity <= 0 || $price <= 0 || empty($district)) {
        $error = "Please fill all fields correctly";
    } else {
        // Handle image upload
        $image_url = 'default-product.jpg';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "assets/products/";
            
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_url = $new_filename;
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Only JPG, PNG, GIF, WEBP files are allowed.";
            }
        }
        
        // Insert product into database
        if (empty($error)) {
            $insert_query = "INSERT INTO products (farmer_id, name, category, quantity, price, district, image_url, status, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
            
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("issdsss", $farmer_id, $name, $category, $quantity, $price, $district, $image_url);
            
            if ($stmt->execute()) {
                $success = "Product posted successfully!";
                // Clear form data
                $_POST = array();
            } else {
                $error = "Database error: " . $conn->error;
            }
            $stmt->close();
        }
    }
}
?>

<!-- Rest of add_product.php remains the same -->
<!DOCTYPE html>
<html>
<!-- ... your existing HTML ... -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post New Product - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #2d6a2e 0%, #66bb6a 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .header h1 {
            color: #2d6a2e;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.2rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1a2a1f;
            font-size: 0.85rem;
        }
        
        .form-group input, 
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2d6a2e;
            box-shadow: 0 0 0 3px rgba(45,106,46,0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn-submit {
            width: 100%;
            background: #2d6a2e;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 1rem;
        }
        
        .btn-submit:hover {
            background: #1e4a1f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45,106,46,0.3);
        }
        
        .btn-back {
            width: 100%;
            background: #f8f9fa;
            color: #2d6a2e;
            border: 1px solid #e9ecef;
            padding: 0.8rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: block;
            margin-top: 1rem;
            transition: all 0.2s;
        }
        
        .btn-back:hover {
            background: #e9ecef;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2d6a2e;
            border: 1px solid #c8e6c9;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        .image-preview {
            margin-top: 10px;
            display: none;
        }
        
        .image-preview img {
            max-width: 150px;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .file-info {
            font-size: 0.7rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        @media (max-width: 480px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <i class="fas fa-plus-circle" style="font-size: 3rem; color: #2d6a2e;"></i>
                <h1>Post New Product</h1>
                <p>Sell your harvest to buyers across Rwanda</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Product Name *</label>
                    <input type="text" name="name" required 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                           placeholder="e.g., Fresh Beans, Organic Maize">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-list"></i> Category *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="beans" <?php echo (isset($_POST['category']) && $_POST['category'] == 'beans') ? 'selected' : ''; ?>>Beans</option>
                            <option value="maize" <?php echo (isset($_POST['category']) && $_POST['category'] == 'maize') ? 'selected' : ''; ?>>Maize</option>
                            <option value="bananas" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bananas') ? 'selected' : ''; ?>>Bananas</option>
                            <option value="avocados" <?php echo (isset($_POST['category']) && $_POST['category'] == 'avocados') ? 'selected' : ''; ?>>Avocados</option>
                            <option value="potatoes" <?php echo (isset($_POST['category']) && $_POST['category'] == 'potatoes') ? 'selected' : ''; ?>>Potatoes</option>
                            <option value="rice" <?php echo (isset($_POST['category']) && $_POST['category'] == 'rice') ? 'selected' : ''; ?>>Rice</option>
                            <option value="tomatoes" <?php echo (isset($_POST['category']) && $_POST['category'] == 'tomatoes') ? 'selected' : ''; ?>>Tomatoes</option>
                            <option value="onions" <?php echo (isset($_POST['category']) && $_POST['category'] == 'onions') ? 'selected' : ''; ?>>Onions</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> District *</label>
                        <select name="district" required>
                            <option value="">Select District</option>
                            <option value="Rusizi" <?php echo ($default_district == 'Rusizi') ? 'selected' : ''; ?>>Rusizi</option>
                            <option value="Nyagatare" <?php echo ($default_district == 'Nyagatare') ? 'selected' : ''; ?>>Nyagatare</option>
                            <option value="Gasabo" <?php echo ($default_district == 'Gasabo') ? 'selected' : ''; ?>>Gasabo</option>
                            <option value="Kicukiro">Kicukiro</option>
                            <option value="Nyarugenge">Nyarugenge</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-weight-hanging"></i> Quantity (kg) *</label>
                        <input type="number" name="quantity" step="0.01" required 
                               value="<?php echo isset($_POST['quantity']) ? $_POST['quantity'] : ''; ?>"
                               placeholder="e.g., 500">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-money-bill-wave"></i> Price (RWF/kg) *</label>
                        <input type="number" name="price" step="0.01" required 
                               value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>"
                               placeholder="e.g., 850">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Product Image (Optional)</label>
                    <input type="file" name="image" accept="image/*" id="imageInput">
                    <div class="file-info">Accepted formats: JPG, PNG, GIF, WEBP (Max 5MB)</div>
                    <div class="image-preview" id="imagePreview">
                        <img id="previewImg" src="#" alt="Preview">
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-cloud-upload-alt"></i> Publish Product
                </button>
                
                <a href="marketplace.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Marketplace
                </a>
            </form>
        </div>
    </div>
    
    <script>
        // Image preview
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                imagePreview.style.display = 'none';
            }
        });
    </script>
</body>
</html>