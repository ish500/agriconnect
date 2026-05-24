<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];
$farmer = $conn->query("SELECT * FROM farmers WHERE id = $farmer_id")->fetch_assoc();

$districts = ['Rusizi', 'Nyagatare', 'Gasabo', 'Kicukiro', 'Nyarugenge', 'Rubavu', 'Musanze', 'Huye', 'Muhanga'];

$delivery_cost = 0;
$estimated_days = 0;
$from_district = $farmer['district'];
$to_district = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $to_district = $_POST['to_district'];
    $product_weight = floatval($_POST['weight']);
    
    $distance = [
        'Rusizi' => ['Nyagatare' => 350, 'Gasabo' => 180, 'Kicukiro' => 175, 'Rubavu' => 120, 'Musanze' => 200],
        'Nyagatare' => ['Rusizi' => 350, 'Gasabo' => 110, 'Kicukiro' => 115, 'Rubavu' => 300, 'Musanze' => 90],
        'Gasabo' => ['Rusizi' => 180, 'Nyagatare' => 110, 'Rubavu' => 160, 'Musanze' => 90]
    ];
    
    $km = $distance[$from_district][$to_district] ?? 150;
    $delivery_cost = ($km * 200) + ($product_weight * 50);
    $estimated_days = ceil($km / 80);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delivery - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f7f9fc; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; font-weight: 500; }
        .nav-links a.active { color: #2d6a2e; }
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .delivery-card { background: white; border-radius: 20px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 1.2rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        select, input { width: 100%; padding: 0.8rem; border: 2px solid #e9ecef; border-radius: 12px; font-size: 1rem; }
        .btn-calculate { background: #2d6a2e; color: white; border: none; padding: 1rem; border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; width: 100%; }
        .cost-card { background: linear-gradient(135deg, #2d6a2e, #66bb6a); color: white; padding: 2rem; border-radius: 20px; text-align: center; }
        .cost-card h3 { font-size: 2rem; margin: 1rem 0; }
        .method-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-top: 2rem; }
        .method { background: white; padding: 1.5rem; border-radius: 16px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .method i { font-size: 3rem; color: #2d6a2e; }
        @media (max-width: 768px) { .container { padding: 1rem; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="fertilizers.php">Fertilizers</a>
            <a href="pesticides.php">Pesticides</a>
            <a href="fungicides.php">Fungicides</a>
            <a href="delivery.php" class="active">Delivery</a>
            <a href="cart.php">Cart</a>
        </div>
    </nav>

    <div class="container">
        <div class="delivery-card">
            <h2><i class="fas fa-truck"></i> Delivery Service</h2>
            <p>From your farm to buyers across Rwanda</p>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> From (Your District)</label>
                    <input type="text" value="<?php echo $from_district; ?>" readonly disabled>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-flag-checkered"></i> To District</label>
                    <select name="to_district" required>
                        <option value="">Select destination district</option>
                        <?php foreach ($districts as $d): if ($d != $from_district): ?>
                        <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-weight-hanging"></i> Product Weight (kg)</label>
                    <input type="number" name="weight" step="0.1" required placeholder="Enter total weight of products">
                </div>
                <button type="submit" class="btn-calculate"><i class="fas fa-calculator"></i> Calculate Delivery Cost</button>
            </form>
            
            <?php if ($delivery_cost > 0): ?>
            <div class="cost-card" style="margin-top: 2rem;">
                <i class="fas fa-truck-fast fa-3x"></i>
                <h3>Delivery Cost: RWF <?php echo number_format($delivery_cost); ?></h3>
                <p><i class="fas fa-clock"></i> Estimated Delivery: <?php echo $estimated_days; ?> days</p>
                <p><i class="fas fa-map-marked-alt"></i> From <?php echo $from_district; ?> to <?php echo $to_district; ?></p>
                <button class="btn-calculate" style="background: #ffc107; color: #1a2a1f; margin-top: 1rem;" onclick="proceedToDelivery()">
                    <i class="fas fa-check-circle"></i> Proceed with Delivery
                </button>
            </div>
            <?php endif; ?>
        </div>

        <h2><i class="fas fa-shipping-fast"></i> Delivery Methods</h2>
        <div class="method-grid">
            <div class="method"><i class="fas fa-motorcycle"></i><h3>Moto Delivery</h3><p>Small quantities<br>1-2 days<br>RWF 5,000 - 15,000</p></div>
            <div class="method"><i class="fas fa-truck"></i><h3>Truck Delivery</h3><p>Large quantities<br>2-4 days<br>RWF 20,000 - 100,000</p></div>
            <div class="method"><i class="fas fa-train"></i><h3>Rail Transport</h3><p>Bulk orders<br>3-5 days<br>Negotiable</p></div>
            <div class="method"><i class="fas fa-hand-holding-usd"></i><h3>Cooperative Collection</h3><p>Pickup at local hub<br>Free for members</p></div>
        </div>
    </div>

    <script>
        function proceedToDelivery() {
            alert('Delivery request submitted! A rider will contact you within 2 hours.');
            window.location.href = 'orders.php';
        }
    </script>
</body>
</html>