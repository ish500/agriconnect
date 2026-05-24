<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];
$farmer = $conn->query("SELECT * FROM farmers WHERE id = $farmer_id")->fetch_assoc();

$update_success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $district = mysqli_real_escape_string($conn, $_POST['district']);
    $farm_size = floatval($_POST['farm_size']);
    
    $update = $conn->query("UPDATE farmers SET name='$name', phone='$phone', district='$district', farm_size='$farm_size' WHERE id=$farmer_id");
    if ($update) {
        $_SESSION['farmer_name'] = $name;
        $update_success = "Profile updated successfully!";
        $farmer = $conn->query("SELECT * FROM farmers WHERE id = $farmer_id")->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Profile - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .container { max-width: 800px; margin: 0 auto; padding: 2rem; }
        .profile-card { background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .profile-header { background: linear-gradient(135deg, #2d6a2e, #66bb6a); color: white; padding: 2rem; text-align: center; }
        .profile-avatar { width: 100px; height: 100px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .profile-avatar i { font-size: 3rem; color: #2d6a2e; }
        .profile-body { padding: 2rem; }
        .form-group { margin-bottom: 1.2rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        input, select { width: 100%; padding: 0.8rem; border: 2px solid #e9ecef; border-radius: 12px; font-size: 1rem; }
        .btn-save { background: #2d6a2e; color: white; border: none; padding: 1rem; border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; width: 100%; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-top: 1.5rem; text-align: center; }
        .stat { padding: 1rem; background: #f8f9fa; border-radius: 12px; }
        .alert { background: #d1e7dd; color: #0f5132; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; }
        @media (max-width: 768px) { .container { padding: 1rem; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="orders.php">Orders</a>
            <a href="profile.php" style="color:#2d6a2e;">Profile</a>
            <a href="settings.php">Settings</a>
        </div>
    </nav>

    <div class="container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar"><i class="fas fa-user-circle fa-4x"></i></div>
                <h2><?php echo $farmer['name']; ?></h2>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo $farmer['district']; ?></p>
            </div>
            <div class="profile-body">
                <?php if($update_success): ?>
                <div class="alert"><?php echo $update_success; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="name" value="<?php echo $farmer['name']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" value="<?php echo $farmer['email']; ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone" value="<?php echo $farmer['phone']; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> District</label>
                        <select name="district">
                            <option value="Rusizi" <?php echo $farmer['district']=='Rusizi'?'selected':''; ?>>Rusizi</option>
                            <option value="Nyagatare" <?php echo $farmer['district']=='Nyagatare'?'selected':''; ?>>Nyagatare</option>
                            <option value="Gasabo" <?php echo $farmer['district']=='Gasabo'?'selected':''; ?>>Gasabo</option>
                            <option value="Kicukiro" <?php echo $farmer['district']=='Kicukiro'?'selected':''; ?>>Kicukiro</option>
                            <option value="Nyarugenge" <?php echo $farmer['district']=='Nyarugenge'?'selected':''; ?>>Nyarugenge</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tractor"></i> Farm Size (hectares)</label>
                        <input type="number" name="farm_size" step="0.1" value="<?php echo $farmer['farm_size'] ?? 0; ?>" placeholder="Enter your farm size">
                    </div>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
                </form>
                
                <div class="stats">
                    <div class="stat"><i class="fas fa-box"></i><h3><?php echo $conn->query("SELECT COUNT(*) as c FROM products WHERE farmer_id=$farmer_id")->fetch_assoc()['c']; ?></h3><small>Products</small></div>
                    <div class="stat"><i class="fas fa-chart-line"></i><h3><?php echo $conn->query("SELECT COUNT(*) as c FROM orders WHERE farmer_id=$farmer_id OR buyer_id=$farmer_id")->fetch_assoc()['c']; ?></h3><small>Orders</small></div>
                    <div class="stat"><i class="fas fa-star"></i><h3>4.5</h3><small>Rating</small></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>