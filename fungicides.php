<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");

$conn->query("CREATE TABLE IF NOT EXISTS fungicides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    target_diseases TEXT,
    price DECIMAL(10,2),
    discount_price DECIMAL(10,2),
    quantity_ml INT,
    active_ingredient VARCHAR(200),
    manufacturer VARCHAR(100),
    stock INT DEFAULT 0
)");

$fungicides = [
    ['DATAN (Mancozeb)', 'Late blight, early blight, anthracnose', 8500, 7650, 500, 'Mancozeb 80% WP', 'SafariMax', 400],
    ['SAFARI ZEPU (Copper Oxychloride)', 'Bacterial blight, downy mildew', 7200, 6480, 250, 'Copper Oxychloride 50% WP', 'Safari', 350],
    ['ASIKOPA (Azoxystrobin)', 'Powdery mildew, rust, leaf spot', 14500, 13050, 250, 'Azoxystrobin 25% SC', 'Syngenta', 200],
    ['KARIBENDAZIMU (Carbendazim)', 'Powdery mildew, root rot, anthracnose', 6800, 6120, 250, 'Carbendazim 50% WP', 'Bayer', 300],
    ['FAMUS (Metraxin + Mankozen)', 'Late blight, downy mildew, leaf spot', 12500, 11250, 500, 'Metraxin 5% + Mankozen 65% WP', 'Adama', 250],
    ['RIDOMIL GOLD (Metalaxyl-M)', 'Downy mildew, late blight', 18900, 17010, 250, 'Metalaxyl-M 4% + Mancozeb 64% WP', 'Syngenta', 180],
    ['SCORE (Difenoconazole)', 'Powdery mildew, scab, rust', 16800, 15120, 200, 'Difenoconazole 25% EC', 'Syngenta', 150],
    ['ANTRACOL (Propineb)', 'Anthracnose, downy mildew', 9800, 8820, 500, 'Propineb 70% WP', 'Bayer', 220]
];

$insert = $conn->prepare("INSERT INTO fungicides (name, target_diseases, price, discount_price, quantity_ml, active_ingredient, manufacturer, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($fungicides as $f) {
    $insert->bind_param("ssddissi", $f[0], $f[1], $f[2], $f[3], $f[4], $f[5], $f[6], $f[7]);
    $insert->execute();
}

$products = $conn->query("SELECT * FROM fungicides WHERE stock > 0 ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fungicides - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f7f9fc; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { text-decoration: none; color: #4a5a48; font-weight: 500; }
        .nav-links a:hover, .nav-links a.active { color: #2d6a2e; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.5rem; }
        .product-card { background: white; border-radius: 16px; padding: 1.2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .disease-badge { background: #f8d7da; color: #721c24; padding: 0.3rem; border-radius: 8px; font-size: 0.8rem; margin: 0.5rem 0; }
        .ingredient { font-size: 0.75rem; color: #6c757d; margin: 0.3rem 0; }
        .price { font-size: 1.2rem; font-weight: 700; color: #2d6a2e; }
        .btn-add { width: 100%; background: #2d6a2e; color: white; border: none; padding: 0.6rem; border-radius: 30px; cursor: pointer; margin-top: 0.5rem; }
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
            <a href="fungicides.php" class="active">Fungicides</a>
            <a href="delivery.php">Delivery</a>
            <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart (<span id="cartCount">0</span>)</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-apple-alt"></i> Fungicides in Rwanda</h1>
            <p>Protect your crops from fungal diseases</p>
        </div>

        <div class="product-grid">
            <?php while ($f = $products->fetch_assoc()): ?>
            <div class="product-card">
                <h3><?php echo $f['name']; ?></h3>
                <div class="disease-badge"><i class="fas fa-biohazard"></i> Treats: <?php echo $f['target_diseases']; ?></div>
                <div class="ingredient"><i class="fas fa-flask"></i> Active: <?php echo $f['active_ingredient']; ?></div>
                <div>
                    <span class="price">RWF <?php echo number_format($f['price']); ?></span>
                </div>
                <p><small>Volume: <?php echo $f['quantity_ml']; ?>ml | Stock: <?php echo $f['stock']; ?></small></p>
                <input type="number" id="qty_<?php echo $f['id']; ?>" min="1" value="1" style="width: 70px; padding: 0.3rem; margin: 0.5rem 0;">
                <button class="btn-add" onclick="addToCart('fungicide', <?php echo $f['id']; ?>, '<?php echo $f['name']; ?>', <?php echo $f['price']; ?>)">
                    <i class="fas fa-shopping-cart"></i> Add to Cart
                </button>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        function updateCartCount() { document.getElementById('cartCount').innerText = cart.length; }
        function addToCart(type, id, name, price) {
            const qty = document.getElementById(`qty_${id}`)?.value || 1;
            cart.push({ type, id, name, price, quantity: parseInt(qty) });
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            alert(`${name} added to cart!`);
        }
        updateCartCount();
    </script>
</body>
</html>